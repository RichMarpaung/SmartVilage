<?php

namespace App\Actions;

use App\Models\AgendaReminder;
use App\Models\District;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAgenda;
use App\Support\AgendaScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageVillageAgenda
{
    public function __construct(private readonly AgendaScope $scope, private readonly RecordUserActivity $activity) {}

    public function create(User $actor, array $payload): VillageAgenda
    {
        $payload = $this->normalizePayload($actor, $payload);
        $this->scope->assertCanCreate($actor, $payload);
        $this->ensureOwnerCombination($payload);
        $this->ensureResponsibleUser($payload, (int) $payload['responsible_user_id']);

        return DB::transaction(function () use ($actor, $payload): VillageAgenda {
            $agenda = VillageAgenda::query()->create([...$payload, 'status' => 'DRAFT', 'created_by' => $actor->id]);
            $this->activity->handle($actor, 'VILLAGE_AGENDA_CREATED', 'Agenda desa dibuat.', $agenda);

            return $agenda;
        });
    }

    public function update(User $actor, VillageAgenda $agenda, array $payload): VillageAgenda
    {
        $this->ensureManage($actor, $agenda);
        $this->ensureStatus($agenda, ['DRAFT']);
        $payload['agenda_type'] = $agenda->agenda_type;
        $payload['village_id'] = $agenda->village_id;
        $payload['district_id'] = $agenda->district_id;
        $payload['regency_id'] = $agenda->regency_id;
        $this->ensureResponsibleUser($payload, (int) $payload['responsible_user_id']);
        $before = $agenda->only(['title', 'description', 'location', 'starts_at', 'ends_at', 'responsible_user_id']);
        $agenda->update(collect($payload)->only(array_keys($before))->all());
        $this->activity->handle($actor, 'VILLAGE_AGENDA_UPDATED', 'Agenda desa diperbarui.', $agenda, $before, $agenda->fresh()->only(array_keys($before)));

        return $agenda->fresh();
    }

    public function schedule(User $actor, VillageAgenda $agenda, array $reminderMinutes = [1440, 60]): void
    {
        $this->ensureManage($actor, $agenda);
        $this->ensureStatus($agenda, ['DRAFT']);
        if ($agenda->starts_at->isPast()) {
            throw ValidationException::withMessages(['starts_at' => 'Waktu agenda harus berada di masa mendatang.']);
        }

        DB::transaction(function () use ($actor, $agenda, $reminderMinutes): void {
            $agenda->update(['status' => 'SCHEDULED']);
            $recipientIds = $this->reminderRecipients($agenda);
            foreach ($recipientIds as $recipientId) {
                foreach (array_unique($reminderMinutes) as $minutes) {
                    $remindAt = $agenda->starts_at->copy()->subMinutes((int) $minutes);
                    if (! $remindAt->isFuture()) {
                        continue;
                    }
                    AgendaReminder::query()->firstOrCreate([
                        'village_agenda_id' => $agenda->id, 'recipient_user_id' => $recipientId,
                        'remind_at' => $remindAt, 'channel' => 'DATABASE',
                    ], ['status' => 'PENDING']);
                }
            }
            $this->activity->handle($actor, 'VILLAGE_AGENDA_SCHEDULED', 'Agenda desa dijadwalkan.', $agenda, null, [
                'recipient_count' => count($recipientIds),
                'villages_without_active_head_or_secretary' => $this->villagesWithoutReminderRecipient($agenda),
            ]);
        });
    }

    public function start(User $actor, VillageAgenda $agenda): void
    {
        $this->transition($actor, $agenda, ['SCHEDULED'], 'IN_PROGRESS', 'VILLAGE_AGENDA_STARTED', 'Agenda desa dimulai.');
    }

    public function complete(User $actor, VillageAgenda $agenda, string $outcome): void
    {
        $this->ensureManage($actor, $agenda);
        $this->ensureStatus($agenda, ['IN_PROGRESS']);
        if (trim($outcome) === '') {
            throw ValidationException::withMessages(['outcome' => 'Hasil kegiatan wajib diisi.']);
        }
        $agenda->update(['status' => 'COMPLETED', 'outcome' => $outcome, 'completed_by' => $actor->id, 'completed_at' => now()]);
        $this->activity->handle($actor, 'VILLAGE_AGENDA_COMPLETED', 'Agenda desa diselesaikan.', $agenda);
    }

    public function cancel(User $actor, VillageAgenda $agenda, string $reason): void
    {
        $this->ensureManage($actor, $agenda);
        $this->ensureStatus($agenda, ['DRAFT', 'SCHEDULED', 'IN_PROGRESS']);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }
        DB::transaction(function () use ($actor, $agenda, $reason): void {
            $agenda->update(['status' => 'CANCELLED', 'cancellation_reason' => $reason]);
            $agenda->reminders()->where('status', 'PENDING')->update(['status' => 'CANCELLED']);
            $this->activity->handle($actor, 'VILLAGE_AGENDA_CANCELLED', 'Agenda desa dibatalkan.', $agenda);
        });
    }

    private function transition(User $actor, VillageAgenda $agenda, array $from, string $to, string $event, string $description): void
    {
        $this->ensureManage($actor, $agenda);
        $this->ensureStatus($agenda, $from);
        $agenda->update(['status' => $to]);
        $this->activity->handle($actor, $event, $description, $agenda);
    }

    private function ensureManage(User $actor, VillageAgenda $agenda): void
    {
        abort_unless($this->scope->canManage($actor, $agenda), 403);
    }

    private function ensureStatus(VillageAgenda $agenda, array $allowed): void
    {
        if (! in_array($agenda->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status agenda tidak mengizinkan tindakan ini.']);
        }
    }

    private function ensureResponsibleUser(array $payload, int $userId): void
    {
        $query = User::query()->whereKey($userId)->where('is_active', true);
        $type = $payload['agenda_type'];
        if ($type === 'DISTRICT_AGENDA') {
            $query->where('scope_type', 'district')->where('scope_id', $payload['district_id']);
        } elseif ($type === 'REGENCY_AGENDA') {
            $query->where('scope_type', 'regency')->where('scope_id', $payload['regency_id']);
        } else {
            $query->where('scope_type', 'village')->where('scope_id', $payload['village_id']);
            if ($type === 'VILLAGE_HEAD') {
                $query->whereHas('roles', fn ($roles) => $roles->where('code', 'kepala_desa'));
            }
        }
        abort_unless($query->exists(), 422);
    }

    private function normalizePayload(User $actor, array $payload): array
    {
        $payload['agenda_type'] = $payload['agenda_type'] ?? 'OTHER';
        if (in_array($payload['agenda_type'], VillageAgenda::VILLAGE_TYPES, true)) {
            $payload['village_id'] = $payload['village_id'] ?? ($actor->scope_type === 'village' ? $actor->scope_id : null);
            $payload['district_id'] = null;
            $payload['regency_id'] = null;
        } elseif ($payload['agenda_type'] === 'DISTRICT_AGENDA') {
            $payload['district_id'] = $payload['district_id'] ?? ($actor->scope_type === 'district' ? $actor->scope_id : null);
            $payload['village_id'] = null;
            $payload['regency_id'] = null;
        } elseif ($payload['agenda_type'] === 'REGENCY_AGENDA') {
            $payload['regency_id'] = $payload['regency_id'] ?? ($actor->scope_type === 'regency' ? $actor->scope_id : null);
            $payload['village_id'] = null;
            $payload['district_id'] = null;
        }

        return $payload;
    }

    private function ensureOwnerCombination(array $payload): void
    {
        $ids = collect(['village_id', 'district_id', 'regency_id'])->filter(fn (string $key) => ! empty($payload[$key]));
        if (! isset(VillageAgenda::TYPES[$payload['agenda_type']]) || $ids->count() !== 1) {
            throw ValidationException::withMessages(['agenda_type' => 'Jenis dan wilayah pemilik agenda tidak valid.']);
        }
        $exists = match ($payload['agenda_type']) {
            'DISTRICT_AGENDA' => District::query()->whereKey($payload['district_id'])->exists(),
            'REGENCY_AGENDA' => Regency::query()->whereKey($payload['regency_id'])->exists(),
            default => Village::query()->whereKey($payload['village_id'])->exists(),
        };
        if (! $exists) {
            throw ValidationException::withMessages(['agenda_type' => 'Wilayah pemilik agenda tidak ditemukan.']);
        }
    }

    /** @return array<int, int> */
    private function reminderRecipients(VillageAgenda $agenda): array
    {
        $recipients = collect([$agenda->responsible_user_id]);
        if ($agenda->ownerLevel() !== 'VILLAGE') {
            $villageIds = $agenda->ownerLevel() === 'DISTRICT'
                ? Village::query()->where('district_id', $agenda->district_id)->pluck('id')
                : Village::query()->whereHas('district', fn ($district) => $district->where('regency_id', $agenda->regency_id))->pluck('id');
            $leaders = User::query()->where('is_active', true)->where('scope_type', 'village')->whereIn('scope_id', $villageIds)
                ->whereHas('roles', fn ($roles) => $roles->whereIn('code', ['kepala_desa', 'sekretaris_desa']))->pluck('id');
            $recipients = $recipients->merge($leaders);
        }

        return $recipients->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    private function villagesWithoutReminderRecipient(VillageAgenda $agenda): int
    {
        if ($agenda->ownerLevel() === 'VILLAGE') {
            return 0;
        }
        $villageIds = $agenda->ownerLevel() === 'DISTRICT'
            ? Village::query()->where('district_id', $agenda->district_id)->pluck('id')
            : Village::query()->whereHas('district', fn ($district) => $district->where('regency_id', $agenda->regency_id))->pluck('id');
        $coveredVillageIds = User::query()->where('is_active', true)->where('scope_type', 'village')->whereIn('scope_id', $villageIds)
            ->whereHas('roles', fn ($roles) => $roles->whereIn('code', ['kepala_desa', 'sekretaris_desa']))->distinct()->pluck('scope_id');

        return $villageIds->diff($coveredVillageIds)->count();
    }
}
