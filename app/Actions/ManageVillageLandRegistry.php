<?php

namespace App\Actions;

use App\Models\AssetCategory;
use App\Models\DigitalArchiveLink;
use App\Models\FamilyCard;
use App\Models\Institution;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageAsset;
use App\Models\VillageLandAssetLink;
use App\Models\VillageLandDispute;
use App\Models\VillageLandLegality;
use App\Models\VillageLandParcel;
use App\Models\VillageLandParcelGeometry;
use App\Models\VillageLandParcelSurvey;
use App\Models\VillageLandSurveyAssignment;
use App\Models\VillageOrganization;
use App\Support\AdministrationScope;
use App\Support\ArchiveAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageVillageLandRegistry
{
    public function __construct(private AdministrationScope $scope, private ArchiveAccess $archives, private RecordUserActivity $activity) {}

    public function submit(User $actor, VillageLandParcel $parcel): VillageLandParcel
    {
        $this->authorize($actor, 'tanah_di_desa.submit', $parcel);
        if (! in_array($parcel->status, ['DRAFT', 'REVISION_REQUIRED'], true) || blank($parcel->parcel_number) || ! $parcel->ownerships()->exists()) {
            throw ValidationException::withMessages(['parcel' => 'Persil belum lengkap atau tidak berada pada status yang dapat diajukan.']);
        }

        return $this->transition($actor, $parcel, 'SUBMITTED');
    }

    public function review(User $actor, VillageLandParcel $parcel, string $decision, ?string $notes = null): VillageLandParcel
    {
        $this->authorize($actor, 'tanah_di_desa.verify', $parcel);
        if ($parcel->status !== 'SUBMITTED' || (int) $parcel->submitted_by === (int) $actor->id) {
            throw ValidationException::withMessages(['parcel' => 'Persil tidak dapat direview oleh pengguna ini.']);
        }
        $target = match ($decision) {
            'VERIFY' => 'VERIFIED', 'REVISION' => 'REVISION_REQUIRED', 'REJECT' => 'REJECTED', default => null
        };
        if (! $target || ($target !== 'VERIFIED' && blank($notes))) {
            throw ValidationException::withMessages(['notes' => 'Keputusan dan alasan review wajib valid.']);
        }

        return $this->transition($actor, $parcel, $target, $notes);
    }

    public function replaceOwnership(User $actor, VillageLandParcel $parcel, array $owners, string $reason): void
    {
        $this->authorize($actor, 'tanah_di_desa.manage_ownership', $parcel);
        if (blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Alasan perubahan kepemilikan wajib diisi.']);
        }
        $rows = validator(['owners' => $owners], ['owners' => ['required', 'array', 'min:1'], 'owners.*.owner_type' => ['required', Rule::in(['RESIDENT', 'FAMILY', 'VILLAGE_ORGANIZATION', 'INSTITUTION', 'VILLAGE_GOVERNMENT', 'STATE', 'EXTERNAL'])], 'owners.*.owner_id' => ['nullable', 'integer'], 'owners.*.owner_name' => ['nullable', 'string', 'max:255'], 'owners.*.external_reason' => ['nullable', 'string', 'max:500'], 'owners.*.role' => ['required', Rule::in(['OWNER', 'CO_OWNER', 'HEIR', 'RESPONSIBLE_PARTY'])], 'owners.*.share_basis_points' => ['required', 'integer', 'min:1', 'max:10000']])->validate()['owners'];
        if (collect($rows)->sum('share_basis_points') > 10000) {
            throw ValidationException::withMessages(['owners' => 'Total porsi kepemilikan tidak boleh melebihi 100%.']);
        }
        DB::transaction(function () use ($actor, $parcel, $rows, $reason): void {
            $locked = VillageLandParcel::query()->lockForUpdate()->findOrFail($parcel->id);
            $now = now();
            $locked->ownerships()->update(['current_key' => null, 'valid_until' => $now->toDateString(), 'ended_by' => $actor->id, 'end_reason' => $reason]);
            foreach ($rows as $row) {
                $resolved = $this->resolveOwner($row, (int) $locked->village_id);
                $locked->ownershipHistory()->create([...$resolved, 'village_id' => $locked->village_id, 'current_key' => 'CURRENT', 'valid_from' => $now->toDateString(), 'created_by' => $actor->id]);
            }
            $primary = $locked->ownerships()->orderBy('id')->first();
            $locked->update(['owner_type' => $this->legacyOwnerType($primary->owner_type), 'resident_id' => $primary->resident_id, 'institution_id' => $primary->institution_id, 'owner_name' => $primary->owner_name_snapshot, 'external_owner_reason' => $primary->external_reason, 'version' => $locked->version + 1, 'updated_by' => $actor->id]);
            $this->event($actor, $locked, 'OWNERSHIP_CHANGED', ['reason' => $reason, 'owner_count' => count($rows)]);
        });
    }

    public function replaceOccupancy(User $actor, VillageLandParcel $parcel, array $occupants, string $reason): void
    {
        $this->authorize($actor, 'tanah_di_desa.manage_ownership', $parcel);
        if (blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Alasan perubahan penguasaan wajib diisi.']);
        }

        $rows = validator(['occupants' => $occupants], [
            'occupants' => ['required', 'array', 'min:1'],
            'occupants.*.occupant_type' => ['required', Rule::in(['RESIDENT', 'FAMILY', 'INSTITUTION', 'VILLAGE_GOVERNMENT', 'STATE', 'EXTERNAL'])],
            'occupants.*.occupant_id' => ['nullable', 'integer'],
            'occupants.*.occupant_name' => ['nullable', 'string', 'max:255'],
            'occupants.*.external_reason' => ['nullable', 'string', 'max:500'],
            'occupants.*.tenure_type' => ['required', Rule::in(['OWNED', 'LEASE', 'LOAN', 'CULTIVATED', 'MANAGED', 'OTHER'])],
            'occupants.*.source_archive_link_id' => ['nullable', 'integer'],
        ])->validate()['occupants'];

        DB::transaction(function () use ($actor, $parcel, $rows, $reason): void {
            $locked = VillageLandParcel::query()->lockForUpdate()->findOrFail($parcel->id);
            $now = now();
            $locked->occupancies()->update(['current_key' => null, 'valid_until' => $now->toDateString(), 'ended_by' => $actor->id, 'end_reason' => $reason]);

            foreach ($rows as $row) {
                $ownerRow = [
                    'owner_type' => $row['occupant_type'],
                    'owner_id' => $row['occupant_id'] ?? null,
                    'owner_name' => $row['occupant_name'] ?? null,
                    'external_reason' => $row['external_reason'] ?? null,
                    'role' => 'RESPONSIBLE_PARTY',
                    'share_basis_points' => 10000,
                ];
                $resolved = $this->resolveOwner($ownerRow, (int) $locked->village_id);
                $locked->occupancyHistory()->create([
                    'village_id' => $locked->village_id,
                    'occupant_type' => $resolved['owner_type'],
                    'resident_id' => $resolved['resident_id'] ?? null,
                    'family_card_id' => $resolved['family_card_id'] ?? null,
                    'institution_id' => $resolved['institution_id'] ?? null,
                    'occupant_name_snapshot' => $resolved['owner_name_snapshot'],
                    'external_reason' => $resolved['external_reason'],
                    'tenure_type' => $row['tenure_type'],
                    'source_archive_link_id' => $row['source_archive_link_id'] ?? null,
                    'current_key' => 'CURRENT',
                    'valid_from' => $now->toDateString(),
                    'created_by' => $actor->id,
                ]);
            }

            $locked->increment('version');
            $this->event($actor, $locked->fresh(), 'OCCUPANCY_CHANGED', ['reason' => $reason, 'occupant_count' => count($rows)]);
        });
    }

    public function recordGeometry(User $actor, VillageLandParcel $parcel, array|string $geojson, string $method, ?float $accuracy = null, ?string $exceptionReason = null): VillageLandParcelGeometry
    {
        $this->authorize($actor, 'tanah_di_desa.survey', $parcel);
        $geometry = $this->normalizeGeometry($geojson);
        [$centroid, $bounds, $area] = $this->metrics($this->geometryRings($geometry));

        return DB::transaction(function () use ($actor, $parcel, $geometry, $centroid, $bounds, $area, $method, $accuracy, $exceptionReason) {
            $locked = VillageLandParcel::query()->lockForUpdate()->findOrFail($parcel->id);
            $locked->geometries()->update(['is_current' => false]);
            $version = (int) $locked->geometries()->max('version') + 1;
            $overlaps = VillageLandParcelGeometry::query()->where('village_id', $locked->village_id)->where('is_current', true)->where('village_land_parcel_id', '!=', $locked->id)->get(['bounds'])->contains(function (VillageLandParcelGeometry $candidate) use ($bounds): bool {
                $other = $candidate->bounds;

                return $bounds['west'] < $other['east'] && $bounds['east'] > $other['west'] && $bounds['south'] < $other['north'] && $bounds['north'] > $other['south'];
            });
            $row = $locked->geometries()->create(['village_id' => $locked->village_id, 'geojson' => $geometry, 'centroid_latitude' => $centroid[1], 'centroid_longitude' => $centroid[0], 'bounds' => $bounds, 'calculated_area_sqm' => $area, 'declared_area_sqm' => $locked->total_area_sqm, 'method' => $method, 'accuracy_meters' => $accuracy, 'boundary_status' => $exceptionReason ? 'NEEDS_REVIEW' : 'VALID', 'overlap_status' => $overlaps ? 'NEEDS_REVIEW' : 'CLEAR', 'exception_reason' => $exceptionReason, 'version' => $version, 'is_current' => true, 'created_by' => $actor->id]);
            if ($overlaps || $exceptionReason) {
                $locked->update(['issue_status' => 'NEEDS_REVIEW']);
            }
            $this->event($actor, $locked, 'GEOMETRY_RECORDED', ['geometry_version' => $version, 'area_sqm' => $area]);

            return $row;
        });
    }

    public function createSurvey(User $actor, VillageLandParcel $parcel, array $data): VillageLandParcelSurvey
    {
        $this->authorize($actor, 'tanah_di_desa.survey', $parcel);
        $data = validator($data, ['assignment_id' => ['nullable', 'integer'], 'surveyed_at' => ['required', 'date', 'before_or_equal:now'], 'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180'], 'measured_area_sqm' => ['nullable', 'numeric', 'gt:0'], 'method' => ['required', Rule::in(['GPS', 'MANUAL', 'DOCUMENT', 'OTHER'])], 'accuracy_meters' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'string', 'max:5000']])->validate();
        if ($actor->activeRoleCode() === 'petugas_survei_persil') {
            $assignment = VillageLandSurveyAssignment::query()->whereKey($data['assignment_id'] ?? 0)->where('village_id', $parcel->village_id)->where('user_id', $actor->id)->where('status', 'ACTIVE')->whereDate('starts_on', '<=', today())->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))->first();
            if (! $assignment) {
                throw ValidationException::withMessages(['assignment_id' => 'Penugasan survei aktif diperlukan.']);
            }
        }
        $survey = $parcel->surveys()->create([...$data, 'survey_number' => 'SRV/'.now()->year.'/'.Str::upper(Str::random(10)), 'surveyed_by' => $actor->id, 'status' => 'DRAFT']);
        $this->event($actor, $parcel, 'SURVEY_CREATED', ['survey_uid' => $survey->uid]);

        return $survey;
    }

    public function assignSurveyor(User $actor, int $villageId, array $data): VillageLandSurveyAssignment
    {
        if (! $actor->hasPermission('tanah_di_desa.assign_survey') || ! $this->scope->allowsVillage($actor, $villageId)) {
            throw new AuthorizationException('Akses penugasan survei ditolak.');
        }
        $data = validator($data, [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ])->validate();
        if (($data['hamlet_id'] ?? null) && ! DB::table('hamlets')->whereKey($data['hamlet_id'])->where('village_id', $villageId)->exists()) {
            throw ValidationException::withMessages(['hamlet_id' => 'Dusun tidak berada pada desa penugasan.']);
        }
        $surveyor = User::query()->findOrFail($data['user_id']);
        if ($surveyor->activeRoleCode() !== 'petugas_survei_persil' || $surveyor->scope_type !== 'village' || (int) $surveyor->scope_id !== $villageId) {
            throw ValidationException::withMessages(['user_id' => 'Pengguna bukan petugas survei Persil pada desa ini.']);
        }

        return VillageLandSurveyAssignment::query()->create($data + ['village_id' => $villageId, 'status' => 'ACTIVE', 'assigned_by' => $actor->id]);
    }

    public function endSurveyAssignment(User $actor, VillageLandSurveyAssignment $assignment, string $reason): void
    {
        if (! $actor->hasPermission('tanah_di_desa.assign_survey') || ! $this->scope->allowsVillage($actor, (int) $assignment->village_id)) {
            throw new AuthorizationException('Akses penugasan survei ditolak.');
        }
        if ($assignment->status !== 'ACTIVE' || blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Penugasan aktif dan alasan penghentian wajib tersedia.']);
        }
        $assignment->update(['status' => 'ENDED', 'ends_on' => today(), 'ended_by' => $actor->id, 'end_reason' => $reason]);
    }

    public function submitSurvey(User $actor, VillageLandParcelSurvey $survey): VillageLandParcelSurvey
    {
        $survey->loadMissing('parcel');
        $this->authorize($actor, 'tanah_di_desa.survey', $survey->parcel);
        if ($survey->status !== 'DRAFT' || (int) $survey->surveyed_by !== (int) $actor->id) {
            throw ValidationException::withMessages(['survey' => 'Survei tidak dapat diajukan oleh pengguna ini.']);
        }
        $survey->update(['status' => 'SUBMITTED', 'submitted_at' => now(), 'revision_reason' => null]);
        $this->event($actor, $survey->parcel, 'SURVEY_SUBMITTED', ['survey_uid' => $survey->uid]);

        return $survey->fresh();
    }

    public function reviewSurvey(User $actor, VillageLandParcelSurvey $survey, string $decision, ?string $reason = null): VillageLandParcelSurvey
    {
        $survey->loadMissing('parcel');
        $this->authorize($actor, 'tanah_di_desa.verify', $survey->parcel);
        if ($survey->status !== 'SUBMITTED' || (int) $survey->surveyed_by === (int) $actor->id || (! in_array($decision, ['VERIFY', 'REVISION'], true)) || ($decision === 'REVISION' && blank($reason))) {
            throw ValidationException::withMessages(['survey' => 'Keputusan review survei tidak valid.']);
        }
        $status = $decision === 'VERIFY' ? 'VERIFIED' : 'REVISION_REQUIRED';
        $survey->update(['status' => $status, 'verified_by' => $actor->id, 'verified_at' => now(), 'revision_reason' => $reason]);
        $this->event($actor, $survey->parcel, 'SURVEY_REVIEWED', ['survey_uid' => $survey->uid, 'status' => $status]);

        return $survey->fresh();
    }

    public function addLegality(User $actor, VillageLandParcel $parcel, array $data, ?UploadedFile $file = null): VillageLandLegality
    {
        $this->authorize($actor, 'tanah_di_desa.manage_legality', $parcel);
        $data = validator($data, ['right_type' => ['required', Rule::in(array_keys(VillageLandParcel::RIGHT_TYPES))], 'document_type' => ['required', Rule::in(['SHM', 'HGB', 'HAK_PAKAI', 'LETTER_C', 'GIRIK', 'AJB', 'OTHER'])], 'document_number' => ['required', 'string', 'max:255'], 'issued_on' => ['nullable', 'date'], 'expires_on' => ['nullable', 'date', 'after_or_equal:issued_on'], 'issuer' => ['nullable', 'string', 'max:255'], 'digital_archive_link_id' => ['nullable', 'integer'], 'notes' => ['nullable', 'string', 'max:2000']])->validate();
        if ($data['digital_archive_link_id'] ?? null) {
            $link = DigitalArchiveLink::with('archive')->findOrFail($data['digital_archive_link_id']);
            if ((int) $link->archive->village_id !== (int) $parcel->village_id || ! $this->archives->allows($actor, $link->archive)) {
                throw new AuthorizationException('Arsip legalitas tidak tersedia.');
            }
        }

        $fileMeta = [];
        $storedPath = null;
        if ($file instanceof UploadedFile) {
            validator(['file' => $file], ['file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240']])->validate();
            $raw = file_get_contents($file->getRealPath());
            if ($raw === false) {
                throw ValidationException::withMessages(['file' => 'Lampiran dokumen tidak dapat dibaca.']);
            }
            $isImage = str_starts_with((string) $file->getMimeType(), 'image/');
            $extension = 'pdf';
            $mime = 'application/pdf';
            $content = $raw;
            if ($isImage) {
                $image = function_exists('imagecreatefromstring') ? @imagecreatefromstring($raw) : false;
                if ($image === false || imagesx($image) * imagesy($image) > 20_000_000) {
                    if ($image !== false) {
                        imagedestroy($image);
                    }
                    throw ValidationException::withMessages(['file' => 'Isi atau resolusi gambar lampiran tidak valid.']);
                }
                ob_start();
                imagewebp($image, null, 85);
                $content = (string) ob_get_clean();
                imagedestroy($image);
                $extension = 'webp';
                $mime = 'image/webp';
            } elseif (! str_starts_with($raw, '%PDF-')) {
                throw ValidationException::withMessages(['file' => 'Isi file PDF lampiran tidak valid.']);
            }

            $storedPath = 'administration/'.$parcel->village_id.'/land-legalities/'.$parcel->uid.'/'.Str::ulid().'.'.$extension;
            Storage::disk('local')->put($storedPath, $content);
            $fileMeta = [
                'document_file_disk' => 'local',
                'document_file_path' => $storedPath,
                'document_file_name' => mb_substr(str_replace(["\r", "\n", '"'], '', basename($file->getClientOriginalName())), 0, 200),
                'document_file_mime' => $mime,
                'document_file_size' => strlen($content),
                'document_file_checksum' => hash('sha256', $content),
            ];
        }

        try {
            $hash = hash('sha256', Str::lower(trim($data['document_number'])));
            $legality = $parcel->legalities()->create([...$data, ...$fileMeta, 'village_id' => $parcel->village_id, 'normalized_number_hash' => $hash, 'status' => 'DRAFT', 'current_key' => 'CURRENT', 'created_by' => $actor->id]);
        } catch (\Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $exception;
        }

        $this->event($actor, $parcel, 'LEGALITY_ADDED', ['legality_uid' => $legality->uid, 'document_type' => $legality->document_type, 'has_file' => $storedPath !== null]);

        return $legality;
    }

    public function reviewLegality(User $actor, VillageLandLegality $legality, string $decision, ?string $notes = null): VillageLandLegality
    {
        $parcel = VillageLandParcel::query()->findOrFail($legality->village_land_parcel_id);
        $this->authorize($actor, 'tanah_di_desa.verify', $parcel);
        if ($legality->status !== 'DRAFT' || (int) $legality->created_by === (int) $actor->id || ! in_array($decision, ['VERIFY', 'REJECT'], true) || ($decision === 'REJECT' && blank($notes))) {
            throw ValidationException::withMessages(['legality' => 'Keputusan verifikasi internal legalitas tidak valid.']);
        }
        $legality->update(['status' => $decision === 'VERIFY' ? 'VERIFIED_INTERNAL' : 'REJECTED', 'verified_by' => $actor->id, 'verified_at' => now(), 'notes' => $notes]);
        $this->event($actor, $parcel, 'LEGALITY_REVIEWED', ['legality_uid' => $legality->uid, 'status' => $legality->status]);

        return $legality->fresh();
    }

    public function endLegality(User $actor, VillageLandLegality $legality, string $reason): void
    {
        $parcel = VillageLandParcel::query()->findOrFail($legality->village_land_parcel_id);
        $this->authorize($actor, 'tanah_di_desa.manage_legality', $parcel);
        if ($legality->current_key !== 'CURRENT' || blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Legalitas aktif dan alasan pengakhiran wajib tersedia.']);
        }
        $legality->update(['current_key' => null, 'ended_at' => now(), 'notes' => trim(($legality->notes ? $legality->notes."\n" : '').'Pengakhiran: '.$reason)]);
        $this->event($actor, $parcel, 'LEGALITY_ENDED', ['legality_uid' => $legality->uid, 'reason' => $reason]);
    }

    public function linkAsset(User $actor, VillageLandParcel $parcel, VillageAsset $asset): VillageLandAssetLink
    {
        $this->authorize($actor, 'tanah_di_desa.link_asset', $parcel);
        if (! $actor->hasPermission('aset_desa.view') || (int) $asset->village_id !== (int) $parcel->village_id) {
            throw new AuthorizationException('Aset tidak tersedia.');
        }
        $category = AssetCategory::query()->find($asset->asset_category_id);
        if ($category?->code !== 'KIB-A') {
            throw ValidationException::withMessages(['asset' => 'Hanya aset kategori KIB-A Tanah yang dapat ditautkan.']);
        }
        $existing = VillageLandAssetLink::query()->where('village_asset_id', $asset->id)->where('current_key', 'CURRENT')->first();
        if ($existing && (int) $existing->village_land_parcel_id !== (int) $parcel->id) {
            throw ValidationException::withMessages(['asset' => 'Aset tanah sudah terhubung ke Persil lain.']);
        }
        $link = $existing ?: VillageLandAssetLink::query()->create(['village_id' => $parcel->village_id, 'village_land_parcel_id' => $parcel->id, 'village_asset_id' => $asset->id, 'linked_by' => $actor->id, 'linked_at' => now(), 'current_key' => 'CURRENT']);
        $this->event($actor, $parcel, 'ASSET_LINKED', ['asset_uid' => $asset->uid]);

        return $link;
    }

    public function unlinkAsset(User $actor, VillageLandAssetLink $link, string $reason): void
    {
        $parcel = VillageLandParcel::query()->findOrFail($link->village_land_parcel_id);
        $this->authorize($actor, 'tanah_di_desa.link_asset', $parcel);
        if ($link->current_key !== 'CURRENT' || blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Link aktif dan alasan pengakhiran wajib tersedia.']);
        }
        $link->update(['current_key' => null, 'ended_by' => $actor->id, 'ended_at' => now(), 'end_reason' => $reason]);
        $this->event($actor, $parcel, 'ASSET_UNLINKED', ['village_asset_id' => $link->village_asset_id, 'reason' => $reason]);
    }

    public function openDispute(User $actor, VillageLandParcel $parcel, array $data): VillageLandDispute
    {
        $this->authorize($actor, 'tanah_di_desa.manage_dispute', $parcel);
        $data = validator($data, ['type' => ['required', Rule::in(['BOUNDARY', 'OWNERSHIP', 'OCCUPANCY', 'DOCUMENT', 'OTHER'])], 'summary' => ['required', 'string', 'min:10', 'max:5000'], 'started_on' => ['required', 'date'], 'complaint_referral_id' => ['nullable', 'integer']])->validate();
        if (($referralId = $data['complaint_referral_id'] ?? null) && ! DB::table('complaint_referrals')->join('complaints', 'complaints.id', '=', 'complaint_referrals.complaint_id')->where('complaint_referrals.id', $referralId)->where('complaint_referrals.target_module', 'PERSIL')->where('complaint_referrals.status', 'LINKED')->where('complaints.village_id', $parcel->village_id)->exists()) {
            throw ValidationException::withMessages(['complaint_referral_id' => 'Referral pengaduan Persil tidak valid untuk desa ini.']);
        }
        $row = $parcel->disputes()->create([...$data, 'village_id' => $parcel->village_id, 'status' => 'OPEN', 'created_by' => $actor->id]);
        $parcel->update(['issue_status' => 'DISPUTED']);
        $this->event($actor, $parcel, 'DISPUTE_OPENED', ['dispute_uid' => $row->uid, 'type' => $row->type]);

        return $row;
    }

    public function closeDispute(User $actor, VillageLandDispute $dispute, string $result): void
    {
        $parcel = VillageLandParcel::query()->findOrFail($dispute->village_land_parcel_id);
        $this->authorize($actor, 'tanah_di_desa.manage_dispute', $parcel);
        if ($dispute->status !== 'OPEN' || mb_strlen(trim($result)) < 10) {
            throw ValidationException::withMessages(['result' => 'Hasil tindak lanjut minimal 10 karakter.']);
        }
        DB::transaction(function () use ($actor, $parcel, $dispute, $result): void {
            $dispute->update(['status' => 'CLOSED', 'result_summary' => $result, 'closed_at' => now(), 'closed_by' => $actor->id]);
            $stillOpen = $parcel->disputes()->where('status', 'OPEN')->exists();
            $parcel->update(['issue_status' => $stillOpen ? 'DISPUTED' : 'CLEAR']);
            $this->event($actor, $parcel, 'DISPUTE_CLOSED', ['dispute_uid' => $dispute->uid]);
        });
    }

    private function transition(User $actor, VillageLandParcel $parcel, string $status, ?string $notes = null): VillageLandParcel
    {
        return DB::transaction(function () use ($actor, $parcel, $status, $notes) {
            $p = VillageLandParcel::lockForUpdate()->findOrFail($parcel->id);
            $from = $p->status;
            $values = ['status' => $status, 'review_notes' => $notes, 'version' => $p->version + 1];
            if ($status === 'SUBMITTED') {
                $values += ['submitted_by' => $actor->id, 'submitted_at' => now()];
            }if ($status === 'VERIFIED') {
                $values += ['verified_by' => $actor->id, 'verified_at' => now()];
            }$p->update($values);
            $this->event($actor, $p, 'STATUS_CHANGED', ['from' => $from, 'to' => $status]);

            return $p->fresh();
        });
    }

    private function authorize(User $actor, string $permission, VillageLandParcel $parcel): void
    {
        if (! $actor->hasPermission($permission) || ! $this->scope->allowsVillage($actor, (int) $parcel->village_id)) {
            throw new AuthorizationException('Akses Persil ditolak.');
        }
    }

    private function event(User $actor, VillageLandParcel $parcel, string $event, array $data): void
    {
        $parcel->events()->create(['village_id' => $parcel->village_id, 'actor_id' => $actor->id, 'event' => $event, 'version' => $parcel->version, 'after_payload' => $data, 'occurred_at' => now()]);
        $this->activity->handle($actor, 'VILLAGE_LAND_'.$event, 'Perubahan registry Persil dicatat.', $parcel, null, $data, (int) $parcel->village_id);
    }

    private function legacyOwnerType(string $type): string
    {
        return match ($type) {
            'RESIDENT' => 'INDIVIDUAL','INSTITUTION','VILLAGE_ORGANIZATION' => 'LEGAL_ENTITY',default => $type
        };
    }

    private function resolveOwner(array $r, int $villageId): array
    {
        $id = $r['owner_id'] ?? null;
        $out = ['owner_type' => $r['owner_type'], 'role' => $r['role'], 'share_basis_points' => $r['share_basis_points'], 'external_reason' => $r['external_reason'] ?? null, 'owner_name_snapshot' => $r['owner_name'] ?? ''];
        if ($r['owner_type'] === 'RESIDENT') {
            $m = Resident::withTrashed()->where('village_id', $villageId)->findOrFail($id);
            $out += ['resident_id' => $m->id, 'owner_name_snapshot' => $m->full_name];
        } elseif ($r['owner_type'] === 'FAMILY') {
            $m = FamilyCard::where('village_id', $villageId)->findOrFail($id);
            $out += ['family_card_id' => $m->id, 'owner_name_snapshot' => $m->head?->full_name ?: 'Keluarga'];
        } elseif ($r['owner_type'] === 'VILLAGE_ORGANIZATION') {
            $m = VillageOrganization::where('village_id', $villageId)->findOrFail($id);
            $out += ['village_organization_id' => $m->id, 'owner_name_snapshot' => $m->name];
        } elseif ($r['owner_type'] === 'INSTITUTION') {
            $m = Institution::query()->findOrFail($id);
            $out += ['institution_id' => $m->id, 'owner_name_snapshot' => $m->name];
        } elseif ($r['owner_type'] === 'VILLAGE_GOVERNMENT') {
            $out['owner_name_snapshot'] = 'Pemerintah Desa';
        } elseif ($r['owner_type'] === 'STATE') {
            $out['owner_name_snapshot'] = 'Negara/Instansi Pemerintah';
        } elseif ($r['owner_type'] === 'EXTERNAL' && (blank($out['owner_name_snapshot']) || blank($out['external_reason']))) {
            throw ValidationException::withMessages(['owners' => 'Pemilik eksternal membutuhkan nama dan alasan.']);
        }

        return $out;
    }

    private function normalizeGeometry(array|string $value): array
    {
        $g = is_string($value) ? json_decode($value, true) : $value;
        $g = ($g['type'] ?? null) === 'Feature' ? ($g['geometry'] ?? []) : $g;
        if (! in_array($g['type'] ?? null, ['Polygon', 'MultiPolygon'], true)) {
            throw ValidationException::withMessages(['geojson' => 'Geometry harus berupa Polygon atau MultiPolygon.']);
        }
        $polygons = $g['type'] === 'Polygon' ? [$g['coordinates'] ?? []] : ($g['coordinates'] ?? []);
        if ($polygons === []) {
            throw ValidationException::withMessages(['geojson' => 'Polygon tidak valid.']);
        }
        foreach ($polygons as &$polygon) {
            if (! is_array($polygon[0] ?? null)) {
                throw ValidationException::withMessages(['geojson' => 'Polygon tidak valid.']);
            }
            $ring = $polygon[0];
            if ($ring !== [] && $ring[0] !== $ring[array_key_last($ring)]) {
                $ring[] = $ring[0];
            }
            foreach ($ring as $point) {
                if (! is_array($point) || count($point) < 2 || ! is_numeric($point[0]) || ! is_numeric($point[1]) || $point[0] < -180 || $point[0] > 180 || $point[1] < -90 || $point[1] > 90) {
                    throw ValidationException::withMessages(['geojson' => 'Koordinat polygon tidak valid.']);
                }
            }
            $unique = collect($ring)->map(fn (array $point) => $point[0].':'.$point[1])->unique()->count();
            if (count($ring) < 4 || $unique < 3) {
                throw ValidationException::withMessages(['geojson' => 'Polygon membutuhkan sedikitnya tiga titik unik dan ring tertutup.']);
            }
            $polygon[0] = $ring;
        }
        unset($polygon);

        return $g['type'] === 'Polygon'
            ? ['type' => 'Polygon', 'coordinates' => $polygons[0]]
            : ['type' => 'MultiPolygon', 'coordinates' => $polygons];
    }

    private function geometryRings(array $geometry): array
    {
        return $geometry['type'] === 'Polygon'
            ? [$geometry['coordinates'][0]]
            : array_map(fn (array $polygon) => $polygon[0], $geometry['coordinates']);
    }

    private function metrics(array $rings): array
    {
        $ring = collect($rings)->flatten(1)->all();
        $lats = array_column($ring, 1);
        $lngs = array_column($ring, 0);
        $lat0 = array_sum($lats) / count($lats);
        $area = 0;
        foreach ($rings as $polygonRing) {
            $sum = 0;
            for ($i = 0; $i < count($polygonRing) - 1; $i++) {
                $x1 = $polygonRing[$i][0] * 111320 * cos(deg2rad($lat0));
                $y1 = $polygonRing[$i][1] * 110540;
                $x2 = $polygonRing[$i + 1][0] * 111320 * cos(deg2rad($lat0));
                $y2 = $polygonRing[$i + 1][1] * 110540;
                $sum += $x1 * $y2 - $x2 * $y1;
            }
            $area += abs($sum) / 2;
        }

        return [[array_sum($lngs) / count($lngs), $lat0], ['west' => min($lngs), 'south' => min($lats), 'east' => max($lngs), 'north' => max($lats)], round($area, 2)];
    }
}
