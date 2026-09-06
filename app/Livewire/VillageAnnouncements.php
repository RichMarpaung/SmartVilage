<?php

namespace App\Livewire;

use App\Actions\ManageVillageAnnouncement;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\User;
use App\Models\VillageAnnouncement;
use App\Support\AdministrationScope;
use App\Support\LocalTime;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class VillageAnnouncements extends Component
{
    use InteractsWithAdministrationVillage, WithPagination;

    public string $search = '';

    public string $status = '';

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public string $reviewNote = '';

    public string $retractionReason = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('pengumuman.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('pengumuman.create'), 403);
        $this->form = ['title' => '', 'content' => '', 'audience' => 'INTERNAL', 'starts_at' => LocalTime::now()->format('Y-m-d\TH:i'), 'ends_at' => LocalTime::now()->addWeek()->format('Y-m-d\TH:i')];
        $this->initializeAdministrationVillage();
        $this->editingUid = null;
        $this->formOpen = true;
    }

    public function save(ManageVillageAnnouncement $workflow): void
    {
        $this->enforceAdministrationVillageScope();
        $payload = $this->validate(['form.village_id' => ['required', 'integer', 'exists:villages,id'], 'form.title' => ['required', 'string', 'max:255'], 'form.content' => ['required', 'string', 'max:30000'], 'form.audience' => ['required', 'in:INTERNAL,PUBLIC'], 'form.starts_at' => ['nullable', 'date'], 'form.ends_at' => ['nullable', 'date', 'after:form.starts_at']])['form'];
        $payload['starts_at'] = LocalTime::fromInput($payload['starts_at'] ?? null);
        $payload['ends_at'] = LocalTime::fromInput($payload['ends_at'] ?? null);
        $announcement = $this->editingUid
            ? $workflow->update($this->user(), $this->scopedAnnouncements()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $workflow->create($this->user(), $payload);
        $this->formOpen = false;
        $this->detailUid = $announcement->uid;
        $this->notice = $this->editingUid ? 'Draft pengumuman berhasil diperbarui.' : 'Draft pengumuman berhasil dibuat.';
        $this->editingUid = null;
    }

    public function openEdit(): void
    {
        abort_unless($this->user()->hasPermission('pengumuman.create'), 403);
        $announcement = $this->detailAnnouncement();
        abort_unless(in_array($announcement->status, ['DRAFT', 'REVISION_REQUIRED'], true), 403);
        $this->editingUid = $announcement->uid;
        $this->form = [
            'title' => $announcement->title, 'content' => $announcement->content, 'audience' => $announcement->audience,
            'starts_at' => LocalTime::input($announcement->starts_at), 'ends_at' => LocalTime::input($announcement->ends_at),
        ];
        $this->initializeAdministrationVillage((int) $announcement->village_id);
        $this->formOpen = true;
    }

    public function showDetail(string $uid): void
    {
        $this->scopedAnnouncements()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function submit(ManageVillageAnnouncement $workflow): void
    {
        $workflow->submit($this->user(), $this->detailAnnouncement());
        $this->notice = 'Pengumuman diajukan untuk review.';
    }

    public function review(bool $accepted, ManageVillageAnnouncement $workflow): void
    {
        $workflow->review($this->user(), $this->detailAnnouncement(), $accepted, $this->reviewNote);
        $this->reviewNote = '';
        $this->notice = $accepted ? 'Pengumuman lolos review.' : 'Pengumuman dikembalikan untuk revisi.';
    }

    public function publish(ManageVillageAnnouncement $workflow): void
    {
        $workflow->publish($this->user(), $this->detailAnnouncement());
        $this->notice = 'Jadwal publikasi pengumuman ditetapkan.';
    }

    public function retract(ManageVillageAnnouncement $workflow): void
    {
        $this->validate(['retractionReason' => ['required', 'string', 'max:3000']]);
        $workflow->retract($this->user(), $this->detailAnnouncement(), $this->retractionReason);
        $this->notice = 'Pengumuman dicabut.';
    }

    public function render(AdministrationScope $scope): View
    {
        $user = $this->user();
        $query = $scope->apply($user, VillageAnnouncement::query(), 'village_announcements.village_id')->with(['creator', 'reviewer', 'publisher'])
            ->when($this->search, fn ($builder) => $builder->where(fn ($nested) => $nested->where('title', 'like', '%'.$this->search.'%')->orWhere('content', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))->latest();
        $detail = $this->detailUid ? (clone $query)->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.village-announcements', ['announcements' => $query->paginate(12), 'detail' => $detail, 'canCreate' => $user->hasPermission('pengumuman.create'), 'canReview' => $user->hasPermission('pengumuman.review'), 'canPublish' => $user->hasPermission('pengumuman.publish'), 'villageOptions' => $this->administrationVillageOptions($scope), 'requiresVillageSelection' => $this->requiresAdministrationVillageSelection()]);
    }

    private function scopedAnnouncements()
    {
        return app(AdministrationScope::class)->apply($this->user(), VillageAnnouncement::query(), 'village_announcements.village_id');
    }

    private function detailAnnouncement(): VillageAnnouncement
    {
        abort_unless($this->detailUid, 404);

        return $this->scopedAnnouncements()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
