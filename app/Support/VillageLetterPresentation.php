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
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/svg+xml'], true)) {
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
        $village = Village::with('district.regency.province')->findOrFail($villageId);
        $profile = VillageProfileVersion::where('village_id', $villageId)->where('is_current', true)->where('status', 'APPROVED')->first();
        $setting = VillageLetterSetting::where('village_id', $villageId)->first();
        $signerId = $source instanceof OutgoingLetter ? ($issued ? $source->signed_by : $source->signer_id) : ($source->approved_by ?? $source->reviewed_by);
        $date = $source instanceof OutgoingLetter ? ($source->signed_at ?? $source->letter_date) : ($source->approved_at ?? $source->reviewed_at);
        $user = $signerId ? User::find($signerId) : null;
        $run = app(LetterWorkflow::class)->run($source);
        $signerStep = $run ? collect($run->steps)->firstWhere('kind', 'sign') : null;
        $signature = $issued && $date ? OfficialLetterSignature::with('official.position')
            ->where('village_id', $villageId)->where('user_id', $signerId)->where('updated_at', '<=', $date)
            ->when($signerStep, fn ($q) => $q->where(fn ($match) => $match->whereNull('village_official_assignment_id')
                ->orWhereHas('official', fn ($official) => $official->where('position_id', $signerStep['position_id']))))
            ->where(fn ($q) => $q->whereNull('village_official_assignment_id')
                ->orWhereHas('official', fn ($official) => $official->where('status', 'ACTIVE')->whereDate('started_at', '<=', $date)
                    ->where(fn ($dates) => $dates->whereNull('ended_at')->orWhereDate('ended_at', '>=', $date))))->first() : null;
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

        $payload = [
            'uid' => $source->uid,
            'regency' => strtoupper(($village->district?->regency?->type ?: 'Kabupaten').' '.$village->district?->regency?->name),
            'district' => strtoupper($village->district?->name ?? ''), 'village' => $village->name, 'village_type' => $villageType,
            'office_address' => $profile?->office_address, 'phone' => $profile?->phone, 'email' => $profile?->email, 'website' => $profile?->website,
            // Uploaded full headers remain available only in existing frozen snapshots.
            'logo_path' => $profile?->logo_path, 'letterhead_path' => null,
            'letterhead_height_mm' => $setting?->letterhead_height_mm ?? 35, 'signature_alignment' => $setting?->signature_alignment ?? 'right',
            'signer_name' => $official?->official_name ?? $user?->name ?? '________________',
            'signer_position' => $position ?: $fallbackPosition, 'signer_identifier' => $official?->nip ? 'NIP '.$official->nip : ($official?->niap ? 'NIAP '.$official->niap : null),
            'signature_path' => $signature?->image_path, 'signature_size_mm' => $signature?->size_mm ?? 25,
            'date' => $date ? LocalTime::display($date)->translatedFormat('d F Y') : null,
        ];
        // Keep reference identities automatic; only styling and wording are configurable.
        $payload['header_template'] = $setting?->header_template ?? LetterTemplate::defaults();
        $payload['logo_disk'] = 'public';
        $payload['right_logo_path'] = null;
        $payload['right_logo_disk'] = 'public';
        $regionalPaths = ['province' => $village->district?->regency?->province?->logo_path, 'regency' => $village->district?->regency?->logo_path];
        if (($payload['header_template']['logo_layout'] ?? 'single') === 'dual') {
            $rightSource = $payload['header_template']['right_logo_source'] ?? 'none';
            $payload['right_logo_path'] = match ($rightSource) {
                'custom' => $setting?->template_right_logo_path, 'profile' => $profile?->logo_path,
                'province', 'regency' => $regionalPaths[$rightSource], default => null,
            };
            $payload['right_logo_disk'] = in_array($rightSource, ['custom', 'province', 'regency'], true) ? 'local' : 'public';
        }
        if ($payload['header_template']['logo_source'] === 'custom') {
            $payload['logo_path'] = $setting?->template_logo_path;
            $payload['logo_disk'] = 'local';
        } elseif ($payload['header_template']['logo_source'] === 'none') {
            $payload['logo_path'] = null;
        } elseif (in_array($payload['header_template']['logo_source'], ['province', 'regency'], true)) {
            $payload['logo_path'] = $regionalPaths[$payload['header_template']['logo_source']];
            $payload['logo_disk'] = 'local';
        } elseif (! $payload['logo_path'] && ! empty($regionalPaths['regency'])) {
            $payload['logo_path'] = $regionalPaths['regency'];
            $payload['logo_disk'] = 'local';
        }
        $contentType = app(LetterWorkflow::class)->type($source);
        if (isset(LetterTemplate::types()[$contentType])) {
            $payload['content_template'] = LetterTemplate::resolveContent($setting?->letter_templates[$contentType] ?? LetterTemplate::contentDefaults($contentType), $payload,
                $source instanceof MovementRegistration && $source->movement_type === 'ARRIVAL' ? 'PINDAH DATANG' : 'PINDAH KELUAR');
        }

        return $payload;
    }

    private function withImages(array $payload): array
    {
        $signatureImage = self::image($payload['signature_path'] ?? null);
        $qrCodeImage = null;
        $verificationUrl = null;

        if (! empty($payload['uid'])) {
            try {
                $verificationUrl = route('public-services.verify-letter', ['uid' => $payload['uid']]);
                $qrCodeImage = QrCodeGenerator::pngDataUri($verificationUrl);
                if (! $signatureImage) {
                    $signatureImage = $qrCodeImage;
                }
            } catch (\Throwable) {
                // Ignore route generation errors during testing
            }
        }

        return [
            ...$payload,
            'letterhead_image' => self::image($payload['letterhead_path'] ?? null),
            'logo_image' => self::image($payload['logo_path'] ?? null, $payload['logo_disk'] ?? 'public'),
            'right_logo_image' => self::image($payload['right_logo_path'] ?? null, $payload['right_logo_disk'] ?? 'public'),
            'signature_image' => $signatureImage,
            'qr_code_image' => $qrCodeImage,
            'verification_url' => $verificationUrl,
        ];
    }
}
