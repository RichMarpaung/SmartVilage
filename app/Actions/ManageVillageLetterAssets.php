<?php

namespace App\Actions;

use App\Models\OfficialLetterSignature;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLetterSetting;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageVillageLetterAssets
{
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
            'official_id' => ['required', 'integer'], 'user_id' => ['required', 'integer'],
            'size_mm' => ['required', 'integer', 'between:15,40'], 'image' => $this->imageRules(),
        ])->validate();
        $official = VillageOfficialAssignment::where('village_id', $villageId)->where('status', 'ACTIVE')
            ->whereDate('started_at', '<=', today())->where(fn ($q) => $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', today()))->find($data['official_id']);
        if (! $official) {
            throw ValidationException::withMessages(['official_id' => 'Pilih pejabat aktif di desa ini.']);
        }
        $user = User::where('scope_type', 'village')->where('scope_id', $villageId)->where('is_active', true)->find($data['user_id']);
        if (! $user || $user->isCitizen()) {
            throw ValidationException::withMessages(['user_id' => 'Pilih akun perangkat aktif di desa ini.']);
        }
        $path = $image?->store('letter-assets/'.$villageId.'/signatures', 'local');
        try {
            DB::transaction(function () use ($actor, $villageId, $official, $data, $path) {
                Village::whereKey($villageId)->lockForUpdate()->firstOrFail();
                if (OfficialLetterSignature::where('village_id', $villageId)->where('user_id', $data['user_id'])->where('village_official_assignment_id', '!=', $official->id)->exists()) {
                    throw ValidationException::withMessages(['user_id' => 'Akun ini sudah terhubung ke QR pejabat lain. Hapus pengaturan lama terlebih dahulu.']);
                }
                $signature = OfficialLetterSignature::firstOrNew(['village_official_assignment_id' => $official->id]);
                $before = $signature->toArray();
                if (! $path && ! $signature->exists) {
                    throw ValidationException::withMessages(['image' => 'Unggah gambar QR tanda tangan.']);
                }
                $signature->fill(['village_id' => $villageId, 'user_id' => $data['user_id'], 'size_mm' => $data['size_mm'], 'updated_by' => $actor->id]);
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
