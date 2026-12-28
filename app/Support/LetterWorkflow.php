<?php

namespace App\Support;

use App\Actions\RecordUserActivity;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\LetterWorkflowRun;
use App\Models\LetterWorkflowSetting;
use App\Models\MovementRegistration;
use App\Models\OfficialLetterSignature;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\User;
use App\Models\VillageOfficialAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class LetterWorkflow
{
    public const TYPES = [
        'birth' => 'Surat Kelahiran',
        'death' => 'Surat Kematian',
        'movement' => 'Surat Pindah',
        'outgoing' => 'Surat Keluar',
        'sktm' => 'Surat Keterangan Tidak Mampu (SKTM)',
        'domicile' => 'Surat Keterangan Domisili',
        'ktp_request' => 'Surat Pengantar KTP',
        'kk_request' => 'Surat Pengantar KK',
        'business' => 'Surat Keterangan Usaha',
        'income' => 'Surat Keterangan Penghasilan',
        'unmarried' => 'Surat Keterangan Belum Menikah',
        'death_cert' => 'Surat Keterangan Kematian',
        'heir' => 'Surat Keterangan Ahli Waris',
        'loss' => 'Surat Keterangan Kehilangan',
        'land' => 'Surat Keterangan Tanah',
        'skck' => 'Surat Pengantar SKCK',
        'movement_req' => 'Surat Keterangan Pindah Domisili',
        'marriage_intro' => 'Surat Pengantar Nikah',
        'stmt_domicile' => 'Surat Pernyataan Domisili',
        'stmt_unmarried' => 'Surat Pernyataan Belum Menikah',
        'stmt_poor' => 'Surat Pernyataan Tidak Mampu',
        'stmt_heir' => 'Surat Pernyataan Ahli Waris',
        'stmt_responsible' => 'Surat Pernyataan Tanggung Jawab',
        'stmt_commitment' => 'Surat Pernyataan Kesanggupan',
        'power_att_land' => 'Surat Kuasa Jual Tanah',
        'power_att_heir' => 'Surat Kuasa Ahli Waris',
        'power_att_docs' => 'Surat Kuasa Pengambilan Dokumen',
    ];

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        $types = self::TYPES;

        foreach (PublicServiceCatalog::all() as $code => $item) {
            $types[strtolower($code)] = $item['name'];
        }

        return $types;
    }

    public function type(Model $source): string
    {
        return match ($source::class) {
            BirthRegistration::class => 'birth',
            DeathRegistration::class => 'death',
            MovementRegistration::class => 'movement',
            OutgoingLetter::class => isset(LetterTemplate::types()[$key = strtolower((string) $source->letter_type)])
                ? $key
                : 'outgoing',
        };
    }

    public function villageId(Model $source): int
    {
        return match ($source::class) {
            BirthRegistration::class => $source->familyCard->village_id, DeathRegistration::class => $source->resident->village_id,
            MovementRegistration::class => $source->movement_type === 'ARRIVAL' ? $source->destination_village_id : $source->origin_village_id,
            OutgoingLetter::class => $source->village_id,
        };
    }

    public function run(Model $source): ?LetterWorkflowRun
    {
        return LetterWorkflowRun::where('letter_type', $this->type($source))->where('source_id', $source->id)->first();
    }

    public function resolvePosition(int $villageId, int $positionId, string $kind): array
    {
        $position = Position::where('is_active', true)->findOrFail($positionId);
        $query = User::where('is_active', true)->where('scope_type', 'village')->where('scope_id', $villageId)
            ->whereHas('roles', fn ($roles) => $roles->where('code', $position->code));
        $users = $query->get()->filter(fn ($u) => ! $u->isCitizen() && ($u->hasPermission('population.view') || $u->hasPermission('pelayanan_publik.view') || $u->hasPermission('surat_keluar.view')));
        if ($users->count() !== 1) {
            throw ValidationException::withMessages(['workflow' => 'Atur tepat satu akun aktif dengan role '.$position->name.' dan desa ini melalui Manajemen Pengguna.']);
        }
        $user = $users->first();
        $official = VillageOfficialAssignment::where('village_id', $villageId)->where('position_id', $positionId)
            ->where('status', 'ACTIVE')->whereDate('started_at', '<=', LocalTime::now()->toDateString())
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', LocalTime::now()->toDateString()))
            ->get()->first(fn (VillageOfficialAssignment $item) => ($item->resident_id && (int) $item->resident_id === (int) $user->resident_id)
                || OfficialLetterSignature::where('village_official_assignment_id', $item->id)->where('user_id', $user->id)->exists()
                || $item->accessGrants()->where('user_id', $user->id)->whereNull('revoked_at')->exists());

        return ['kind' => $kind, 'position_id' => $position->id, 'position_name' => $position->name,
            'official_id' => $official?->id, 'user_id' => $user->id, 'name' => $user->name];
    }

    public function definition(int $villageId, string $type): array
    {
        $setting = LetterWorkflowSetting::where('village_id', $villageId)->where('letter_type', $type)->first();
        $defaults = $type === 'outgoing' ? ['kaur_tata_usaha', 'sekretaris_desa'] : ['kasi_pemerintahan'];
        $ids = $setting?->verifier_position_ids ?? collect($defaults)->map(fn ($code) => Position::where('code', $code)->value('id'))->all();
        $signerId = $setting?->signer_position_id ?? Position::where('code', 'kepala_desa')->value('id');
        $steps = [];
        foreach ($ids as $id) {
            $steps[] = $this->resolvePosition($villageId, (int) $id, 'verify');
        }
        $steps[] = $this->resolvePosition($villageId, (int) $signerId, 'sign');
        if (count(array_unique(array_column($steps, 'user_id'))) !== count($steps)) {
            throw ValidationException::withMessages(['workflow' => 'Setiap tahap verifikasi dan penandatanganan harus ditangani akun yang berbeda.']);
        }

        $this->ensureStepsCanAccess($steps, $type);

        return $steps;
    }

    public function ensureStepsCanAccess(array $steps, string $type): void
    {
        foreach ($steps as $step) {
            $actor = User::findOrFail($step['user_id']);
            $allowed = match ($type) {
                'outgoing' => OutgoingLetterAccess::allows($actor, 'GENERAL', 'view'),
                'sktm' => OutgoingLetterAccess::allows($actor, 'SKTM', 'view'),
                default => $actor->hasPermission('population.view') || $actor->hasPermission('pelayanan_publik.view'),
            };
            if (! $allowed) {
                throw ValidationException::withMessages(['workflow' => 'Akun '.$step['name'].' belum memiliki akses melihat layanan surat ini.']);
            }
        }
    }

    public function start(Model $source, User $actor, bool $restart = false): LetterWorkflowRun
    {
        $run = $this->run($source);
        if ($run && ! $restart) {
            return $run;
        }
        $steps = $this->definition($this->villageId($source), $this->type($source));
        $history = $run?->history ?? [];
        $history[] = ['event' => $restart ? 'Diajukan ulang' : 'Diajukan', 'actor' => $actor->name, 'at' => now()->toIso8601String()];
        $run ??= new LetterWorkflowRun(['village_id' => $this->villageId($source), 'letter_type' => $this->type($source), 'source_id' => $source->id]);
        $run->fill(['steps' => $steps, 'history' => $history, 'current_step' => 0, 'state' => 'VERIFYING', 'signed_at' => null, 'issued_at' => null])->save();
        if (! $restart && in_array($source->status, ['VERIFIED', 'PENDING_APPROVAL', 'APPROVED'], true)) {
            $run->update(['current_step' => count($steps) - 1, 'state' => 'SIGNING']);
        } elseif (! $restart && $source->status === 'IN_REVIEW') {
            $run->update(['current_step' => min(1, count($steps) - 1), 'state' => count($steps) > 2 ? 'VERIFYING' : 'SIGNING']);
        }
        if ($source instanceof OutgoingLetter) {
            $source->update(['signer_id' => end($steps)['user_id']]);
        }

        return $run;
    }

    public function canAct(User $actor, Model $source, string $kind): bool
    {
        $hasViewAccess = $source instanceof OutgoingLetter
            ? OutgoingLetterAccess::allows($actor, $source->letter_type, 'view')
            : ($actor->hasPermission('population.view') || $actor->hasPermission('pelayanan_publik.view'));
        if (! $actor->is_active || $actor->isCitizen() || ! $hasViewAccess) {
            return false;
        }
        $run = $this->run($source);
        if (! $run) {
            if ($source instanceof OutgoingLetter) {
                return $kind === 'sign' ? ($actor->hasPermission('surat_keluar.approve') || $actor->hasPermission('surat_keluar.sign')) : ($actor->hasPermission('surat_keluar.precheck') || $actor->hasPermission('surat_keluar.review'));
            }
            if ($source->status === 'VERIFIED' && $kind === 'sign') {
                return $actor->hasPermission('population.approve') || $actor->hasPermission('pelayanan_publik.approve');
            }

            return $kind === 'verify' && ($actor->hasPermission('population.verify') || $actor->hasPermission('pelayanan_publik.verify'));
        }
        $step = $run->steps[$run->current_step] ?? null;
        $isStepUser = $step && (int) $step['user_id'] === $actor->id;
        $canBypassStepUser = $actor->hasActiveRole('super_admin') || ($step && empty($step['user_id']));
        $isServiceVerifier = $kind === 'verify' && $canBypassStepUser && $actor->hasPermission('pelayanan_publik.verify');
        $isServiceSigner = $kind === 'sign' && $canBypassStepUser && ($actor->hasPermission('pelayanan_publik.approve') || $actor->hasPermission('surat_keluar.approve'));

        return $actor->is_active && in_array($run->state, ['VERIFYING', 'SIGNING'], true)
            && $step && $step['kind'] === $kind && ($isStepUser || $isServiceVerifier || $isServiceSigner)
            && ($actor->hasActiveRole('super_admin') || ($actor->scope_type === 'village' && (int) $actor->scope_id === $run->village_id))
            && ! $actor->isCitizen() && ($actor->hasPermission('population.view') || $actor->hasPermission('pelayanan_publik.view') || $actor->hasPermission('surat_keluar.view'));
    }

    public function advance(User $actor, Model $source, string $kind): LetterWorkflowRun
    {
        $run = $this->run($source);
        if (! $run) {
            $run = $this->start($source, $actor);
            if ($source->status === 'VERIFIED') {
                $run->update(['current_step' => count($run->steps) - 1, 'state' => 'SIGNING']);
            }
        }
        $run = LetterWorkflowRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
        abort_unless($this->canAct($actor, $source, $kind), 403);
        $step = $run->steps[$run->current_step];
        if ($step['official_id'] && ! VillageOfficialAssignment::whereKey($step['official_id'])->where('status', 'ACTIVE')->whereDate('started_at', '<=', LocalTime::now()->toDateString())->where(fn ($q) => $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', LocalTime::now()->toDateString()))->exists()) {
            throw ValidationException::withMessages(['workflow' => 'Masa jabatan penanggung jawab berakhir. Alihkan tugas melalui pengaturan alur surat.']);
        }
        $history = $run->history;
        $history[] = ['event' => $kind === 'sign' ? 'Ditandatangani' : 'Verifikasi selesai: '.$step['position_name'], 'actor' => $actor->name, 'at' => now()->toIso8601String()];
        $next = $run->current_step + 1;
        $state = $kind === 'sign' ? ($source instanceof OutgoingLetter ? 'SIGNED' : 'ISSUED') : (($run->steps[$next]['kind'] ?? '') === 'sign' ? 'SIGNING' : 'VERIFYING');
        if ($kind === 'sign' && ! ($source instanceof OutgoingLetter && $source->letter_type === 'SKTM')) {
            $history[] = ['event' => $source instanceof OutgoingLetter ? 'Menunggu penomoran' : 'Diterbitkan', 'actor' => $actor->name, 'at' => now()->toIso8601String()];
        }
        $run->update(['current_step' => $next, 'state' => $state, 'history' => $history,
            'signed_at' => $kind === 'sign' ? now() : null, 'issued_at' => $kind === 'sign' && ! ($source instanceof OutgoingLetter) ? now() : null]);
        app(RecordUserActivity::class)->handle($actor, $kind === 'sign' ? 'LETTER_SIGNED' : 'LETTER_STEP_VERIFIED', $history[count($history) - 1]['event'], $source, after: ['workflow_id' => $run->id, 'step' => $step, 'state' => $state], villageId: $run->village_id);

        return $run;
    }

    public function returnForCorrection(User $actor, Model $source, string $note): void
    {
        validator(['reviewNote' => $note], ['reviewNote' => 'required|string|min:5|max:1000'])->validate();
        $run = $this->run($source);
        if (! $run) {
            $run = $this->start($source, $actor);
        }
        $run = LetterWorkflowRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
        abort_unless($this->canAct($actor, $source, 'verify') || $this->canAct($actor, $source, 'sign'), 403);
        $history = $run->history;
        $history[] = ['event' => 'Dikembalikan untuk perbaikan', 'actor' => $actor->name, 'note' => $note, 'at' => now()->toIso8601String()];
        $run->update(['state' => 'REVISION', 'history' => $history]);
    }

    public function description(Model $source): string
    {
        $run = $this->run($source);
        if (! $run) {
            if (in_array($source->status, ['DRAFT', 'REVISION_REQUIRED'], true)) {
                return 'Lengkapi draft dan ajukan untuk memulai verifikasi.';
            }

            if ($source->status === 'PENDING') {
                return match ($this->type($source)) {
                    'birth' => 'Verifikasi data kelahiran',
                    'death' => 'Verifikasi data kematian',
                    'movement' => 'Verifikasi perpindahan penduduk',
                    default => 'Verifikasi permohonan',
                };
            }

            return $source->status === 'APPROVED' && ! ($source instanceof OutgoingLetter) ? 'Surat selesai pada alur sebelumnya dan tetap dapat dicetak.' : 'Alur lama; tahap berikutnya mengikuti pengaturan desa.';
        }
        if ($run->state === 'REVISION') {
            return 'Perlu perbaikan oleh pemohon/pengaju.';
        }
        if ($run->state === 'SIGNED') {
            return 'Sudah ditandatangani. Menunggu penomoran oleh petugas.';
        }
        if ($run->state === 'ISSUED') {
            return 'Sudah ditandatangani dan diterbitkan. Siap dicetak.';
        }
        $step = $run->steps[$run->current_step] ?? null;

        return ($step['kind'] === 'sign' ? 'Menunggu tanda tangan' : 'Menunggu verifikasi tahap '.($run->current_step + 1)).' — '.$step['position_name'].' · '.$step['name'];
    }
}
