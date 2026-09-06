<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageAnnouncement;
use App\Notifications\AnnouncementWorkflowNotification;
use App\Support\AdministrationScope;
use Illuminate\Validation\ValidationException;

class ManageVillageAnnouncement
{
    public function __construct(private readonly AdministrationScope $scope, private readonly RecordUserActivity $activity) {}

    public function create(User $actor, array $payload): VillageAnnouncement
    {
        abort_unless($actor->hasPermission('pengumuman.create'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $announcement = VillageAnnouncement::query()->create([...$payload, 'village_id' => $villageId, 'status' => 'DRAFT', 'created_by' => $actor->id]);
        $this->activity->handle($actor, 'ANNOUNCEMENT_CREATED', 'Draft pengumuman dibuat.', $announcement);

        return $announcement;
    }

    public function update(User $actor, VillageAnnouncement $announcement, array $payload): VillageAnnouncement
    {
        abort_unless($actor->hasPermission('pengumuman.create'), 403);
        $this->ensureScope($actor, $announcement);
        $this->ensureStatus($announcement, ['DRAFT', 'REVISION_REQUIRED']);
        abort_unless((int) ($payload['village_id'] ?? $announcement->village_id) === (int) $announcement->village_id, 403);
        unset($payload['village_id']);
        $announcement->update([...$payload, 'status' => 'DRAFT']);
        $this->activity->handle($actor, 'ANNOUNCEMENT_UPDATED', 'Draft pengumuman diperbarui.', $announcement);

        return $announcement->fresh();
    }

    public function submit(User $actor, VillageAnnouncement $announcement): void
    {
        abort_unless($actor->hasPermission('pengumuman.create'), 403);
        $this->ensureScope($actor, $announcement);
        $this->ensureStatus($announcement, ['DRAFT', 'REVISION_REQUIRED']);
        $announcement->update(['status' => 'IN_REVIEW']);
        $this->notifyRole($announcement, 'sekretaris_desa', 'Pengumuman menunggu review Sekretaris Desa.');
        $this->activity->handle($actor, 'ANNOUNCEMENT_SUBMITTED', 'Pengumuman diajukan untuk review.', $announcement);
    }

    public function review(User $actor, VillageAnnouncement $announcement, bool $accepted, ?string $note = null): void
    {
        abort_unless($actor->hasPermission('pengumuman.review'), 403);
        $this->ensureScope($actor, $announcement);
        $this->ensureStatus($announcement, ['IN_REVIEW']);
        if (! $accepted && trim((string) $note) === '') {
            throw ValidationException::withMessages(['review_note' => 'Catatan revisi wajib diisi.']);
        }
        $announcement->update([
            'status' => $accepted ? 'READY_TO_PUBLISH' : 'REVISION_REQUIRED',
            'review_note' => $note, 'reviewed_by' => $actor->id, 'reviewed_at' => now(),
        ]);
        $this->notifyRole($announcement, $accepted ? 'kepala_desa' : 'operator_desa', $accepted ? 'Pengumuman siap dipublikasikan.' : 'Pengumuman perlu diperbaiki.');
        $this->activity->handle($actor, $accepted ? 'ANNOUNCEMENT_REVIEWED' : 'ANNOUNCEMENT_REVISION_REQUESTED', $accepted ? 'Pengumuman lolos review.' : 'Pengumuman dikembalikan untuk revisi.', $announcement);
    }

    public function publish(User $actor, VillageAnnouncement $announcement): void
    {
        abort_unless($actor->hasPermission('pengumuman.publish'), 403);
        $this->ensureScope($actor, $announcement);
        $this->ensureStatus($announcement, ['READY_TO_PUBLISH']);
        $status = $announcement->starts_at?->isFuture() ? 'SCHEDULED' : 'PUBLISHED';
        $announcement->update(['status' => $status, 'published_by' => $actor->id, 'published_at' => $status === 'PUBLISHED' ? now() : null]);
        $this->activity->handle($actor, 'ANNOUNCEMENT_PUBLICATION_SET', $status === 'SCHEDULED' ? 'Publikasi pengumuman dijadwalkan.' : 'Pengumuman dipublikasikan.', $announcement);
    }

    public function retract(User $actor, VillageAnnouncement $announcement, string $reason): void
    {
        abort_unless($actor->hasPermission('pengumuman.publish'), 403);
        $this->ensureScope($actor, $announcement);
        $this->ensureStatus($announcement, ['SCHEDULED', 'PUBLISHED']);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pencabutan wajib diisi.']);
        }
        $announcement->update(['status' => 'RETRACTED', 'retracted_by' => $actor->id, 'retracted_at' => now(), 'retraction_reason' => $reason]);
        $this->activity->handle($actor, 'ANNOUNCEMENT_RETRACTED', 'Pengumuman dicabut.', $announcement);
    }

    private function ensureScope(User $actor, VillageAnnouncement $announcement): void
    {
        abort_unless($this->scope->allowsVillage($actor, $announcement->village_id), 403);
    }

    private function ensureStatus(VillageAnnouncement $announcement, array $allowed): void
    {
        if (! in_array($announcement->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status pengumuman tidak mengizinkan tindakan ini.']);
        }
    }

    private function notifyRole(VillageAnnouncement $announcement, string $roleCode, string $message): void
    {
        User::query()->where('scope_type', 'village')->where('scope_id', $announcement->village_id)->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('code', $roleCode))->get()
            ->each(fn (User $user) => $user->notify(new AnnouncementWorkflowNotification($announcement, $message)));
    }
}
