<?php

namespace App\Actions;

use App\Models\AgricultureAssistanceApplication;
use App\Models\Complaint;
use App\Models\ComplaintReferral;
use App\Models\FisheryAssistanceApplication;
use App\Models\SocialAssistanceApplication;
use App\Models\StuntingEnrollment;
use App\Models\TourismDestination;
use App\Models\UmkmBusiness;
use App\Models\User;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use App\Support\AgricultureScope;
use App\Support\ComplaintScope;
use App\Support\FisheryScope;
use App\Support\SocialAssistanceScope;
use App\Support\StuntingScope;
use App\Support\TourismScope;
use App\Support\UmkmScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManageComplaintReferral
{
    private const TARGETS = [
        'BANSOS' => ['bansos.manage', SocialAssistanceApplication::class, 'complaint_social_assistance_links', 'social_assistance_application_id'],
        'STUNTING' => ['stunting.intervene', StuntingEnrollment::class, 'complaint_stunting_links', 'stunting_enrollment_id'],
        'UMKM' => ['umkm.manage', UmkmBusiness::class, 'complaint_umkm_links', 'umkm_business_id'],
        'AGRICULTURE' => ['pertanian.manage', AgricultureAssistanceApplication::class, 'complaint_agriculture_links', 'agriculture_assistance_application_id'],
        'FISHERY' => ['perikanan.manage', FisheryAssistanceApplication::class, 'complaint_fishery_links', 'fishery_assistance_application_id'],
        'TOURISM' => ['pariwisata.manage', TourismDestination::class, 'complaint_tourism_links', 'tourism_destination_id'],
        'PERSIL' => ['tanah_di_desa.manage_dispute', VillageLandParcel::class, 'complaint_land_parcel_links', 'village_land_parcel_id'],
    ];

    public function __construct(private readonly ComplaintScope $complaints, private readonly RecordUserActivity $activity) {}

    public function request(User $actor, Complaint $complaint, array $payload): ComplaintReferral
    {
        abort_unless($actor->hasPermission('pengaduan.link') && $this->complaints->allows($actor, $complaint), 403);
        $data = validator($payload, [
            'target_module' => ['required', Rule::in(array_keys(self::TARGETS))],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
        ])->validate();
        abort_if($complaint->referrals()->where('target_module', $data['target_module'])->whereIn('status', ['REQUESTED', 'ACCEPTED', 'LINKED'])->exists(), 409);

        $referral = $complaint->referrals()->create($data + ['requested_by' => $actor->id, 'requested_at' => now(), 'status' => 'REQUESTED']);
        $complaint->events()->create(['actor_id' => $actor->id, 'from_status' => $complaint->status, 'to_status' => $complaint->status, 'action' => 'REFERRAL_REQUESTED', 'metadata' => ['target_module' => $data['target_module']], 'occurred_at' => now()]);
        $this->activity->handle($actor, 'COMPLAINT_REFERRAL_REQUESTED', 'Referral pengaduan dibuat.', $complaint, null, ['target_module' => $data['target_module']], $complaint->village_id);

        return $referral;
    }

    public function accept(User $actor, ComplaintReferral $referral): ComplaintReferral
    {
        $referral->loadMissing('complaint');
        abort_unless($actor->hasPermission('pengaduan.link') && $this->complaints->allows($actor, $referral->complaint), 403);
        abort_unless($referral->status === 'REQUESTED' && (! $referral->assigned_user_id || (int) $referral->assigned_user_id === (int) $actor->id), 409);
        abort_unless($actor->hasPermission(self::TARGETS[$referral->target_module][0]), 403);
        $referral->update(['status' => 'ACCEPTED', 'accepted_by' => $actor->id, 'accepted_at' => now()]);

        return $referral->fresh();
    }

    public function link(User $actor, ComplaintReferral $referral, string $targetUid): ComplaintReferral
    {
        $referral->loadMissing('complaint');
        abort_unless($actor->hasPermission('pengaduan.link') && $this->complaints->allows($actor, $referral->complaint), 403);
        abort_unless(in_array($referral->status, ['REQUESTED', 'ACCEPTED'], true), 409);
        [$permission, $model, $table, $column] = self::TARGETS[$referral->target_module];
        abort_unless($actor->hasPermission($permission), 403);
        $target = $this->targetQuery($actor, $model)->where('uid', $targetUid)->firstOrFail();
        abort_unless($this->targetVillageId($target) === (int) $referral->complaint->village_id, 422);

        DB::transaction(function () use ($actor, $referral, $target, $table, $column): void {
            DB::table($table)->insert([
                'complaint_referral_id' => $referral->id, $column => $target->id,
                'linked_by' => $actor->id, 'linked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $referral->update(['status' => 'LINKED', 'accepted_by' => $referral->accepted_by ?: $actor->id, 'accepted_at' => $referral->accepted_at ?: now()]);
            $referral->complaint->events()->create([
                'actor_id' => $actor->id, 'from_status' => $referral->complaint->status, 'to_status' => $referral->complaint->status,
                'action' => 'REFERRAL_LINKED', 'metadata' => ['target_module' => $referral->target_module, 'target_uid' => $target->uid], 'occurred_at' => now(),
            ]);
        });
        $this->activity->handle($actor, 'COMPLAINT_REFERRAL_LINKED', 'Referral ditautkan ke data modul tujuan.', $referral->complaint, null, ['target_module' => $referral->target_module], $referral->complaint->village_id);

        return $referral->fresh();
    }

    private function targetQuery(User $actor, string $model): Builder
    {
        $query = $model::query();

        return match ($model) {
            SocialAssistanceApplication::class => app(SocialAssistanceScope::class)->apply($actor, $query),
            StuntingEnrollment::class => app(StuntingScope::class)->apply($actor, $query),
            UmkmBusiness::class => app(UmkmScope::class)->apply($actor, $query),
            AgricultureAssistanceApplication::class => app(AgricultureScope::class)->apply($actor, $query),
            FisheryAssistanceApplication::class => app(FisheryScope::class)->apply($actor, $query),
            TourismDestination::class => app(TourismScope::class)->apply($actor, $query),
            VillageLandParcel::class => app(AdministrationScope::class)->apply($actor, $query),
        };
    }

    private function targetVillageId(object $target): int
    {
        return match ($target::class) {
            SocialAssistanceApplication::class, AgricultureAssistanceApplication::class, FisheryAssistanceApplication::class => (int) $target->program()->value('village_id'),
            default => (int) $target->village_id,
        };
    }
}
