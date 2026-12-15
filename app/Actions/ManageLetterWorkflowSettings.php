<?php

namespace App\Actions;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\LetterWorkflowRun;
use App\Models\LetterWorkflowSetting;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LetterWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageLetterWorkflowSettings
{
    public function authorize(User $actor, int $villageId): void
    {
        abort_unless(($actor->hasPermission('profil_desa.manage') || $actor->hasPermission('profil_desa.approve')) && app(AdministrationScope::class)->allowsVillage($actor, $villageId), 403);
    }

    public function save(User $actor, int $villageId, array $input): void
    {
        $this->authorize($actor, $villageId);
        $data = validator($input, [
            'letter_type' => ['required', Rule::in(array_keys(LetterWorkflow::types()))],
            'verifier_position_ids' => ['required', 'array', 'min:1', 'max:5'],
            'verifier_position_ids.*' => ['required', 'integer', 'distinct', 'exists:positions,id'],
            'signer_position_id' => ['required', 'integer', 'exists:positions,id'],
        ])->validate();
        $engine = app(LetterWorkflow::class);
        $steps = [];
        foreach ($data['verifier_position_ids'] as $id) {
            $steps[] = $engine->resolvePosition($villageId, (int) $id, 'verify');
        }
        $steps[] = $engine->resolvePosition($villageId, (int) $data['signer_position_id'], 'sign');
        $engine->ensureStepsCanAccess($steps, $data['letter_type']);
        if (count(array_unique(array_column($steps, 'user_id'))) !== count($steps)) {
            throw ValidationException::withMessages(['workflow' => 'Pemeriksa dan penandatangan harus berbeda untuk setiap tahap.']);
        }
        DB::transaction(function () use ($actor, $villageId, $data) {
            Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
            $setting = LetterWorkflowSetting::firstOrNew(['village_id' => $villageId, 'letter_type' => $data['letter_type']]);
            $before = $setting->toArray();
            $setting->fill([...$data, 'updated_by' => $actor->id])->save();
            app(RecordUserActivity::class)->handle($actor, 'LETTER_WORKFLOW_CONFIGURED', 'Alur persetujuan surat diperbarui untuk pengajuan berikutnya.', $setting, $before, $setting->toArray(), $villageId);
        });
    }

    public function reassign(User $actor, int $runId, int $positionId, string $reason): void
    {
        validator(['reason' => $reason], ['reason' => 'required|string|min:5|max:1000'])->validate();
        $task = LetterWorkflowRun::findOrFail($runId);
        $this->authorize($actor, $task->village_id);
        DB::transaction(function () use ($actor, $runId, $positionId, $reason, $task) {
            $model = match ($task->letter_type) {
                'birth' => BirthRegistration::class,
                'death' => DeathRegistration::class,
                'movement' => MovementRegistration::class,
                'outgoing', 'sktm' => OutgoingLetter::class,
            };
            $model::whereKey($task->source_id)->lockForUpdate()->firstOrFail();
            $run = LetterWorkflowRun::whereKey($runId)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $run->village_id);
            abort_unless(in_array($run->state, ['VERIFYING', 'SIGNING'], true), 422);
            $steps = $run->steps;
            $old = $steps[$run->current_step];
            $new = app(LetterWorkflow::class)->resolvePosition($run->village_id, $positionId, $old['kind']);
            app(LetterWorkflow::class)->ensureStepsCanAccess([$new], $run->letter_type);
            foreach ($steps as $index => $step) {
                if ($index !== $run->current_step && $step['user_id'] === $new['user_id']) {
                    throw ValidationException::withMessages(['reason' => 'Akun pengganti sudah menangani tahap lain pada surat ini.']);
                }
            }
            $steps[$run->current_step] = $new;
            $history = $run->history;
            $history[] = ['event' => 'Tugas dialihkan: '.$old['name'].' → '.$new['name'], 'actor' => $actor->name, 'note' => $reason, 'at' => now()->toIso8601String()];
            $run->update(['steps' => $steps, 'history' => $history]);
            if (in_array($run->letter_type, ['outgoing', 'sktm'], true) && $new['kind'] === 'sign') {
                OutgoingLetter::whereKey($run->source_id)->update(['signer_id' => $new['user_id']]);
            }
            app(RecordUserActivity::class)->handle($actor, 'LETTER_TASK_REASSIGNED', 'Tugas surat dialihkan dengan alasan.', $run, $old, ['assignee' => $new, 'reason' => $reason], $run->village_id);
        });
    }
}
