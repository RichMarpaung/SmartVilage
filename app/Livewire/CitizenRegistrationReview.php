<?php

namespace App\Livewire;

use App\Actions\ReviewCitizenRegistration;
use App\Models\CitizenRegistration;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CitizenRegistrationReview extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public int $page = 1;

    public ?string $selectedUid = null;

    public string $reviewNote = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorizeReviewer();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function openDetail(string $uid): void
    {
        $this->registration($uid);
        $this->selectedUid = $uid;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function closeDetail(): void
    {
        $this->selectedUid = null;
        $this->reviewNote = '';
        $this->resetValidation();
    }

    public function decide(string $decision): void
    {
        $registration = $this->registration($this->selectedUid ?? '');
        app(ReviewCitizenRegistration::class)->handle($this->authorizeReviewer(), $registration, $decision, trim($this->reviewNote) ?: null);
        $this->notice = match ($decision) {
            'APPROVED' => 'Pendaftaran disetujui. Akun masyarakat sudah aktif dan dapat digunakan untuk masuk.',
            'CORRECTION' => 'Permintaan perbaikan dikirim. Pendaftaran dapat diperiksa ulang setelah data diperbaiki.',
            'REVIEWING' => 'Pendaftaran sedang diperiksa. Tinjau kembali foto KTP dan data penduduk sebelum menyetujui.',
            'REJECTED' => 'Pendaftaran ditolak. Alasan penolakan dapat dilihat oleh pemohon.',
        };
        $this->closeDetail();
    }

    public function render(): View
    {
        $actor = $this->authorizeReviewer();
        $query = CitizenRegistration::query()->with(['resident', 'user', 'village'])
            ->when($actor->activeRoleCode() !== 'super_admin', fn ($q) => $q->where('village_id', $actor->scope_id))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', fn ($q) => $q->whereHas('resident', fn ($r) => $r->where('full_name', 'like', '%'.trim($this->search).'%')->orWhere('nik', 'like', '%'.trim($this->search).'%')));
        $count = (clone $query)->count();
        $lastPage = max(1, (int) ceil($count / 10));
        $this->page = min($this->page, $lastPage);
        $rows = $query->latest()->skip(($this->page - 1) * 10)->take(10)->get();

        return view('livewire.citizen-registration-review', [
            'rows' => $rows,
            'total' => $count,
            'lastPage' => $lastPage,
            'selected' => $this->selectedUid ? $this->registration($this->selectedUid) : null,
        ]);
    }

    private function registration(string $uid): CitizenRegistration
    {
        $actor = $this->authorizeReviewer();

        return CitizenRegistration::query()->with(['resident', 'user', 'village'])->where('uid', $uid)
            ->when($actor->activeRoleCode() !== 'super_admin', fn ($q) => $q->where('village_id', $actor->scope_id))
            ->firstOrFail();
    }

    private function authorizeReviewer(): User
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->is_active && ($actor->activeRoleCode() === 'super_admin' || ($actor->activeRoleCode() === 'operator_desa' && $actor->scope_type === 'village' && $actor->scope_id)), 403);

        return $actor;
    }
}
