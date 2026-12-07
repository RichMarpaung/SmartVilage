<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceProgram;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Support\SocialAssistanceCatalog;
use App\Support\SocialAssistanceScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageSocialAssistanceApplication
{
    public function __construct(private readonly SocialAssistanceScope $scope, private readonly RecordUserActivity $activity) {}

    public function saveDraft(User $actor, array $payload, ?SocialAssistanceApplication $application = null): SocialAssistanceApplication
    {
        abort_unless($actor->hasPermission('bansos.manage') || $actor->hasPermission('bansos.submit'), 403);
        foreach (['resident_id', 'family_socioeconomic_profile_id', 'special_population_record_id'] as $field) {
            if (array_key_exists($field, $payload) && $payload[$field] === '') {
                $payload[$field] = null;
            }
        }
        $data = validator($payload, [
            'social_assistance_program_id' => ['required', 'integer', 'exists:social_assistance_programs,id'],
            'family_card_id' => ['required', 'integer', 'exists:family_cards,id'],
            'recipient_type' => ['required', Rule::in(['FAMILY', 'INDIVIDUAL'])],
            'resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'family_socioeconomic_profile_id' => ['nullable', 'integer', 'exists:family_socioeconomic_profiles,id'],
            'special_population_record_id' => ['nullable', 'integer', 'exists:special_population_records,id'],
            'source' => ['required', Rule::in(array_keys(SocialAssistanceCatalog::SOURCES))],
            'eligibility_notes' => ['nullable', 'string', 'max:5000'],
            'proposal_notes' => ['nullable', 'string', 'max:5000'],
            'requested_value' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
        ])->validate();

        $program = $this->scope->apply($actor, SocialAssistanceProgram::query())->findOrFail($data['social_assistance_program_id']);
        $this->ensureRecipient($program, $data, false);
        $key = $data['recipient_type'] === 'FAMILY' ? 'F:'.$data['family_card_id'] : 'R:'.$data['resident_id'];
        $duplicate = SocialAssistanceApplication::query()->where('social_assistance_program_id', $program->id)
            ->where('active_recipient_key', $key)->when($application, fn ($query) => $query->whereKeyNot($application->id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['form.family_card_id' => 'Penerima sudah memiliki pengajuan aktif pada program ini.']);
        }

        $saved = DB::transaction(function () use ($actor, $data, $key, $application): SocialAssistanceApplication {
            $record = $application ? SocialAssistanceApplication::query()->lockForUpdate()->findOrFail($application->id) : new SocialAssistanceApplication;
            if ($record->exists) {
                abort_unless($this->scope->apply($actor, SocialAssistanceApplication::query())->whereKey($record->id)->exists(), 403);
                if (! in_array($record->status, ['DRAFT', 'REVISION_REQUIRED'], true)) {
                    throw ValidationException::withMessages(['form' => 'Pengajuan yang sedang diproses tidak dapat diedit.']);
                }
            }
            $from = $record->status ?: null;
            $record->fill($data);
            if (! $record->exists) {
                $record->created_by = $actor->id;
            }
            $record->recipient_key = $key;
            $record->active_recipient_key = $key;
            $record->status = $record->exists && $record->status === 'REVISION_REQUIRED' ? 'REVISION_REQUIRED' : 'DRAFT';
            $record->updated_by = $actor->id;
            $record->save();
            $record->events()->create([
                'actor_id' => $actor->id, 'from_status' => $from, 'to_status' => $record->status,
                'action' => $from ? 'DRAFT_UPDATED' : 'DRAFT_CREATED', 'occurred_at' => now(),
            ]);

            return $record->fresh(['program', 'familyCard.head', 'resident']);
        });
        $this->activity->handle($actor, 'SOCIAL_ASSISTANCE_APPLICATION_SAVED', 'Draf calon penerima bantuan sosial disimpan.', $saved, null, ['status' => $saved->status, 'program_id' => $saved->social_assistance_program_id], $program->village_id);

        return $saved;
    }

    public function submit(User $actor, SocialAssistanceApplication $application): SocialAssistanceApplication
    {
        abort_unless($actor->hasPermission('bansos.submit'), 403);

        $updated = DB::transaction(function () use ($actor, $application): SocialAssistanceApplication {
            $record = SocialAssistanceApplication::query()->with('program')->lockForUpdate()->findOrFail($application->id);
            abort_unless($this->scope->allowsVillage($actor, (int) $record->program->village_id), 403);
            if (! in_array($record->status, ['DRAFT', 'REVISION_REQUIRED'], true)) {
                throw ValidationException::withMessages(['status' => 'Pengajuan tidak berada pada tahap yang dapat diajukan.']);
            }
            $today = today()->toDateString();
            if ($record->program->status !== 'OPEN') {
                throw ValidationException::withMessages(['status' => 'Program belum dibuka atau sudah ditutup. Buka kembali program terlebih dahulu sebelum mengajukan verifikasi.']);
            }
            if ($today < $record->program->application_opens_at->toDateString() || $today > $record->program->application_closes_at->toDateString()) {
                throw ValidationException::withMessages(['status' => 'Masa pendaftaran program ('.$record->program->application_opens_at->format('d/m/Y').' s/d '.$record->program->application_closes_at->format('d/m/Y').') tidak aktif hari ini. Perpanjang tanggal tutup pendaftaran pada menu Edit Program.']);
            }
            $data = $record->only(['family_card_id', 'recipient_type', 'resident_id', 'family_socioeconomic_profile_id', 'special_population_record_id']);
            $this->ensureRecipient($record->program, $data, true);
            $duplicate = SocialAssistanceApplication::query()->where('social_assistance_program_id', $record->social_assistance_program_id)
                ->where('active_recipient_key', $record->recipient_key)->whereKeyNot($record->id)->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['status' => 'Penerima sudah memiliki pengajuan aktif pada program ini.']);
            }
            $from = $record->status;
            $record->update(['status' => 'SUBMITTED', 'submitted_by' => $actor->id, 'submitted_at' => now(), 'active_recipient_key' => $record->recipient_key, 'updated_by' => $actor->id]);
            $record->events()->create(['actor_id' => $actor->id, 'from_status' => $from, 'to_status' => 'SUBMITTED', 'action' => 'SUBMITTED', 'occurred_at' => now()]);

            return $record->fresh('program');
        });
        $this->activity->handle($actor, 'SOCIAL_ASSISTANCE_APPLICATION_SUBMITTED', 'Calon penerima bantuan sosial diajukan.', $updated, null, ['status' => 'SUBMITTED'], $updated->program->village_id);

        return $updated;
    }

    public function cancelSubmission(User $actor, SocialAssistanceApplication $application): SocialAssistanceApplication
    {
        abort_unless($actor->hasPermission('bansos.submit') || $actor->hasPermission('bansos.manage'), 403);

        $updated = DB::transaction(function () use ($actor, $application): SocialAssistanceApplication {
            $record = SocialAssistanceApplication::query()->with('program')->lockForUpdate()->findOrFail($application->id);
            abort_unless($this->scope->allowsVillage($actor, (int) $record->program->village_id), 403);
            if ($record->status !== 'SUBMITTED') {
                throw ValidationException::withMessages(['status' => 'Hanya pengajuan berstatus Diajukan (Menunggu Verifikasi) yang dapat dibatalkan pengajuannya.']);
            }

            $record->update([
                'status' => 'DRAFT',
                'submitted_by' => null,
                'submitted_at' => null,
                'updated_by' => $actor->id,
            ]);

            $record->events()->create([
                'actor_id' => $actor->id,
                'from_status' => 'SUBMITTED',
                'to_status' => 'DRAFT',
                'action' => 'SUBMISSION_CANCELLED',
                'notes' => 'Pengajuan verifikasi dibatalkan dan dikembalikan ke Draf.',
                'occurred_at' => now(),
            ]);

            return $record->fresh('program');
        });

        $this->activity->handle(
            $actor,
            'SOCIAL_ASSISTANCE_APPLICATION_CANCELLED',
            'Pengajuan calon penerima bantuan sosial dibatalkan dan dikembalikan ke Draf.',
            $updated,
            ['status' => 'SUBMITTED'],
            ['status' => 'DRAFT'],
            $updated->program->village_id,
        );

        return $updated;
    }

    public function removeCandidate(User $actor, SocialAssistanceApplication $application): void
    {
        abort_unless($actor->hasPermission('bansos.submit') || $actor->hasPermission('bansos.manage'), 403);

        $meta = DB::transaction(function () use ($actor, $application): array {
            $record = SocialAssistanceApplication::query()
                ->with(['program', 'familyCard.head', 'resident'])
                ->lockForUpdate()
                ->findOrFail($application->id);

            abort_unless($this->scope->allowsVillage($actor, (int) $record->program->village_id), 403);

            if (! in_array($record->status, ['DRAFT', 'REVISION_REQUIRED', 'SUBMITTED'], true)) {
                throw ValidationException::withMessages(['status' => 'Calon penerima yang sudah diverifikasi, disetujui, atau disalurkan tidak dapat dihapus dari daftar.']);
            }

            if ($record->distributions()->exists()) {
                throw ValidationException::withMessages(['status' => 'Calon penerima yang sudah memiliki riwayat penyaluran tidak dapat dihapus.']);
            }

            if (DB::table('complaint_social_assistance_links')->where('social_assistance_application_id', $record->id)->exists()) {
                throw ValidationException::withMessages(['status' => 'Calon penerima yang terhubung dengan pengaduan masyarakat tidak dapat dihapus.']);
            }

            $info = [
                'village_id' => (int) $record->program->village_id,
                'program_id' => $record->social_assistance_program_id,
                'previous_status' => $record->status,
                'recipient_name' => $record->recipient_type === 'INDIVIDUAL'
                    ? ($record->resident?->full_name ?? 'Calon Penerima')
                    : ($record->familyCard->head?->full_name ?? 'Keluarga'),
                'family_card_number' => $record->familyCard->number,
            ];

            $record->events()->delete();
            $record->delete();

            return $info;
        });

        $this->activity->handle(
            $actor,
            'SOCIAL_ASSISTANCE_APPLICATION_DELETED',
            'Calon penerima bantuan sosial dibatalkan dan dihapus dari daftar.',
            null,
            ['status' => $meta['previous_status']],
            [
                'program_id' => $meta['program_id'],
                'recipient_name' => $meta['recipient_name'],
                'family_card_number' => $meta['family_card_number'],
            ],
            $meta['village_id'],
        );
    }

    private function ensureRecipient(SocialAssistanceProgram $program, array $data, bool $strict): void
    {
        $card = FamilyCard::query()->where('status', 'ACTIVE')->findOrFail($data['family_card_id']);
        if ((int) $card->village_id !== (int) $program->village_id) {
            throw ValidationException::withMessages(['form.family_card_id' => 'Kartu Keluarga tidak berada pada desa program.']);
        }

        if ($data['recipient_type'] === 'INDIVIDUAL') {
            if (empty($data['resident_id']) || ! $card->members()->whereKey($data['resident_id'])->where('life_status', 'ALIVE')->where('verification_status', 'VERIFIED')->exists()) {
                throw ValidationException::withMessages(['form.resident_id' => 'Penerima individu harus anggota keluarga aktif dan terverifikasi.']);
            }
        } elseif (! empty($data['resident_id'])) {
            throw ValidationException::withMessages(['form.resident_id' => 'Penerima keluarga tidak boleh menunjuk satu penduduk.']);
        }

        if (! empty($data['family_socioeconomic_profile_id'])) {
            $validDdk = FamilySocioeconomicProfile::query()->whereKey($data['family_socioeconomic_profile_id'])->where('family_card_id', $card->id)->exists();
            if (! $validDdk) {
                throw ValidationException::withMessages(['form.family_socioeconomic_profile_id' => 'DDK tidak berasal dari keluarga penerima.']);
            }
        } elseif ($strict) {
            throw ValidationException::withMessages(['form.family_socioeconomic_profile_id' => 'Data Dasar Keluarga wajib dipilih sebelum pengajuan.']);
        }

        if (! $program->required_special_category) {
            return;
        }
        if (empty($data['special_population_record_id'])) {
            if (! $strict) {
                return;
            }
            throw ValidationException::withMessages(['form.special_population_record_id' => 'Hasil penetapan Data Khusus wajib dipilih untuk program ini.']);
        }
        $special = SpecialPopulationRecord::query()->findOrFail($data['special_population_record_id']);
        $valid = $special->category === $program->required_special_category && $special->status === 'APPROVED'
            && (! $special->valid_from || $special->valid_from->lte(today()))
            && (! $special->valid_until || $special->valid_until->gte(today()));
        $sameSubject = $special->category === 'POVERTY'
            ? (int) $special->family_card_id === (int) $card->id
            : $data['recipient_type'] === 'INDIVIDUAL' && (int) $special->resident_id === (int) $data['resident_id'];
        if (! $valid || ! $sameSubject) {
            throw ValidationException::withMessages(['form.special_population_record_id' => 'Data Khusus tidak aktif, tidak sesuai kategori, atau bukan milik penerima.']);
        }
    }
}
