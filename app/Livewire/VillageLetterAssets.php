<?php

namespace App\Livewire;

use App\Actions\ManageVillageLetterAssets;
use App\Models\OfficialLetterSignature;
use App\Models\User;
use App\Models\VillageLetterSetting;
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

    public string $signatureRole = '';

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
        abort_unless(isset(LetterTemplate::types()[$type]), 404);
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
        abort_unless(isset(LetterTemplate::types()[$this->previewType]), 422);
    }

    public function openSignature(?int $id = null): void
    {
        $this->authorizeManage();
        $record = $id ? OfficialLetterSignature::where('village_id', $this->villageId)->with(['official', 'user'])->findOrFail($id) : null;
        if ($record && ! $this->actor()->hasPermission('profil_desa.manage')) {
            abort_unless($record->user_id === $this->actor()->id, 403);
        }
        $this->signature = ['signature_id' => $record?->id, 'official_id' => $record?->village_official_assignment_id, 'user_id' => $record?->user_id, 'size_mm' => $record?->size_mm ?? 25];
        $actorRole = $this->actor()->activeRoleCode();
        $this->signatureRole = $record?->user?->roles()->whereIn('code', array_keys(self::SIGNATORY_ROLES))->value('code')
            ?? ($this->actor()->scope_type === 'village' && $this->actor()->scope_id === $this->villageId && isset(self::SIGNATORY_ROLES[$actorRole]) ? $actorRole : '');
        $this->qrImage = null;
        $this->signatureOpen = true;
        $this->resetValidation();
    }

    public function saveSignature(ManageVillageLetterAssets $action): void
    {
        $this->authorizeManage();
        if (! isset(self::SIGNATORY_ROLES[$this->signatureRole])) {
            throw ValidationException::withMessages(['signatureRole' => 'Pilih jabatan penandatangan.']);
        }
        if (! $this->actor()->hasPermission('profil_desa.manage')) {
            abort_unless($this->signatureRole === $this->actor()->activeRoleCode(), 403);
        }
        $accounts = $this->users()->whereHas('roles', fn ($query) => $query->where('code', $this->signatureRole))->limit(2)->get();
        if ($accounts->count() !== 1) {
            throw ValidationException::withMessages(['signatureRole' => $accounts->isEmpty()
                ? 'Belum ada akun aktif dengan jabatan ini di desa tersebut.'
                : 'Ada lebih dari satu akun aktif dengan jabatan ini. Periksa Manajemen Pengguna.']);
        }
        if (! empty($this->signature['signature_id']) && (int) $this->signature['user_id'] !== $accounts->first()->id) {
            throw ValidationException::withMessages(['signatureRole' => 'Jabatan akun QR ini telah berubah. Periksa Manajemen Pengguna.']);
        }
        $this->signature['user_id'] = $accounts->first()->id;
        $this->signature['official_id'] = null;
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
        $type = isset(LetterTemplate::types()[$this->previewType]) ? $this->previewType : 'sktm';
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
            'autoIdentity' => LetterTemplate::villagePresentation($this->villageId), 'setting' => $setting, 'templatePreview' => $templatePreview, 'templateTypes' => LetterTemplate::types(),
            'rows' => $query->orderBy('id')->forPage($this->page, 10)->get(), 'total' => $total, 'lastPage' => $last,
            'from' => $total ? ($this->page - 1) * 10 + 1 : 0, 'to' => min($this->page * 10, $total),
            'canManage' => $this->actor()->hasPermission('profil_desa.manage') || $this->actor()->hasPermission('profil_desa.approve'),
            'signatoryRoles' => self::SIGNATORY_ROLES,
            'signatureAccount' => $this->signatureOpen && $this->signatureRole !== '' ? $this->users()->whereHas('roles', fn ($q) => $q->where('code', $this->signatureRole))->limit(2)->get() : collect(),
            'ownSignatureRole' => $this->signatureOpen && ! $this->actor()->hasPermission('profil_desa.manage') && $this->actor()->scope_type === 'village' && $this->actor()->scope_id === $this->villageId && $this->signatureRole === $this->actor()->activeRoleCode(),
        ]);
    }

    private const SIGNATORY_ROLES = [
        'kepala_desa' => 'Kepala Desa',
        'sekretaris_desa' => 'Sekretaris Desa',
        'kaur_tata_usaha' => 'Kaur Tata Usaha dan Umum',
        'kaur_keuangan' => 'Kaur Keuangan',
        'kasi_pemerintahan' => 'Kasi Pemerintahan',
    ];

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
