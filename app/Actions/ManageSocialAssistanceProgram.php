<?php

namespace App\Actions;

use App\Models\SocialAssistanceProgram;
use App\Models\User;
use App\Support\SocialAssistanceCatalog;
use App\Support\SocialAssistanceScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageSocialAssistanceProgram
{
    public function __construct(private readonly SocialAssistanceScope $scope, private readonly RecordUserActivity $activity) {}

    public function save(User $actor, array $payload, ?SocialAssistanceProgram $program = null): SocialAssistanceProgram
    {
        abort_unless($actor->hasPermission('bansos.manage'), 403);
        $data = validator($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'code' => ['required', 'string', 'max:64'], 'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(SocialAssistanceCatalog::CATEGORIES))],
            'source_level' => ['required', Rule::in(array_keys(SocialAssistanceCatalog::SOURCE_LEVELS))],
            'source_name' => ['nullable', 'string', 'max:255'],
            'benefit_type' => ['required', Rule::in(array_keys(SocialAssistanceCatalog::BENEFIT_TYPES))],
            'distribution_unit' => ['required', 'string', 'max:32'],
            'default_benefit_value' => ['nullable', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'recipient_quota' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'period_label' => ['required', 'string', 'max:64'], 'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'application_opens_at' => ['required', 'date'],
            'application_closes_at' => ['required', 'date', 'after_or_equal:application_opens_at'],
            'eligibility_notes' => ['nullable', 'string', 'max:5000'],
            'requires_musdes' => ['required', 'boolean'],
            'required_special_category' => ['nullable', Rule::in(['POVERTY', 'DISABILITY', 'ELDERLY'])],
            'target_recipient_type' => ['nullable', Rule::in(['FAMILY', 'INDIVIDUAL'])],
            'criteria_family_head_only' => ['nullable', 'boolean'],
            'criteria_min_age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'criteria_max_age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'criteria_max_income' => ['nullable', 'numeric', 'min:0'],
            'criteria_max_decile' => ['nullable', 'integer', 'min:1', 'max:10'],
            'criteria_gender' => ['nullable', Rule::in(['MALE', 'FEMALE'])],
            'criteria_disability_only' => ['nullable', 'boolean'],
        ])->validate();

        abort_unless($this->scope->allowsVillage($actor, (int) $data['village_id']), 403);
        if ($program) {
            abort_unless($this->scope->apply($actor, SocialAssistanceProgram::query())->whereKey($program->id)->exists(), 403);
        }

        $duplicate = SocialAssistanceProgram::query()->where('village_id', $data['village_id'])->where('code', $data['code'])
            ->when($program, fn ($query) => $query->whereKeyNot($program->id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['form.code' => 'Kode program sudah digunakan pada desa ini.']);
        }

        $before = $program?->only(['code', 'name', 'status']);
        $saved = DB::transaction(function () use ($actor, $data, $program): SocialAssistanceProgram {
            $record = $program ? SocialAssistanceProgram::query()->lockForUpdate()->findOrFail($program->id) : new SocialAssistanceProgram;
            if ($record->exists && $record->applications()->exists()) {
                foreach (['village_id', 'benefit_type', 'distribution_unit', 'required_special_category'] as $field) {
                    if ((string) $record->{$field} !== (string) ($data[$field] ?? '')) {
                        $label = __('validation.attributes.'.$field);
                        throw ValidationException::withMessages(['form.'.$field => $label.' tidak dapat diubah karena program sudah memiliki calon penerima.']);
                    }
                }
            }
            $record->fill($data);
            if (! $record->exists) {
                $record->created_by = $actor->id;
            }
            $record->updated_by = $actor->id;
            if (! $record->exists) {
                $record->status = 'DRAFT';
            }
            $record->save();

            return $record->fresh('village');
        });
        $this->activity->handle($actor, 'SOCIAL_ASSISTANCE_PROGRAM_SAVED', 'Program bantuan sosial disimpan.', $saved, $before, $saved->only(['code', 'name', 'status']), $saved->village_id);

        return $saved;
    }

    public function transition(User $actor, SocialAssistanceProgram $program, string $target): SocialAssistanceProgram
    {
        abort_unless($actor->hasPermission('bansos.manage'), 403);
        abort_unless(in_array($target, ['OPEN', 'CLOSED', 'COMPLETED'], true), 422);

        $updated = DB::transaction(function () use ($actor, $program, $target): SocialAssistanceProgram {
            $record = SocialAssistanceProgram::query()->lockForUpdate()->findOrFail($program->id);
            abort_unless($this->scope->allowsVillage($actor, (int) $record->village_id), 403);
            $allowed = ['DRAFT' => ['OPEN'], 'OPEN' => ['CLOSED'], 'CLOSED' => ['OPEN', 'COMPLETED'], 'COMPLETED' => []];
            if (! in_array($target, $allowed[$record->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status program tidak sesuai alur.']);
            }
            $record->update(['status' => $target, 'updated_by' => $actor->id]);

            return $record->fresh();
        });
        $this->activity->handle($actor, 'SOCIAL_ASSISTANCE_PROGRAM_'.$target, 'Status program bantuan sosial diperbarui.', $updated, null, ['status' => $target], $updated->village_id);

        return $updated;
    }
}
