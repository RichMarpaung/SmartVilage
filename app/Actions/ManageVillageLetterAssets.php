<?php

namespace App\Actions;

use App\Models\OfficialLetterSignature;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLetterSetting;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use App\Support\LetterTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageVillageLetterAssets
{
    public function template(User $actor, int $villageId, array $input, ?UploadedFile $logo = null, ?UploadedFile $rightLogo = null): void
    {
        $this->authorize($actor, $villageId);
        $header = LetterTemplate::validateHeader($input);
        $data = validator([...$input, 'logo' => $logo, 'right_logo' => $rightLogo], ['signature_alignment' => ['required', Rule::in(['left', 'center', 'right'])], 'logo' => $this->imageRules(), 'right_logo' => $this->imageRules()])->validate();
        $path = $rightPath = null;
        try {
            $path = $header['logo_source'] === 'custom' ? $logo?->store('letter-assets/'.$villageId.'/logos', 'local') : null;
            $rightPath = $header['logo_layout'] === 'dual' && $header['right_logo_source'] === 'custom' ? $rightLogo?->store('letter-assets/'.$villageId.'/logos', 'local') : null;
            DB::transaction(function () use ($actor, $villageId, $header, $data, $path, $rightPath): void {
                $village = Village::with('district.regency.province')->whereKey($villageId)->lockForUpdate()->firstOrFail();
                $setting = VillageLetterSetting::firstOrNew(['village_id' => $villageId]);
                $regionalPaths = ['province' => $village->district?->regency?->province?->logo_path, 'regency' => $village->district?->regency?->logo_path];
                foreach (['logo_source' => 'logo', 'right_logo_source' => 'right_logo'] as $source => $field) {
                    if ($source === 'right_logo_source' && $header['logo_layout'] !== 'dual') {
                        continue;
                    }
                    if (in_array($header[$source], ['province', 'regency'], true) && (! $regionalPaths[$header[$source]] || ! Storage::disk('local')->exists($regionalPaths[$header[$source]]))) {
                        throw ValidationException::withMessages([$field => 'Logo '.($header[$source] === 'province' ? 'provinsi' : 'kabupaten/kota').' belum diatur oleh superadmin.']);
                    }
                }
                if ($header['logo_source'] === 'custom' && ! $path && ! $setting->template_logo_path) {
                    throw ValidationException::withMessages(['logo' => 'Unggah logo khusus, atau gunakan logo dari profil desa.']);
                }
                if ($header['logo_layout'] === 'dual' && $header['right_logo_source'] === 'custom' && ! $rightPath && ! $setting->template_right_logo_path) {
                    throw ValidationException::withMessages(['right_logo' => 'Unggah logo kanan, atau gunakan logo dari profil desa.']);
                }
                $before = $setting->toArray();
                $setting->fill(['header_template' => $header, 'letterhead_path' => null, 'signature_alignment' => $data['signature_alignment'], 'updated_by' => $actor->id]);
                if ($path) {
                    $setting->template_logo_path = $path;
                }
                if ($rightPath) {
                    $setting->template_right_logo_path = $rightPath;
                }
                $setting->save();
                app(RecordUserActivity::class)->handle($actor, 'VILLAGE_LETTER_TEMPLATE_UPDATED', 'Template kop dan tata letak surat diperbarui.', $setting, $before, $setting->toArray(), $villageId);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($rightPath) {
                Storage::disk('local')->delete($rightPath);
            }
            throw $e;
        }
    }

    public function contentTemplate(User $actor, int $villageId, string $type, array $input): void
    {
        $this->authorize($actor, $villageId);
        abort_unless(isset(LetterTemplate::types()[$type]), 422);
        $data = LetterTemplate::validateContent($input);
        DB::transaction(function () use ($actor, $villageId, $type, $data): void {
            Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
            $setting = VillageLetterSetting::firstOrNew(['village_id' => $villageId]);
            $before = $setting->toArray();
            $templates = $setting->letter_templates ?? [];
            $templates[$type] = $data;
            $setting->fill(['letter_templates' => $templates, 'updated_by' => $actor->id])->save();
            app(RecordUserActivity::class)->handle($actor, 'VILLAGE_LETTER_CONTENT_TEMPLATE_UPDATED', 'Teks template surat diperbarui.', $setting, $before, $setting->toArray(), $villageId);
        });
    }

    public function authorize(User $actor, int $villageId): void
    {
        abort_unless(($actor->hasPermission('profil_desa.manage') || $actor->hasPermission('profil_desa.approve'))
            && app(AdministrationScope::class)->allowsVillage($actor, $villageId), 403);
    }

    public function settings(User $actor, int $villageId, array $input, ?UploadedFile $image = null): void
    {
        $this->authorize($actor, $villageId);
        $data = validator([...$input, 'image' => $image], [
            'letterhead_height_mm' => ['required', 'integer', 'between:20,55'],
            'signature_alignment' => ['required', Rule::in(['left', 'center', 'right'])],
            'remove_image' => ['boolean'], 'image' => $this->imageRules(),
        ])->validate();
        $path = $image?->store('letter-assets/'.$villageId.'/letterheads', 'local');
        try {
            DB::transaction(function () use ($actor, $villageId, $data, $path) {
                Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
                $setting = VillageLetterSetting::firstOrNew(['village_id' => $villageId]);
                $before = $setting->toArray();
                if ($path || ($data['remove_image'] ?? false)) {
                    $setting->letterhead_path = $path ?: null;
                }
                $setting->fill(['letterhead_height_mm' => $data['letterhead_height_mm'], 'signature_alignment' => $data['signature_alignment'], 'updated_by' => $actor->id])->save();
                app(RecordUserActivity::class)->handle($actor, 'VILLAGE_LETTER_SETTINGS_UPDATED', 'Kop dan tata letak surat diperbarui.', $setting, $before, $setting->toArray(), $villageId);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    public function signature(User $actor, int $villageId, array $input, ?UploadedFile $image): void
    {
        $this->authorize($actor, $villageId);
        $data = validator([...$input, 'image' => $image], [
            'official_id' => ['nullable', 'integer'], 'signature_id' => ['nullable', 'integer'], 'user_id' => ['required', 'integer'],
            'size_mm' => ['required', 'integer', 'between:15,40'], 'image' => $this->imageRules(),
        ])->validate();
        $official = null;
        if (! empty($data['official_id'])) {
            $official = VillageOfficialAssignment::where('village_id', $villageId)->where('status', 'ACTIVE')
                ->whereDate('started_at', '<=', today())->where(fn ($q) => $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', today()))->find($data['official_id']);
            if (! $official) {
                throw ValidationException::withMessages(['official_id' => 'Pejabat tidak aktif di desa ini.']);
            }
        }
        $user = User::where('scope_type', 'village')->where('scope_id', $villageId)->where('is_active', true)->find($data['user_id']);
        if (! $user || $user->isCitizen()) {
            throw ValidationException::withMessages(['user_id' => 'Pilih akun perangkat aktif di desa ini.']);
        }
        if (! $user->roles()->whereIn('code', ['kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'kasi_pemerintahan'])->exists()) {
            throw ValidationException::withMessages(['user_id' => 'Akun ini tidak memiliki role pejabat penandatangan.']);
        }
        abort_unless($actor->hasPermission('profil_desa.manage') || $actor->id === $user->id, 403);
        $path = $image?->store('letter-assets/'.$villageId.'/signatures', 'local');
        try {
            DB::transaction(function () use ($actor, $villageId, $official, $data, $path) {
                Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
                $signature = ! empty($data['signature_id'])
                    ? OfficialLetterSignature::where('village_id', $villageId)->lockForUpdate()->findOrFail($data['signature_id'])
                    : OfficialLetterSignature::where('village_id', $villageId)->where('user_id', $data['user_id'])->lockForUpdate()->first();
                if ($signature && (int) $signature->user_id !== (int) $data['user_id']) {
                    throw ValidationException::withMessages(['user_id' => 'Akun penandatangan tidak dapat diganti pada QR yang sudah ada.']);
                }
                $signature ??= new OfficialLetterSignature;
                $before = $signature->toArray();
                if (! $path && ! $signature->exists) {
                    throw ValidationException::withMessages(['image' => 'Unggah gambar QR tanda tangan.']);
                }
                $signature->fill(['village_id' => $villageId, 'village_official_assignment_id' => $official?->id, 'user_id' => $data['user_id'], 'size_mm' => $data['size_mm'], 'updated_by' => $actor->id]);
                if ($path) {
                    $signature->image_path = $path;
                }
                $signature->save();
                app(RecordUserActivity::class)->handle($actor, 'OFFICIAL_LETTER_QR_UPDATED', 'QR tanda tangan pejabat diperbarui.', $signature, $before, $signature->toArray(), $villageId);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    public function removeSignature(User $actor, int $villageId, int $id): void
    {
        $this->authorize($actor, $villageId);
        DB::transaction(function () use ($actor, $villageId, $id) {
            $signature = OfficialLetterSignature::where('village_id', $villageId)->lockForUpdate()->findOrFail($id);
            abort_unless($actor->hasPermission('profil_desa.manage') || $actor->id === $signature->user_id, 403);
            app(RecordUserActivity::class)->handle($actor, 'OFFICIAL_LETTER_QR_REMOVED', 'Pengaturan QR tanda tangan pejabat dihapus.', $signature, $signature->toArray(), null, $villageId);
            $signature->delete();
            // Keep immutable image files referenced by already issued letters.
        });
    }

    private function imageRules(): array
    {
        return ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=4096,max_height=4096'];
    }
}
