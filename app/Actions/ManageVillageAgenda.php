<?php

namespace App\Actions;

use App\Models\AgendaReminder;
use App\Models\User;
use App\Models\VillageAgenda;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageVillageAgenda
{
    public function __construct(private readonly AdministrationScope $scope, private readonly RecordUserActivity $activity) {}

    public function create(User $actor, array $payload): VillageAgenda
    {
        abort_unless($actor->hasPermission('agenda_desa.manage'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $this->ensureResponsibleUser($villageId, (int) $payload['responsible_user_id']);

        return DB::transaction(function () use ($actor, $payload, $villageId): VillageAgenda {
            $agenda = VillageAgenda::query()->create([...$payload, 'village_id' => $villageId, 'status' => 'DRAFT', 'created_by' => $actor->id]);
            $this->activity->handle($actor, 'VILLAGE_AGENDA_CREATED', 'Agenda desa dibuat.', $agenda);

            return $agenda;
        });
    }

    public function update(User $actor, VillageAgenda $agenda, array $payload): VillageAgenda
    {
        $this->ensureManage($actor, $agenda);
        $this->ensureStatus($agenda, ['DRAFT']);
        abort_unless((int) ($payload['village_id'] ?? $agenda->village_id) === (int) $agenda->village_id, 403);
        unset($payload['village_id']);
        $this->ensureResponsibleUser($agenda->village_id, (int) $payload['responsible_user_id']);
        $before = $agenda->only(['title', 'description', 'location', 'starts_at', 'ends_at', 'responsible_user_id']);
        $agenda->update($payload);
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
            foreach (array_unique($reminderMinutes) as $minutes) {
                $remindAt = $agenda->starts_at->copy()->subMinutes((int) $minutes);
                if ($remindAt->isFuture()) {
                    AgendaReminder::query()->firstOrCreate([
                        'village_agenda_id' => $agenda->id, 'recipient_user_id' => $agenda->responsible_user_id,
                        'remind_at' => $remindAt, 'channel' => 'DATABASE',
                    ], ['status' => 'PENDING']);
                }
            }
            $this->activity->handle($actor, 'VILLAGE_AGENDA_SCHEDULED', 'Agenda desa dijadwalkan.', $agenda);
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
        abort_unless($actor->hasPermission('agenda_desa.manage') && $this->scope->allowsVillage($actor, $agenda->village_id), 403);
    }

    private function ensureStatus(VillageAgenda $agenda, array $allowed): void
    {
        if (! in_array($agenda->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status agenda tidak mengizinkan tindakan ini.']);
        }
    }

    private function ensureResponsibleUser(int $villageId, int $userId): void
    {
        abort_unless(User::query()->whereKey($userId)->where('scope_type', 'village')->where('scope_id', $villageId)->where('is_active', true)->exists(), 422);
    }
}
