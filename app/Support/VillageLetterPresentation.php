<?php

namespace App\Support;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\OfficialLetterSignature;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLetterSetting;
use App\Models\VillageProfileVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VillageLetterPresentation
{
    public static function image(?string $path, string $disk = 'local'): ?string
    {
        if (! $path || str_contains($path, '..') || ! Storage::disk($disk)->exists($path)) {
            return null;
        }
        $mime = Storage::disk($disk)->mimeType($path);
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk($disk)->get($path));
    }

    public function for(Model $source): array
    {
        $type = match ($source::class) {
            BirthRegistration::class => 'birth', DeathRegistration::class => 'death',
            MovementRegistration::class => 'movement', OutgoingLetter::class => 'outgoing',
        };
        $key = ['source_type' => $type, 'source_id' => $source->id];
        $stored = DB::table('letter_presentations')->where($key)->value('payload');
        if ($stored) {
            return $this->withImages(json_decode($stored, true));
        }
        $issued = $source instanceof OutgoingLetter
            ? in_array($source->status, ['SIGNED', 'NUMBERED', 'DISTRIBUTED', 'ARCHIVED'], true)
            : $source->status === 'APPROVED';
        $payload = $this->build($source, $issued);
        if ($issued) {
            DB::table('letter_presentations')->insertOrIgnore([...$key, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
            $payload = json_decode(DB::table('letter_presentations')->where($key)->value('payload'), true);
        }

        return $this->withImages($payload);
    }

    private function build(Model $source, bool $issued): array
    {
        $villageId = match ($source::class) {
            BirthRegistration::class => $source->familyCard->village_id,
            DeathRegistration::class => $source->resident->village_id,
            MovementRegistration::class => $source->movement_type === 'ARRIVAL' ? $source->destination_village_id : $source->origin_village_id,
            OutgoingLetter::class => $source->village_id,
        };
        $village = Village::with('district.regency')->findOrFail($villageId);
        $profile = VillageProfileVersion::where('village_id', $villageId)->where('is_current', true)->where('status', 'APPROVED')->first();
        $setting = VillageLetterSetting::where('village_id', $villageId)->first();
        $signerId = $source instanceof OutgoingLetter ? ($issued ? $source->signed_by : $source->signer_id) : ($source->approved_by ?? $source->reviewed_by);
        $date = $source instanceof OutgoingLetter ? ($source->signed_at ?? $source->letter_date) : ($source->approved_at ?? $source->reviewed_at);
        $user = $signerId ? User::find($signerId) : null;
        $run = app(LetterWorkflow::class)->run($source);
        $signerStep = $run ? collect($run->steps)->firstWhere('kind', 'sign') : null;
        $signature = $issued && $date ? OfficialLetterSignature::with('official.position')
            ->where('village_id', $villageId)->where('user_id', $signerId)->where('updated_at', '<=', $date)
            ->when($signerStep, fn ($q) => $q->whereHas('official', fn ($q) => $q->where('position_id', $signerStep['position_id'])))
            ->whereHas('official', fn ($q) => $q->where('status', 'ACTIVE')->whereDate('started_at', '<=', $date)
                ->where(fn ($q) => $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', $date)))->first() : null;
        $official = $signature?->official;
        $position = $official?->position?->name ?? $official?->position_name ?? ($signerStep['position_name'] ?? null);
        if ($official && $official->appointment_type !== 'DEFINITIVE') {
            $position = match ($official->appointment_type) {
                'PJ' => 'Pj. ', 'PLT' => 'Plt. ', 'PLH' => 'Plh. ', default => '',
            }.$position;
        }
        $villageType = strtolower($village->type) === 'kelurahan' ? 'KELURAHAN' : 'DESA';
        $fallbackPosition = ($source instanceof OutgoingLetter || $source->approval_required)
            ? ($villageType === 'KELURAHAN' ? 'Lurah' : 'Kepala Desa') : 'Pejabat yang memverifikasi';

        return [
            'regency' => strtoupper(($village->district?->regency?->type ?: 'Kabupaten').' '.$village->district?->regency?->name),
            'district' => strtoupper($village->district?->name ?? ''), 'village' => $village->name, 'village_type' => $villageType,
            'office_address' => $profile?->office_address, 'phone' => $profile?->phone, 'email' => $profile?->email, 'website' => $profile?->website,
            'logo_path' => $profile?->logo_path, 'letterhead_path' => $setting?->letterhead_path,
            'letterhead_height_mm' => $setting?->letterhead_height_mm ?? 35, 'signature_alignment' => $setting?->signature_alignment ?? 'right',
            'signer_name' => $official?->official_name ?? $user?->name ?? '________________',
            'signer_position' => $position ?: $fallbackPosition, 'signer_identifier' => $official?->nip ? 'NIP '.$official->nip : ($official?->niap ? 'NIAP '.$official->niap : null),
            'signature_path' => $signature?->image_path, 'signature_size_mm' => $signature?->size_mm ?? 25,
            'date' => $date ? LocalTime::display($date)->translatedFormat('d F Y') : null,
        ];
    }

    private function withImages(array $payload): array
    {
        return [...$payload, 'letterhead_image' => self::image($payload['letterhead_path']),
            'logo_image' => self::image($payload['logo_path'], 'public'), 'signature_image' => self::image($payload['signature_path'])];
    }
}
