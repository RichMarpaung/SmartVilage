<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Resident;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Support\PopulationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageSpecialPopulationRecord
{
    public function __construct(private readonly PopulationScope $scope) {}

    public function submit(User $user, array $payload, ?SpecialPopulationRecord $record = null): SpecialPopulationRecord
    {
        abort_unless($user->hasPermission($record ? 'population.update' : 'population.create'), 403);

        return DB::transaction(function () use ($user, $payload, $record): SpecialPopulationRecord {
            $category = (string) ($payload['category'] ?? '');
            $this->ensureSubjectIsValid($category, $payload);
            $this->ensurePayloadIsInScope($user, $category, $payload);

            if ($record) {
                $record = SpecialPopulationRecord::query()->lockForUpdate()->findOrFail($record->id);
                $this->ensureRecordIsInScope($user, $record);

                if (! in_array($record->status, ['PENDING', 'REJECTED'], true)) {
                    throw ValidationException::withMessages(['form' => 'Data yang sudah diverifikasi tidak dapat diubah.']);
                }

                $this->ensureNoDuplicate($category, $payload, $record);
                $record->update([
                    ...$payload,
                    'status' => 'PENDING',
                    'submitted_by' => $user->id,
                    'verified_by' => null,
                    'verified_at' => null,
                    'approved_by' => null,
                    'approved_at' => null,
                    'rejected_by' => null,
                    'rejected_at' => null,
                    'review_note' => null,
                ]);

                return $record->fresh();
            }

            $this->ensureNoDuplicate($category, $payload);

            return SpecialPopulationRecord::query()->create([
                ...$payload,
                'status' => 'PENDING',
                'submitted_by' => $user->id,
            ]);
        });
    }

    public function verify(User $reviewer, SpecialPopulationRecord $record): void
    {
        abort_unless($reviewer->hasPermission('population.verify'), 403);

        DB::transaction(function () use ($reviewer, $record): void {
            $record = SpecialPopulationRecord::query()->lockForUpdate()->findOrFail($record->id);
            $this->ensureRecordIsInScope($reviewer, $record);
            $this->ensureStatus($record, 'PENDING');
            $record->update([
                'status' => 'VERIFIED',
                'verified_by' => $reviewer->id,
                'verified_at' => now(),
                'review_note' => null,
            ]);
        });
    }

    public function approve(User $approver, SpecialPopulationRecord $record): void
    {
        abort_unless($approver->hasPermission('population.approve'), 403);

        DB::transaction(function () use ($approver, $record): void {
            $record = SpecialPopulationRecord::query()->lockForUpdate()->findOrFail($record->id);
            $this->ensureRecordIsInScope($approver, $record);
            $this->ensureStatus($record, 'VERIFIED');
            $this->ensureSubjectIsValid($record->category, $record->getAttributes());
            $record->update([
                'status' => 'APPROVED',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'review_note' => null,
            ]);

        });
    }

    public function reject(User $reviewer, SpecialPopulationRecord $record, string $note): void
    {
        $note = trim($note);
        if (mb_strlen($note) < 5) {
            throw ValidationException::withMessages(['review' => 'Alasan penolakan wajib diisi minimal 5 karakter.']);
        }

        DB::transaction(function () use ($reviewer, $record, $note): void {
            $record = SpecialPopulationRecord::query()->lockForUpdate()->findOrFail($record->id);

            $permission = $record->status === 'PENDING' ? 'population.verify' : 'population.approve';
            abort_unless($reviewer->hasPermission($permission), 403);
            $this->ensureRecordIsInScope($reviewer, $record);

            if (! in_array($record->status, ['PENDING', 'VERIFIED'], true)) {
                throw ValidationException::withMessages(['review' => 'Data ini sudah selesai diproses.']);
            }

            $record->update([
                'status' => 'REJECTED',
                'rejected_by' => $reviewer->id,
                'rejected_at' => now(),
                'review_note' => $note,
            ]);
        });
    }

    public function archive(User $actor, SpecialPopulationRecord $record): void
    {
        abort_unless($actor->hasPermission('population.delete'), 403);

        DB::transaction(function () use ($actor, $record): void {
            $record = SpecialPopulationRecord::query()->lockForUpdate()->findOrFail($record->id);
            $this->ensureRecordIsInScope($actor, $record);

            if ($record->status === 'APPROVED') {
                throw ValidationException::withMessages(['record' => 'Data yang sudah ditetapkan tidak dapat dihapus.']);
            }

            $record->delete();
        });
    }

    private function ensureSubjectIsValid(string $category, array $payload): void
    {
        if (! in_array($category, ['POVERTY', 'DISABILITY', 'ELDERLY'], true)) {
            throw ValidationException::withMessages(['form.category' => 'Kategori data khusus tidak valid.']);
        }

        if ($category === 'POVERTY') {
            if (empty($payload['family_card_id']) || ! empty($payload['resident_id'])) {
                throw ValidationException::withMessages(['form.family_card_id' => 'Penduduk miskin harus ditetapkan berdasarkan kartu keluarga.']);
            }

            FamilyCard::query()->where('status', 'ACTIVE')->findOrFail($payload['family_card_id']);

            if (! empty($payload['family_socioeconomic_profile_id'])) {
                $profileExists = FamilySocioeconomicProfile::query()
                    ->whereKey($payload['family_socioeconomic_profile_id'])
                    ->where('family_card_id', $payload['family_card_id'])
                    ->exists();

                if (! $profileExists) {
                    throw ValidationException::withMessages(['form.family_socioeconomic_profile_id' => 'Data dasar tidak berasal dari Kartu Keluarga yang dipilih.']);
                }
            }

            return;
        }

        if (empty($payload['resident_id']) || ! empty($payload['family_card_id'])) {
            throw ValidationException::withMessages(['form.resident_id' => 'Penduduk wajib dipilih.']);
        }

        $resident = Resident::query()
            ->where('verification_status', 'VERIFIED')
            ->where('life_status', 'ALIVE')
            ->findOrFail($payload['resident_id']);

        if ($category === 'ELDERLY' && (! $resident->birth_date || $resident->birth_date->age < config('population.elderly_minimum_age'))) {
            throw ValidationException::withMessages(['form.resident_id' => 'Penduduk belum memenuhi batas usia lansia.']);
        }
    }

    private function ensureNoDuplicate(string $category, array $payload, ?SpecialPopulationRecord $record = null): void
    {
        $query = SpecialPopulationRecord::query()
            ->where('category', $category)
            ->whereIn('status', ['PENDING', 'VERIFIED', 'APPROVED'])
            ->when($record, fn ($query) => $query->whereKeyNot($record->id));

        if ($category === 'POVERTY') {
            $query->where('family_card_id', $payload['family_card_id']);
        } else {
            $query->where('resident_id', $payload['resident_id']);
        }

        if ($category === 'DISABILITY') {
            $query->where('classification', $payload['classification'] ?? null);
        }

        $query->where(function ($query): void {
            $query->whereIn('status', ['PENDING', 'VERIFIED'])
                ->orWhere(function ($query): void {
                    $query->where('status', 'APPROVED')
                        ->where(fn ($query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', today()));
                });
        });

        if ($query->exists()) {
            throw ValidationException::withMessages(['form' => 'Subjek ini masih memiliki data khusus aktif atau menunggu proses.']);
        }
    }

    private function ensureStatus(SpecialPopulationRecord $record, string $expected): void
    {
        if ($record->status !== $expected) {
            throw ValidationException::withMessages(['review' => 'Tahapan data ini sudah berubah atau selesai diproses.']);
        }
    }

    private function ensurePayloadIsInScope(User $actor, string $category, array $payload): void
    {
        if ($category === 'POVERTY') {
            $card = FamilyCard::query()->findOrFail($payload['family_card_id']);
            abort_unless($this->scope->allowsFamilyCard($actor, $card), 403);

            return;
        }

        $resident = Resident::query()->findOrFail($payload['resident_id']);
        abort_unless($this->scope->allowsResident($actor, $resident), 403);
    }

    private function ensureRecordIsInScope(User $actor, SpecialPopulationRecord $record): void
    {
        if ($record->family_card_id) {
            abort_unless($this->scope->allowsFamilyCard($actor, $record->familyCard()->firstOrFail()), 403);

            return;
        }

        abort_unless($record->resident_id && $this->scope->allowsResident($actor, $record->resident()->firstOrFail()), 403);
    }
}
