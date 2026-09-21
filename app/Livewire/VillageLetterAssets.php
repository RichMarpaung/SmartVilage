<?php

namespace App\Livewire;

use App\Actions\ManageVillageLetterAssets;
use App\Models\OfficialLetterSignature;
use App\Models\User;
use App\Models\VillageLetterSetting;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use App\Support\VillageLetterPresentation;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class VillageLetterAssets extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $villageId;

    public bool $settingsOpen = false;

    public bool $signatureOpen = false;

    public array $settings = [];

    public array $signature = [];

    public $letterhead;

    public $qrImage;

    public string $officialSearch = '';

    public string $userSearch = '';

    public string $search = '';

    public int $page = 1;

    public ?string $notice = null;

    public function mount(int $villageId): void
    {
        $this->villageId = $villageId;
        $this->authorizeView();
    }

    public function openSettings(): void
    {
        $this->authorizeManage();
        $setting = VillageLetterSetting::where('village_id', $this->villageId)->first();
        $this->settings = ['letterhead_height_mm' => $setting?->letterhead_height_mm ?? 35, 'signature_alignment' => $setting?->signature_alignment ?? 'right', 'remove_image' => false];
        $this->letterhead = null;
        $this->settingsOpen = true;
        $this->resetValidation();
    }

    public function saveSettings(ManageVillageLetterAssets $action): void
    {
        $action->settings($this->actor(), $this->villageId, $this->settings, $this->letterhead);
        $this->settingsOpen = false;
        $this->letterhead = null;
        $this->notice = 'Kop dan tata letak surat berhasil disimpan.';
    }

    public function openSignature(?int $id = null): void
    {
        $this->authorizeManage();
        $record = $id ? OfficialLetterSignature::where('village_id', $this->villageId)->with(['official', 'user'])->findOrFail($id) : null;
        $this->signature = ['official_id' => $record?->village_official_assignment_id, 'user_id' => $record?->user_id, 'size_mm' => $record?->size_mm ?? 25];
        $this->officialSearch = $record?->official?->official_name ?? '';
        $this->userSearch = $record?->user?->name ?? '';
        $this->qrImage = null;
        $this->signatureOpen = true;
        $this->resetValidation();
    }

    public function selectOfficial(int $id): void
    {
        $this->authorizeManage();
        $official = $this->officials()->findOrFail($id);
        $this->signature['official_id'] = $official->id;
        $this->officialSearch = $official->official_name;
    }

    public function selectUser(int $id): void
    {
        $this->authorizeManage();
        $user = $this->users()->findOrFail($id);
        $this->signature['user_id'] = $user->id;
        $this->userSearch = $user->name;
    }

    public function updatedOfficialSearch(): void
    {
        $this->signature['official_id'] = null;
    }

    public function updatedUserSearch(): void
    {
        $this->signature['user_id'] = null;
    }

    public function saveSignature(ManageVillageLetterAssets $action): void
    {
        $action->signature($this->actor(), $this->villageId, $this->signature, $this->qrImage);
        $this->signatureOpen = false;
        $this->qrImage = null;
        $this->notice = 'QR tanda tangan pejabat berhasil disimpan.';
    }

    public function removeSignature(int $id, ManageVillageLetterAssets $action): void
    {
        $action->removeSignature($this->actor(), $this->villageId, $id);
        $this->notice = 'Pengaturan QR dihapus. Kop dan QR surat yang sudah diterbitkan tidak berubah.';
    }

    public function updatedSearch(): void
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

    public function render()
    {
        $this->authorizeView();
        $query = OfficialLetterSignature::where('village_id', $this->villageId)->with(['official.position', 'user'])
            ->when($this->search !== '', fn ($q) => $q->whereHas('official', fn ($q) => $q->where('official_name', 'like', '%'.mb_substr($this->search, 0, 100).'%')));
        $total = $query->count();
        $last = max(1, (int) ceil($total / 10));
        $this->page = max(1, min($this->page, $last));
        $setting = VillageLetterSetting::where('village_id', $this->villageId)->first();

        return view('livewire.village-letter-assets', [
            'setting' => $setting, 'letterheadPreview' => VillageLetterPresentation::image($setting?->letterhead_path),
            'rows' => $query->orderBy('id')->forPage($this->page, 10)->get(), 'total' => $total, 'lastPage' => $last,
            'from' => $total ? ($this->page - 1) * 10 + 1 : 0, 'to' => min($this->page * 10, $total),
            'canManage' => $this->actor()->hasPermission('profil_desa.manage') || $this->actor()->hasPermission('profil_desa.approve'),
            'officialOptions' => $this->signatureOpen && mb_strlen($this->officialSearch) >= 2 ? $this->officials()->where('official_name', 'like', '%'.mb_substr($this->officialSearch, 0, 100).'%')->limit(15)->get()->map(fn ($o) => ['value' => $o->id, 'label' => $o->official_name, 'description' => $o->position?->name ?? $o->position_name])->all() : [],
            'userOptions' => $this->signatureOpen && mb_strlen($this->userSearch) >= 2 ? $this->users()->where('name', 'like', '%'.mb_substr($this->userSearch, 0, 100).'%')->limit(15)->get()->map(fn ($u) => ['value' => $u->id, 'label' => $u->name, 'description' => $u->username])->all() : [],
        ]);
    }

    private function officials()
    {
        return VillageOfficialAssignment::where('village_id', $this->villageId)->where('status', 'ACTIVE')->whereDate('started_at', '<=', today())
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', today()));
    }

    private function users()
    {
        return User::where('scope_type', 'village')->where('scope_id', $this->villageId)->where('is_active', true)->whereHas('roles', fn ($q) => $q->where('code', '!=', 'masyarakat'));
    }

    private function actor(): User
    {
        return auth()->user() ?? abort(403);
    }

    private function authorizeView(): void
    {
        abort_unless($this->actor()->hasPermission('profil_desa.view') && app(AdministrationScope::class)->allowsVillage($this->actor(), $this->villageId), 403);
    }

    private function authorizeManage(): void
    {
        app(ManageVillageLetterAssets::class)->authorize($this->actor(), $this->villageId);
    }
}
