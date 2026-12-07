<?php

namespace App\Actions;

use App\Models\FamilySocioeconomicProfile;
use App\Models\StuntingEducationMaterial;
use App\Models\StuntingEnrollment;
use App\Models\StuntingIntervention;
use App\Models\StuntingRecord;
use App\Models\StuntingSession;
use App\Models\User;
use App\Models\VillageFinanceTransaction;
use App\Support\ChildGrowthCalculator;
use App\Support\LocalTime;
use App\Support\StuntingCatalog;
use App\Support\StuntingScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordStuntingService
{
    public function handle(User $actor, string $enrollmentUid, array $data, string $token, ?string $correctionUid = null): StuntingRecord
    {
        return DB::transaction(function () use ($actor, $enrollmentUid, $data, $token, $correctionUid) {
            $scope = app(StuntingScope::class);
            $e = $scope->apply($actor, StuntingEnrollment::query())->where('uid', $enrollmentUid)->lockForUpdate()->firstOrFail();
            $scope->authorize($actor, $correctionUid ? 'correct' : 'input', $e->village_id, $e->posyandu_id);
            $kind = $data['kind'] ?? '';
            abort_unless(isset(StuntingCatalog::KINDS[$kind]), 422);
            if ($kind === 'ANC') {
                abort_unless($e->subject->kind === 'PREGNANCY' && in_array($actor->activeRoleCode(), ['bidan', 'operator_puskesmas'], true), 403);
            }
            if ($kind === 'MEASUREMENT') {
                abort_unless($e->subject->kind === 'CHILD', 422);
            }
            if ($actor->activeRoleCode() === 'pendamping_keluarga') {
                abort_unless(in_array($kind, ['RISK', 'VISIT'], true), 403);
            }
            if ($actor->activeRoleCode() === 'tpps_desa') {
                abort_unless(in_array($kind, ['RISK', 'VISIT', 'EVALUATION'], true), 403);
            }
            $rules = [];
            $attributes = [];
            foreach (StuntingCatalog::fields($kind) as $key => $field) {
                $rules['payload.'.$key] = $field[2];
                $attributes['payload.'.$key] = $field[0];
            }
            if ($correctionUid) {
                $rules['payload.correction_reason'] = 'required|string|max:1000';
            }
            $d = validator([...$data, 'token' => $token], [
                'token' => 'required|uuid', 'kind' => ['required', Rule::in(array_keys(StuntingCatalog::KINDS))],
                'recorded_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$e->starts_at->toDateString(), 'before_or_equal:'.LocalTime::now()->toDateString()],
                'session_id' => 'nullable|integer', 'intervention_id' => 'nullable|integer', 'ddk_profile_id' => 'nullable|integer',
                'education_material_id' => 'nullable|integer', 'finance_transaction_id' => 'nullable|integer', ...$rules,
                'measurement_record_id' => 'nullable|integer|prohibited_unless:kind,RISK',
            ], [], $attributes)->validate();
            abort_if($e->ends_at && $d['recorded_at'] > $e->ends_at->toDateString(), 422);
            $previous = $correctionUid ? $e->records()->where('uid', $correctionUid)->where('kind', $kind)->lockForUpdate()->firstOrFail() : null;
            $existing = StuntingRecord::where('submission_token', $token)->first();
            if ($existing) {
                foreach (['session_id', 'intervention_id', 'ddk_profile_id', 'education_material_id', 'finance_transaction_id', 'measurement_record_id'] as $key) {
                    abort_unless((int) $existing->$key === (int) ($d[$key] ?? 0), 409, 'Token sudah digunakan dengan referensi berbeda.');
                }
                abort_unless($existing->created_by === $actor->id && $existing->enrollment_id === $e->id && $existing->kind === $kind
                    && $existing->supersedes_id === $previous?->id && $existing->recorded_at->toDateString() === $d['recorded_at']
                    && array_intersect_key($existing->payload, $d['payload']) == $d['payload'], 409, 'Token sudah digunakan untuk data berbeda.');

                return $existing;
            }
            if ($previous?->replacement()->exists()) {
                throw ValidationException::withMessages(['payload.correction_reason' => 'Versi ini sudah memiliki koreksi.']);
            }
            if (! empty($d['session_id'])) {
                StuntingSession::where('posyandu_id', $e->posyandu_id)->where('village_id', $e->village_id)
                    ->whereDate('service_date', $d['recorded_at'])->when(! $previous || (int) $previous->session_id !== (int) $d['session_id'], fn ($q) => $q->where('status', 'OPEN'))->findOrFail($d['session_id']);
            }
            if (! empty($d['intervention_id'])) {
                StuntingIntervention::where('enrollment_id', $e->id)->where('status', 'APPROVED')->findOrFail($d['intervention_id']);
            }
            if ($kind === 'EVALUATION' && empty($d['intervention_id'])) {
                throw ValidationException::withMessages(['intervention_id' => 'Pilih intervensi yang dievaluasi.']);
            }
            if (! empty($d['ddk_profile_id'])) {
                $ddk = FamilySocioeconomicProfile::where('family_card_id', $e->family_card_id)->findOrFail($d['ddk_profile_id']);
                abort_if($ddk->assessed_at->toDateString() > $d['recorded_at'] || ($ddk->valid_until && $ddk->valid_until->toDateString() < $d['recorded_at']), 422, 'Versi DDK tidak berlaku pada tanggal penilaian.');
            }
            if (! empty($d['education_material_id'])) {
                StuntingEducationMaterial::where('village_id', $e->village_id)->where('status', 'PUBLISHED')->findOrFail($d['education_material_id']);
            }
            if (! empty($d['finance_transaction_id'])) {
                abort_unless($actor->hasPermission('pengeluaran_keuangan.view'), 403);
                VillageFinanceTransaction::where('village_id', $e->village_id)->where('status', 'POSTED')->where('transaction_type', 'EXPENSE')->findOrFail($d['finance_transaction_id']);
            }
            if ($kind === 'MEASUREMENT') {
                validator(['recorded_at' => $d['recorded_at']], ['recorded_at' => ['after_or_equal:'.$e->subject->birthDate()->toDateString(), 'before:'.$e->subject->birthDate()->copy()->addYears(5)->toDateString()]])->validate();
                if (! $previous && $e->records()->where('kind', $kind)->whereDate('recorded_at', $d['recorded_at'])->exists() && empty(trim($d['payload']['repeat_reason'] ?? ''))) {
                    throw ValidationException::withMessages(['payload.repeat_reason' => 'Isi alasan pengukuran ulang pada tanggal yang sama.']);
                }
                $d['payload']['assessment'] = app(ChildGrowthCalculator::class)->assess($e->subject->birthDate()->toDateString(), $d['recorded_at'], $e->subject->gender(), $d['payload']);
            }
            if ($kind === 'RISK') {
                if (empty($d['ddk_profile_id'])) {
                    validator($d, ['payload.ddk_missing_reason' => 'required|string|max:1000'])->validate();
                }
                if (! empty($d['measurement_record_id'])) {
                    $measurement = $scope->apply($actor, StuntingRecord::query())->where('village_id', $e->village_id)->where('kind', 'MEASUREMENT')->where('status', 'VALIDATED')
                        ->whereHas('enrollment', fn ($q) => $q->where('family_card_id', $e->family_card_id))->whereDoesntHave('replacement')
                        ->whereDate('recorded_at', '<=', $d['recorded_at'])->findOrFail($d['measurement_record_id']);
                    $d['payload']['measurement_reference'] = ['uid' => $measurement->uid, 'assessment_version' => $measurement->payload['assessment']['version']];
                }
                $risk = collect($d['payload'])->filter(fn ($v, $k) => str_ends_with($k, '_risk'));
                $d['payload']['risk_summary'] = $risk->contains('YES') ? 'FOLLOW_UP' : ($risk->contains('UNKNOWN') ? 'INCOMPLETE' : 'NO_IDENTIFIED_RISK');
                $d['payload']['rule_version'] = 'confirmed-indicators-v1';
                $d['payload']['ddk_version'] = isset($ddk) ? $ddk->version : null;
            }
            if ($kind === 'SERVICE' && $d['payload']['service_code'] === 'SOCIAL_ASSISTANCE') {
                validator($d['payload'], ['external_reference' => 'required|string', 'manual_reason' => 'required|string'])->validate();
            }
            $record = StuntingRecord::create([
                ...collect($d)->except(['token'])->all(), 'enrollment_id' => $e->id, 'village_id' => $e->village_id,
                'submission_token' => $token, 'supersedes_id' => $previous?->id, 'created_by' => $actor->id,
            ]);
            $this->audit($actor, 'RECORDED', $record);

            return $record;
        });
    }

    public function transition(User $actor, string $uid, string $transition, ?string $note = null): StuntingRecord
    {
        return DB::transaction(function () use ($actor, $uid, $transition, $note) {
            $scope = app(StuntingScope::class);
            $r = $scope->apply($actor, StuntingRecord::query())->where('uid', $uid)->lockForUpdate()->firstOrFail();
            abort_if($r->replacement()->exists(), 422, 'Gunakan versi koreksi terbaru.');
            $scope->authorize($actor, $transition === 'SUBMIT' ? 'submit' : 'validate', $r->village_id, $r->enrollment->posyandu_id);
            if ($transition === 'SUBMIT') {
                abort_unless($r->status === 'DRAFT' && $r->created_by === $actor->id, 422);
                $r->update(['status' => 'SUBMITTED', 'submitted_by' => $actor->id, 'submitted_at' => now()]);
            } else {
                abort_unless(in_array($transition, ['VALIDATE', 'RETURN'], true), 422);
                abort_unless(in_array($actor->activeRoleCode(), ['bidan', 'petugas_gizi', 'operator_puskesmas'], true)
                    || ($actor->activeRoleCode() === 'tpps_desa' && in_array($r->kind, ['RISK', 'VISIT', 'EVALUATION'], true)), 403);
                if ($r->kind === 'ANC') {
                    abort_unless(in_array($actor->activeRoleCode(), ['bidan', 'operator_puskesmas'], true), 403);
                }
                abort_unless($r->status === 'SUBMITTED' && $r->created_by !== $actor->id && $r->submitted_by !== $actor->id, 422, 'Validator harus berbeda dengan pencatat dan pengaju.');
                if ($transition === 'RETURN') {
                    validator(['review_note' => $note], ['review_note' => 'required|string|max:2000'])->validate();
                }
                if ($transition === 'VALIDATE' && $r->kind === 'MEASUREMENT') {
                    abort_if(app()->environment('production') && ! config('stunting.clinical_standard_reviewed'), 422, 'Aktivasi validasi produksi menunggu pengesahan standar oleh penanggung jawab kesehatan.');
                    abort_if(collect($r->payload['assessment']['flags'])->contains(true), 422, 'Indikator tidak lengkap / di luar rentang kewajaran. Kembalikan untuk verifikasi atau pengukuran ulang.');
                }
                $r->update(['status' => $transition === 'VALIDATE' ? 'VALIDATED' : 'RETURNED', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $note]);
            }
            $this->audit($actor, $transition, $r);

            return $r;
        });
    }

    private function audit(User $actor, string $action, StuntingRecord $record): void
    {
        app(RecordUserActivity::class)->handle($actor, 'STUNTING_'.$action, 'Riwayat pelayanan stunting diperbarui.', $record,
            after: ['uid' => $record->uid, 'kind' => $record->kind, 'status' => $record->status, 'supersedes_id' => $record->supersedes_id], villageId: $record->village_id);
    }
}
