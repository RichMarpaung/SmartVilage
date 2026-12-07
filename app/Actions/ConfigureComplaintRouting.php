<?php

namespace App\Actions;

use App\Models\ComplaintCategory;
use App\Models\ComplaintRoutingRule;
use App\Models\Institution;
use App\Models\User;
use App\Support\ComplaintScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConfigureComplaintRouting
{
    public function handle(User $actor, array $payload): ComplaintRoutingRule
    {
        abort_unless($actor->hasPermission('pengaduan.configure'), 403);
        $data = validator($payload, [
            'village_id' => ['required', 'integer'],
            'complaint_category_id' => ['required', 'integer'],
            'urgency' => ['required', Rule::in(['NORMAL', 'EMERGENCY'])],
            'response_sla_minutes' => ['required', 'integer', 'between:1,525600'],
            'resolution_sla_minutes' => ['required', 'integer', 'between:1,525600', 'gte:response_sla_minutes'],
            'is_active' => ['required', 'boolean'],
            'recipients' => ['required', 'array', 'min:1', 'max:20'],
            'recipients.*.user_id' => ['required', 'integer', 'distinct'],
            'recipients.*.institution_id' => ['nullable', 'integer'],
        ])->validate();
        abort_unless(app(ComplaintScope::class)->villages($actor)->whereKey($data['village_id'])->exists(), 403);
        ComplaintCategory::query()->where('is_active', true)->where(fn ($q) => $q->whereNull('village_id')->orWhere('village_id', $data['village_id']))->findOrFail($data['complaint_category_id']);
        foreach ($data['recipients'] as $index => $recipient) {
            $user = User::query()->findOrFail($recipient['user_id']);
            if (! $this->eligible($user, (int) $data['village_id'], $recipient['institution_id'] ?? null)) {
                throw ValidationException::withMessages(["recipients.$index.user_id" => 'Petugas harus aktif, berizin tindak lanjut, mencakup desa ini, dan sesuai instansi yang dipilih.']);
            }
            if (! empty($recipient['institution_id'])) {
                Institution::query()->where('is_active', true)->findOrFail($recipient['institution_id']);
            }
        }

        return DB::transaction(function () use ($actor, $data): ComplaintRoutingRule {
            // Serialize edits for the same village, including creation of a new rule.
            DB::table('villages')->where('id', $data['village_id'])->lockForUpdate()->first();
            $rule = ComplaintRoutingRule::query()->firstOrNew([
                'village_id' => $data['village_id'], 'complaint_category_id' => $data['complaint_category_id'], 'urgency' => $data['urgency'],
            ]);
            $before = $rule->exists ? $rule->load('recipients')->toArray() : null;
            $rule->fill(collect($data)->except('recipients')->all() + ['updated_by' => $actor->id]);
            $rule->save();
            $rule->recipients()->delete();
            $rule->recipients()->createMany($data['recipients']);
            app(RecordUserActivity::class)->handle($actor, 'COMPLAINT_ROUTING_CONFIGURED', 'Tujuan dan SLA pengaduan diperbarui.', $rule, $before, $rule->fresh('recipients')->toArray(), $rule->village_id);

            return $rule->fresh(['category', 'recipients.user', 'recipients.institution']);
        });
    }

    public function eligible(User $user, int $villageId, ?int $institutionId = null): bool
    {
        $isAgencyRole = in_array($user->activeRoleCode(), ['operator_dinas', 'petugas_dinas'], true)
            || $user->roles()->whereIn('code', ['operator_dinas', 'petugas_dinas'])->exists();
        if ($isAgencyRole && ! $user->institution_id) {
            return false;
        }
        if ($institutionId !== null && (int) $user->institution_id !== $institutionId) {
            $villageOffice = Institution::query()->whereKey($institutionId)->where('code', 'kantor_desa')->exists();
            if (! $villageOffice || $user->institution_id || $user->scope_type !== 'village') {
                return false;
            }
        }

        return $user->is_active && $user->roles()->whereHas('permissions', fn ($q) => $q->where('code', 'pengaduan.view'))
            ->whereHas('permissions', fn ($q) => $q->where('code', 'pengaduan.follow_up'))->exists()
            && app(ComplaintScope::class)->villages($user)->whereKey($villageId)->exists();
    }
}
