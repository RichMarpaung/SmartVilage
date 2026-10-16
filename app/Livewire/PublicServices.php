<?php

namespace App\Livewire;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

class PublicServices extends Component
{
    public string $section = 'public_service_dashboard';

    public string $search = '';

    public string $serviceFilter = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    public int $page = 1;

    public function mount(string $section = 'public_service_dashboard'): void
    {
        abort_unless(in_array($section, [
            'public_service_dashboard',
            'public_service_applications',
            'public_service_verification',
            'public_service_approval',
            'public_service_documents',
        ], true), 404);

        abort_unless($this->user()->hasPermission('pelayanan_publik.view') && ! $this->user()->isCitizen(), 403);
        abort_if($section === 'public_service_verification' && ! $this->user()->hasPermission('pelayanan_publik.verify'), 403);
        abort_if($section === 'public_service_approval' && ! $this->user()->hasPermission('pelayanan_publik.approve'), 403);

        $this->section = $section;

        $legacyStatus = [
            'public_service_verification' => 'PENDING',
            'public_service_approval' => 'VERIFIED',
            'public_service_documents' => 'APPROVED',
        ][$section] ?? null;

        if ($legacyStatus !== null) {
            $this->statusFilter = $legacyStatus;
        }

        abort_unless(in_array($this->statusFilter, ['', 'PENDING', 'VERIFIED', 'APPROVED', 'REJECTED', 'DRAFT', 'SIGNED'], true), 422);
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedServiceFilter(): void
    {
        abort_unless(in_array($this->serviceFilter, ['', 'BIRTH', 'DEATH', 'MOVEMENT', 'SKTM'], true), 422);
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        abort_unless(in_array($this->statusFilter, ['', 'PENDING', 'VERIFIED', 'APPROVED', 'REJECTED', 'DRAFT', 'SIGNED'], true), 422);
        $this->page = 1;
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData()['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render(): View
    {
        $applications = $this->applications();

        return view('livewire.public-services', [
            'stats' => $this->stats($applications),
            'table' => $this->tableData($applications),
            'serviceCatalog' => $this->serviceCatalog(),
            'canVerify' => $this->user()->hasPermission('pelayanan_publik.verify'),
            'canApprove' => $this->user()->hasPermission('pelayanan_publik.approve'),
        ]);
    }

    private function applications(): Collection
    {
        $births = $this->birthQuery()->with(['familyCard.village', 'submitter'])->get()->map(fn (BirthRegistration $item): array => [
            'uid' => $item->uid,
            'service' => 'BIRTH',
            'serviceLabel' => 'Surat Kelahiran',
            'number' => $item->letter_number ?: $item->registration_number,
            'subject' => $item->child_name,
            'status' => $item->status,
            'submitter' => $item->submitter?->name ?? $item->reporter_name,
            'village' => $item->familyCard?->village?->name ?? '-',
            'date' => $item->created_at,
            'page' => 'public_service_births',
            'icon' => 'spark',
        ]);

        $deaths = $this->deathQuery()->with(['resident.village', 'submitter'])->get()->map(fn (DeathRegistration $item): array => [
            'uid' => $item->uid,
            'service' => 'DEATH',
            'serviceLabel' => 'Surat Kematian',
            'number' => $item->letter_number ?: $item->registration_number,
            'subject' => $item->resident?->full_name ?? 'Penduduk',
            'status' => $item->status,
            'submitter' => $item->submitter?->name ?? $item->reporter_name,
            'village' => $item->resident?->village?->name ?? '-',
            'date' => $item->created_at,
            'page' => 'public_service_deaths',
            'icon' => 'file',
        ]);

        $movements = $this->movementQuery()->with(['originVillage', 'destinationVillage', 'submitter'])->get()->map(fn (MovementRegistration $item): array => [
            'uid' => $item->uid,
            'service' => 'MOVEMENT',
            'serviceLabel' => $item->movement_type === 'ARRIVAL' ? 'Pindah Datang' : 'Surat Pindah Keluar',
            'number' => $item->letter_number ?: $item->registration_number,
            'subject' => $item->full_name,
            'status' => $item->status,
            'submitter' => $item->submitter?->name ?? $item->reporter_name,
            'village' => ($item->movement_type === 'ARRIVAL' ? $item->destinationVillage?->name : $item->originVillage?->name) ?? '-',
            'date' => $item->created_at,
            'page' => 'public_service_movements',
            'icon' => 'arrow-right',
        ]);

        $sktm = app(AdministrationScope::class)->apply($this->user(), OutgoingLetter::query(), 'outgoing_letters.village_id')
            ->where('letter_type', 'SKTM')->with(['village', 'creator'])->get()->map(fn ($item) => [
                'uid' => $item->uid, 'service' => 'SKTM', 'serviceLabel' => 'Surat Keterangan Tidak Mampu',
                'number' => $item->letter_number ?: 'Belum bernomor', 'subject' => $item->recipient_name,
                'status' => $item->serviceStatus(), 'display_status' => $item->status, 'status_context' => 'outgoing_letter',
                'submitter' => $item->creator?->name ?? '-', 'village' => $item->village?->name ?? '-',
                'date' => $item->created_at, 'page' => 'public_service_sktm', 'icon' => 'file',
            ]);

        return $births->concat($deaths)->concat($movements)->concat($sktm)->sortByDesc('date')->values();
    }

    private function tableData(?Collection $applications = null): array
    {
        $items = ($applications ?? $this->applications())
            ->when($this->section === 'public_service_verification', fn (Collection $items) => $items->where('status', 'PENDING'))
            ->when($this->section === 'public_service_approval', fn (Collection $items) => $items->where('status', 'VERIFIED'))
            ->when($this->section === 'public_service_documents', fn (Collection $items) => $items->where('status', 'APPROVED'))
            ->when($this->serviceFilter, fn (Collection $items) => $items->where('service', $this->serviceFilter))
            ->when($this->statusFilter && $this->section !== 'public_service_dashboard', fn (Collection $items) => $items->where('status', $this->statusFilter))
            ->when(trim($this->search), function (Collection $items): Collection {
                $term = mb_strtolower(trim($this->search));

                return $items->filter(fn (array $item): bool => str_contains(mb_strtolower(implode(' ', [
                    $item['number'], $item['subject'], $item['serviceLabel'], $item['submitter'], $item['village'],
                ])), $term));
            })
            ->values();

        if ($this->section === 'public_service_dashboard') {
            return ['rows' => $items->take(8), 'total' => $items->count(), 'page' => 1, 'lastPage' => 1, 'from' => 0, 'to' => min(8, $items->count())];
        }

        $perPage = 12;
        $total = $items->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return [
            'rows' => $items->slice(($this->page - 1) * $perPage, $perPage)->values(),
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
        ];
    }

    private function stats(Collection $applications): array
    {
        return [
            'total' => $applications->count(),
            'draft' => $applications->where('status', 'DRAFT')->count(),
            'signed' => $applications->where('status', 'SIGNED')->count(),
            'pending' => $applications->where('status', 'PENDING')->count(),
            'verified' => $applications->where('status', 'VERIFIED')->count(),
            'approved' => $applications->where('status', 'APPROVED')->count(),
            'rejected' => $applications->where('status', 'REJECTED')->count(),
        ];
    }

    private function serviceCatalog(): array
    {
        return [
            ['code' => 'SKTM', 'name' => 'Surat Keterangan Tidak Mampu', 'description' => 'Pengajuan SKTM oleh petugas desa, verifikasi, tanda tangan, dan penerbitan.', 'icon' => 'file', 'page' => 'public_service_sktm'],
            ['code' => 'BIRTH', 'name' => 'Surat Kelahiran', 'description' => 'Pelaporan kelahiran dan penerbitan surat keterangan.', 'icon' => 'spark', 'page' => 'public_service_births'],
            ['code' => 'DEATH', 'name' => 'Surat Kematian', 'description' => 'Pelaporan kematian dan penerbitan surat keterangan.', 'icon' => 'file', 'page' => 'public_service_deaths'],
            ['code' => 'MOVEMENT', 'name' => 'Pindah Datang/Keluar', 'description' => 'Pengajuan perpindahan penduduk dan surat pindah.', 'icon' => 'arrow-right', 'page' => 'public_service_movements'],
        ];
    }

    private function birthQuery(): Builder
    {
        return $this->applyVillageRelationScope(BirthRegistration::query(), 'familyCard.village');
    }

    private function deathQuery(): Builder
    {
        return $this->applyVillageRelationScope(DeathRegistration::query(), 'resident.village');
    }

    private function movementQuery(): Builder
    {
        $villageIds = $this->scopedVillages()->select('villages.id');

        return MovementRegistration::query()->where(fn (Builder $query) => $query
            ->whereIn('origin_village_id', clone $villageIds)
            ->orWhereIn('destination_village_id', clone $villageIds));
    }

    private function applyVillageRelationScope(Builder $query, string $relation): Builder
    {
        $villageIds = $this->scopedVillages()->select('villages.id');

        return $query->whereHas($relation, fn (Builder $query) => $query->whereIn('villages.id', $villageIds));
    }

    private function scopedVillages(): Builder
    {
        $user = $this->user();
        $query = Village::query();

        if ($user->hasActiveRole('super_admin')) {
            return $query;
        }

        return match ($user->scope_type) {
            'village' => $query->whereKey($user->scope_id),
            'district' => $query->where('district_id', $user->scope_id),
            'regency' => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
