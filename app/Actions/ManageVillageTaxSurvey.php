<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxStaffAssignment;
use App\Models\VillageTaxSurvey;
use App\Support\VillageTaxScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageVillageTaxSurvey
{
    public function __construct(private VillageTaxScope $scope, private RecordUserActivity $activity) {}

    public function create(User $actor, VillageTaxObject $object, array $payload): VillageTaxSurvey
    {
        $this->authorize($actor, 'pajak_retribusi.survey');
        $this->ensureObject($actor, $object);
        $data = validator($payload, [
            'assignment_id' => ['nullable', 'integer'], 'surveyed_at' => ['required', 'date', 'before_or_equal:now'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'land_area_sqm' => ['nullable', 'numeric', 'min:0'], 'building_area_sqm' => ['nullable', 'numeric', 'min:0'],
            'object_condition' => ['nullable', 'string', 'max:2000'], 'observations' => ['required', 'string', 'max:5000'],
        ])->validate();
        $assignment = null;
        if (! empty($data['assignment_id'])) {
            $assignment = VillageTaxStaffAssignment::query()->whereKey($data['assignment_id'])->where('village_id', $object->village_id)
                ->where('user_id', $actor->id)->where('status', 'ACTIVE')->whereDate('starts_at', '<=', $data['surveyed_at'])
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', $data['surveyed_at']))->first();
            if (! $assignment || ($assignment->hamlet_id && (int) $assignment->hamlet_id !== (int) $object->hamlet_id) || ($assignment->neighborhood_unit_id && (int) $assignment->neighborhood_unit_id !== (int) $object->neighborhood_unit_id)) {
                throw new AuthorizationException('Penugasan survei tidak aktif atau tidak mencakup lokasi objek.');
            }
        }
        if ($actor->activeRoleCode() === 'petugas_pendataan_pajak' && ! $assignment) {
            throw new AuthorizationException('Petugas pendataan wajib menggunakan penugasan Pajak yang aktif.');
        }

        $survey = VillageTaxSurvey::query()->create([
            'tax_object_id' => $object->id, 'assignment_id' => $assignment?->id,
            'surveyed_at' => $data['surveyed_at'], 'surveyed_by' => $actor->id,
            'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null,
            'land_area_sqm' => $data['land_area_sqm'] ?? null, 'building_area_sqm' => $data['building_area_sqm'] ?? null,
            'object_condition' => $data['object_condition'] ?? null, 'observations' => $data['observations'], 'status' => 'DRAFT',
        ]);
        $this->activity->handle($actor, 'VILLAGE_TAX_SURVEY_CREATED', 'Survei objek pajak dicatat.', $survey, null, ['tax_object_uid' => $object->uid], $object->village_id);

        return $survey;
    }

    public function submit(User $actor, VillageTaxSurvey $survey): VillageTaxSurvey
    {
        $this->authorize($actor, 'pajak_retribusi.survey');
        $survey->loadMissing('taxObject');
        $this->ensureObject($actor, $survey->taxObject);
        if ($survey->status !== 'DRAFT') {
            throw ValidationException::withMessages(['survey' => 'Hanya survei draf yang dapat diajukan.']);
        }
        $survey->update(['status' => 'SUBMITTED', 'submitted_at' => now()]);

        return $survey->fresh();
    }

    public function review(User $actor, VillageTaxSurvey $survey, bool $approve, ?string $reason = null): VillageTaxSurvey
    {
        $this->authorize($actor, 'pajak_retribusi.verify');
        $survey->loadMissing('taxObject');
        $this->ensureObject($actor, $survey->taxObject);
        if ($survey->status !== 'SUBMITTED') {
            throw ValidationException::withMessages(['survey' => 'Survei tidak sedang menunggu verifikasi.']);
        }
        if (! $approve && blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Alasan revisi wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $survey, $approve, $reason): VillageTaxSurvey {
            $survey->update(['status' => $approve ? 'VERIFIED' : 'REVISION_REQUIRED', 'verified_by' => $approve ? $actor->id : null, 'verified_at' => $approve ? now() : null, 'revision_reason' => $approve ? null : trim($reason)]);
            if ($approve) {
                $survey->taxObject->update(array_filter([
                    'latitude' => $survey->latitude, 'longitude' => $survey->longitude,
                    'land_area_sqm' => $survey->land_area_sqm, 'building_area_sqm' => $survey->building_area_sqm,
                    'updated_by' => $actor->id, 'version' => $survey->taxObject->version + 1,
                ], fn ($value) => $value !== null));
            }
            $this->activity->handle($actor, $approve ? 'VILLAGE_TAX_SURVEY_VERIFIED' : 'VILLAGE_TAX_SURVEY_REVISION_REQUESTED', $approve ? 'Survei objek pajak diverifikasi.' : 'Survei objek pajak dikembalikan untuk revisi.', $survey, null, ['reason' => $reason], $survey->taxObject->village_id);

            return $survey->fresh();
        });
    }

    private function ensureObject(User $actor, VillageTaxObject $object): void
    {
        if (! $this->scope->allowsVillage($actor, (int) $object->village_id)) {
            throw new AuthorizationException('Objek berada di luar cakupan wilayah Anda.');
        }
    }

    private function authorize(User $actor, string $permission): void
    {
        if (! $actor->hasPermission($permission)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk tindakan ini.');
        }
    }
}
