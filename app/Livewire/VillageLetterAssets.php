<?php

namespace App\Livewire;

use App\Actions\ManageVillageLetterAssets;
use App\Models\OfficialLetterSignature;
use App\Models\User;
use App\Models\VillageLetterSetting;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use App\Support\LetterTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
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

    public $templateLogo;

    public $templateRightLogo;

    public string $previewType = 'sktm';

    #[Locked]
    public string $contentType = 'sktm';

    public bool $contentOpen = false;

    public array $contentForm = [];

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
        $this->settings = [...LetterTemplate::defaults(), ...($setting?->header_template ?? []), 'signature_alignment' => $setting?->signature_alignment ?? 'right'];
        $this->templateLogo = null;
        $this->templateRightLogo = null;
        $this->contentOpen = false;
        $this->settingsOpen = true;
        $this->resetValidation();
    }

    public function saveSettings(ManageVillageLetterAssets $action): void
    {
        $action->template($this->actor(), $this->villageId, $this->settings, $this->templateLogo, $this->templateRightLogo);
        $this->settingsOpen = false;
        $this->templateLogo = null;
        $this->templateRightLogo = null;
        $this->notice = 'Template kop dan tata letak surat berhasil disimpan.';
    }

    public function openContentTemplate(string $type): void
    {
        $this->authorizeManage();
        abort_unless(isset(LetterTemplate::TYPES[$type]), 404);
        $setting = VillageLetterSetting::where('village_id', $this->villageId)->first();
        $this->contentType = $type;
        $this->contentForm = $setting?->letter_templates[$type] ?? LetterTemplate::contentDefaults($type);
        $this->settingsOpen = false;
        $this->contentOpen = true;
        $this->resetValidation();
    }

    public function saveContentTemplate(ManageVillageLetterAssets $action): void
    {
        $action->contentTemplate($this->actor(), $this->villageId, $this->contentType, $this->contentForm);
        $this->contentOpen = false;
        $this->notice = 'Teks template surat berhasil disimpan untuk penerbitan berikutnya.';
    }

    public function updatedPreviewType(): void
    {
        abort_unless(isset(LetterTemplate::TYPES[$this->previewType]), 422);
    }

    public function openSignature(?int $id = null): void
    {
        $this->authorizeManage();
        $record = $id ? OfficialLetterSignature::where('village_id', $this->villageId)->with(['official', 'user'])->findOrFail($id) : null;
        $this->signature = ['signature_id' => $record?->id, 'official_id' => $record?->village_official_assignment_id, 'user_id' => $record?->user_id, 'size_mm' => $record?->size_mm ?? 25];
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
        $query = OfficialLetterSignature::where('village_id', $this->villageId)->with(['official.position', 'user.roles'])
            ->when($this->search !== '', fn ($q) => $q->whereHas('user', fn ($account) => $account->where('name', 'like', '%'.mb_substr($this->search, 0, 100).'%')));
        $total = $query->count();
        $last = max(1, (int) ceil($total / 10));
        $this->page = max(1, min($this->page, $last));
        $setting = VillageLetterSetting::where('village_id', $this->villageId)->first();
        $header = [...LetterTemplate::defaults(), ...($setting?->header_template ?? [])];
        $content = null;
        $type = isset(LetterTemplate::TYPES[$this->previewType]) ? $this->previewType : 'sktm';
        if ($this->settingsOpen) {
            try {
                $header = LetterTemplate::validateHeader($this->settings);
            } catch (ValidationException) {
                // Keep the saved preview while an input is incomplete.
            }
        }
        if ($this->contentOpen) {
            $type = $this->contentType;
            $content = array_merge(LetterTemplate::contentDefaults($type), array_intersect_key($this->contentForm, LetterTemplate::contentDefaults($type)));
            $content = array_map(fn ($value) => is_string($value) ? $value : '', $content);
        }
        $logoImage = $this->templateLogo instanceof UploadedFile && in_array($this->templateLogo->getMimeType(), ['image/png', 'image/jpeg']) ? $this->templateLogo->temporaryUrl() : null;
        $signatureAlignment = $this->settingsOpen && in_array($this->settings['signature_alignment'] ?? '', ['left', 'center', 'right'], true) ? $this->settings['signature_alignment'] : null;
        $rightLogoImage = $this->templateRightLogo instanceof UploadedFile && in_array($this->templateRightLogo->getMimeType(), ['image/png', 'image/jpeg']) ? $this->templateRightLogo->temporaryUrl() : null;
        $templatePreview = LetterTemplate::preview($this->villageId, $header, $type, $content, $logoImage, $signatureAlignment, $rightLogoImage);

        return view('livewire.village-letter-assets', [
            'autoIdentity' => LetterTemplate::villagePresentation($this->villageId), 'setting' => $setting, 'templatePreview' => $templatePreview, 'templateTypes' => LetterTemplate::TYPES,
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
        return User::where('scope_type', 'village')->where('scope_id', $this->villageId)->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('code', ['kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'kasi_pemerintahan']));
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
