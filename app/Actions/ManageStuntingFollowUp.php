<?php

namespace App\Actions;

use App\Models\StuntingEducationMaterial;
use App\Models\StuntingEnrollment;
use App\Models\StuntingIntervention;
use App\Models\StuntingRecord;
use App\Models\StuntingVisit;
use App\Models\User;
use App\Models\VillageAgenda;
use App\Models\VillageBudgetLine;
use App\Support\StuntingCatalog;
use App\Support\StuntingScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManageStuntingFollowUp
{
    public function intervention(User $actor, string $enrollmentUid, array $data, string $token): StuntingIntervention
    {
        return DB::transaction(function () use ($actor, $enrollmentUid, $data, $token) {
            $e = $this->enrollment($actor, $enrollmentUid, 'intervene');
            $d = validator([...$data, 'submission_token' => $token], [
                'submission_token' => 'required|uuid', 'category' => 'required|in:SPECIFIC,SENSITIVE',
                'service_code' => ['required', Rule::in(array_keys(StuntingCatalog::SERVICES))],
                'starts_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$e->starts_at->toDateString()],
                'due_at' => 'required|date_format:Y-m-d|after_or_equal:starts_at',
                'responsible_user_id' => 'required|integer', 'budget_line_id' => 'nullable|integer',
                'plan' => 'required|string|max:3000', 'source_reference' => 'nullable|string|max:2000',
            ])->validate();
            $this->recipient($d['responsible_user_id'], $e);
            if (! empty($d['budget_line_id'])) {
                abort_unless($actor->hasPermission('apbdes.view'), 403);
                VillageBudgetLine::whereHas('budget', fn ($q) => $q->where('village_id', $e->village_id)->where('status', 'APPROVED'))->findOrFail($d['budget_line_id']);
            }
            $existing = StuntingIntervention::where('submission_token', $token)->first();
            if ($existing) {
                abort_unless($existing->created_by === $actor->id && $existing->enrollment_id === $e->id && $existing->plan === $d['plan'], 409);
                foreach (['category', 'service_code', 'responsible_user_id', 'budget_line_id', 'source_reference'] as $key) {
                    abort_unless((string) $existing->$key === (string) ($d[$key] ?? ''), 409);
                }
                abort_unless($existing->starts_at->toDateString() === $d['starts_at'] && $existing->due_at->toDateString() === $d['due_at'], 409);

                return $existing;
            }
            $i = StuntingIntervention::create([...$d, 'enrollment_id' => $e->id, 'village_id' => $e->village_id, 'created_by' => $actor->id]);
            $this->audit($actor, 'INTERVENTION_PLANNED', $i);

            return $i;
        });
    }

    public function decideIntervention(User $actor, string $uid, string $decision): void
    {
        DB::transaction(function () use ($actor, $uid, $decision) {
            // Approvers see the non-clinical program metadata, not clinical records.
            $i = app(StuntingScope::class)->apply($actor, StuntingIntervention::query(), $actor->hasPermission('stunting.individual'))->where('uid', $uid)->lockForUpdate()->firstOrFail();
            app(StuntingScope::class)->authorize($actor, 'approve', $i->village_id, $i->enrollment->posyandu_id);
            abort_unless(in_array($decision, ['APPROVED', 'CANCELLED', 'COMPLETED'], true), 422);
            abort_unless($decision === 'APPROVED' ? $i->status === 'PLANNED' : in_array($i->status, ['PLANNED', 'APPROVED'], true), 422);
            if ($decision === 'COMPLETED') {
                abort_unless(StuntingRecord::where('intervention_id', $i->id)->where('kind', 'EVALUATION')->where('status', 'VALIDATED')->whereDoesntHave('replacement')->exists(), 422, 'Lengkapi evaluasi tervalidasi sebelum menutup intervensi.');
            }
            $i->update(['status' => $decision]);
            $this->audit($actor, 'INTERVENTION_'.$decision, $i);
        });
    }

    public function schedule(User $actor, string $enrollmentUid, array $data, string $token): StuntingVisit
    {
        return DB::transaction(function () use ($actor, $enrollmentUid, $data, $token) {
            $e = $this->enrollment($actor, $enrollmentUid, 'schedule');
            $d = validator([...$data, 'submission_token' => $token], [
                'submission_token' => 'required|uuid', 'kind' => 'required|in:HOME_VISIT,POSYANDU,COUNSELING,MONITORING',
                'scheduled_at' => 'required|date_format:Y-m-d\TH:i', 'responsible_user_id' => 'required|integer',
                'notes' => 'nullable|string|max:2000',
            ])->validate();
            $recipient = $this->recipient($d['responsible_user_id'], $e);
            $at = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $d['scheduled_at'], config('app.display_timezone', 'Asia/Makassar'))->utc();
            abort_if($at->isPast(), 422, 'Jadwal harus setelah waktu sekarang.');
            $existing = StuntingVisit::where('submission_token', $token)->first();
            if ($existing) {
                abort_unless($existing->created_by === $actor->id && $existing->enrollment_id === $e->id && $existing->scheduled_at->equalTo($at), 409);
                foreach (['kind', 'responsible_user_id', 'notes'] as $key) {
                    abort_unless((string) $existing->$key === (string) ($d[$key] ?? ''), 409);
                }

                return $existing;
            }
            // Only generic service information is exposed to the general agenda.
            $agenda = VillageAgenda::create(['village_id' => $e->village_id, 'agenda_type' => 'SERVICE_SCHEDULE',
                'title' => 'Pelayanan kesehatan keluarga', 'description' => 'Rincian tersedia bagi petugas berwenang pada modul stunting.',
                'location' => 'Wilayah pelayanan desa', 'starts_at' => $at, 'ends_at' => $at->addHour(),
                'responsible_user_id' => $recipient->id, 'status' => 'SCHEDULED', 'created_by' => $actor->id]);
            $visit = StuntingVisit::create([...$d, 'scheduled_at' => $at, 'remind_at' => $at->subDay(),
                'enrollment_id' => $e->id, 'village_id' => $e->village_id, 'agenda_id' => $agenda->id,
                'role_code' => $recipient->activeRoleCode(), 'created_by' => $actor->id]);
            $this->audit($actor, 'VISIT_SCHEDULED', $visit);

            return $visit;
        });
    }

    public function finishVisit(User $actor, string $uid, ?int $resultId): void
    {
        DB::transaction(function () use ($actor, $uid, $resultId) {
            $visit = app(StuntingScope::class)->apply($actor, StuntingVisit::query())->where('uid', $uid)->lockForUpdate()->firstOrFail();
            app(StuntingScope::class)->authorize($actor, 'schedule', $visit->village_id, $visit->enrollment->posyandu_id);
            abort_unless($visit->status === 'SCHEDULED', 422);
            if ($resultId) {
                StuntingRecord::where('enrollment_id', $visit->enrollment_id)->where('kind', 'VISIT')->where('status', 'VALIDATED')->whereDate('recorded_at', '>=', $visit->scheduled_at->timezone(config('app.display_timezone'))->toDateString())->whereDoesntHave('replacement')->findOrFail($resultId);
                abort_if(StuntingVisit::where('result_record_id', $resultId)->whereKeyNot($visit->id)->exists(), 422, 'Hasil kunjungan sudah digunakan jadwal lain.');
            }
            $visit->update(['status' => $resultId ? 'COMPLETED' : 'CANCELLED', 'result_record_id' => $resultId]);
            $visit->agenda?->update(['status' => $visit->status]);
            $this->audit($actor, 'VISIT_'.$visit->status, $visit);
        });
    }

    public function education(User $actor, array $data): StuntingEducationMaterial
    {
        $d = validator($data, ['village_id' => 'required|integer', 'title' => 'required|string|max:255',
            'category' => 'required|in:NUTRITION,PREGNANCY,HYGIENE,PARENTING', 'content' => 'required|string|max:20000',
            'source_url' => 'required|url:http,https|max:1000'])->validate();
        app(StuntingScope::class)->authorize($actor, 'educate', $d['village_id']);

        return DB::transaction(function () use ($actor, $d) {
            $m = StuntingEducationMaterial::create([...$d, 'created_by' => $actor->id]);
            $this->audit($actor, 'EDUCATION_DRAFTED', $m);

            return $m;
        });
    }

    public function publish(User $actor, string $uid): void
    {
        DB::transaction(function () use ($actor, $uid) {
            $m = app(StuntingScope::class)->apply($actor, StuntingEducationMaterial::query(), false)->where('uid', $uid)->lockForUpdate()->firstOrFail();
            app(StuntingScope::class)->authorize($actor, 'publish', $m->village_id);
            abort_unless(in_array($actor->activeRoleCode(), ['bidan', 'petugas_gizi', 'operator_puskesmas'], true) && $m->created_by !== $actor->id && $m->status === 'DRAFT', 422);
            $m->update(['status' => 'PUBLISHED', 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
            $this->audit($actor, 'EDUCATION_PUBLISHED', $m);
        });
    }

    private function enrollment(User $actor, string $uid, string $permission): StuntingEnrollment
    {
        $e = app(StuntingScope::class)->apply($actor, StuntingEnrollment::query())->where('uid', $uid)->lockForUpdate()->firstOrFail();
        app(StuntingScope::class)->authorize($actor, $permission, $e->village_id, $e->posyandu_id);
        abort_if($e->ends_at !== null, 422, 'Kepesertaan sudah ditutup.');

        return $e;
    }

    private function recipient(int $id, StuntingEnrollment $e): User
    {
        $u = User::findOrFail($id);
        foreach ($u->roles()->pluck('code') as $role) {
            $candidate = (clone $u)->useActiveRole($role);
            if ($candidate->hasPermission('stunting.schedule') && app(StuntingScope::class)->apply($candidate, StuntingEnrollment::query())->whereKey($e->id)->exists()) {
                return $candidate;
            }
        }
        abort(422, 'Penanggung jawab tidak mempunyai penugasan aktif pada sasaran ini.');
    }

    private function audit(User $actor, string $action, Model $model): void
    {
        app(RecordUserActivity::class)->handle($actor, 'STUNTING_'.$action, 'Tindak lanjut program stunting diperbarui.', $model,
            after: ['uid' => $model->uid, 'status' => $model->status], villageId: $model->village_id);
    }
}
