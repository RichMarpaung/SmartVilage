<?php

namespace App\Http\Controllers;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\VillageHeadDecision;
use App\Models\VillageRegulation;
use App\Support\PublicServiceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class VerifyLetterController extends Controller
{
    public function __invoke(string $uid, Request $request): View
    {
        $letter = OutgoingLetter::with(['village.district.regency', 'signer', 'resident'])
            ->where('uid', $uid)
            ->first();

        $type = 'OUTGOING';
        $title = 'Surat Resmi Desa';
        $letterCode = null;
        $classificationCode = null;
        $subjectMatter = null;
        $number = '-';
        $date = null;
        $subject = '-';
        $subjectIdentifier = null;
        $village = null;
        $signerName = '-';
        $signerPosition = '-';
        $isSigned = false;
        $signedAt = null;

        if ($letter) {
            $type = $letter->letter_type;
            $catalogItem = PublicServiceCatalog::find((string) $letter->letter_type);
            $title = $catalogItem['name'] ?? ($letter->subject ?: 'Surat Keluar Resmi Desa');
            $letterCode = $catalogItem['letter_code'] ?? ($letter->letter_type ?: null);
            $classificationCode = $letter->classification_code ?: ($catalogItem['classification_code'] ?? null);
            $subjectMatter = $letter->subject;
            $number = $letter->letter_number ?: 'Draft / Belum Diberi Nomor';
            $date = $letter->letter_date ?? $letter->signed_at ?? $letter->created_at;
            $subject = $letter->resident?->full_name ?? $letter->recipient_name ?? '-';
            $subjectIdentifier = $letter->resident?->nik;
            $village = $letter->village;
            $signerName = $letter->signer?->name ?? 'Kepala Desa';
            $signerPosition = 'Kepala Desa / Pejabat Berwenang';
            $isSigned = in_array($letter->status, ['APPROVED', 'SIGNED', 'NUMBERED', 'DISTRIBUTED', 'ARCHIVED'], true);
            $signedAt = $letter->signed_at ?? $letter->approved_at;
        } else {
            // Check birth
            $birth = BirthRegistration::with(['familyCard.village.district.regency', 'childResident', 'submitter'])
                ->where('uid', $uid)
                ->first();

            if ($birth) {
                $type = 'BIRTH';
                $title = 'Surat Keterangan Kelahiran';
                $letterCode = 'SKL';
                $classificationCode = '474.1';
                $number = $birth->letter_number ?: $birth->registration_number;
                $date = $birth->approved_at ?? $birth->created_at;
                $subject = $birth->child_name;
                $village = $birth->familyCard?->village;
                $signerName = 'Kepala Desa';
                $signerPosition = 'Kepala Desa';
                $isSigned = $birth->status === 'APPROVED';
                $signedAt = $birth->approved_at;
            } else {
                // Check death
                $death = DeathRegistration::with(['resident.village.district.regency'])
                    ->where('uid', $uid)
                    ->first();

                if ($death) {
                    $type = 'DEATH';
                    $title = 'Surat Keterangan Kematian';
                    $letterCode = 'SKM';
                    $classificationCode = '474.3';
                    $number = $death->letter_number ?: $death->registration_number;
                    $date = $death->approved_at ?? $death->created_at;
                    $subject = $death->resident?->full_name ?? '-';
                    $subjectIdentifier = $death->resident?->nik;
                    $village = $death->resident?->village;
                    $signerName = 'Kepala Desa';
                    $signerPosition = 'Kepala Desa';
                    $isSigned = $death->status === 'APPROVED';
                    $signedAt = $death->approved_at;
                } else {
                    // Check movement
                    $move = MovementRegistration::with(['originVillage.district.regency', 'destinationVillage'])
                        ->where('uid', $uid)
                        ->first();

                    if ($move) {
                        $type = 'MOVEMENT';
                        $title = $move->movement_type === 'ARRIVAL' ? 'Surat Keterangan Penduduk Datang' : 'Surat Keterangan Pindah Penduduk';
                        $letterCode = 'SKPWNI';
                        $classificationCode = '475';
                        $number = $move->letter_number ?: $move->registration_number;
                        $date = $move->approved_at ?? $move->movement_date;
                        $subject = $move->full_name;
                        $subjectIdentifier = $move->nik;
                        $village = $move->movement_type === 'ARRIVAL' ? $move->destinationVillage : $move->originVillage;
                        $signerName = 'Kepala Desa';
                        $signerPosition = 'Kepala Desa';
                        $isSigned = $move->status === 'APPROVED';
                        $signedAt = $move->reviewed_at;
                    } else {
                        // Check Village Regulation (Perdes)
                        $regulation = VillageRegulation::with(['village.district.regency', 'creator'])
                            ->where('uid', $uid)
                            ->first();

                        if ($regulation) {
                            $type = 'REGULATION';
                            $title = VillageRegulation::TYPES[$regulation->regulation_type] ?? 'Peraturan Desa';
                            $number = $regulation->regulation_number;
                            $date = $regulation->stipulated_at;
                            $subject = $regulation->title;
                            $subjectIdentifier = $regulation->summary ?: 'Lembaran Desa No. '.($regulation->village_gazette_number ?? '-');
                            $village = $regulation->village;
                            $signerName = 'Kepala Desa';
                            $signerPosition = 'Kepala Desa';
                            $isSigned = ! empty($regulation->regulation_number) && ! empty($regulation->stipulated_at);
                            $signedAt = $regulation->stipulated_at;
                        } else {
                            // Check Village Head Decision (Perkades / SK Kades)
                            $decision = VillageHeadDecision::with(['village.district.regency', 'creator'])
                                ->where('uid', $uid)
                                ->first();

                            if ($decision) {
                                $type = 'DECISION';
                                $title = 'Keputusan Kepala Desa (SK)';
                                $number = $decision->decision_number;
                                $date = $decision->decision_at;
                                $subject = $decision->title;
                                $subjectIdentifier = $decision->summary ?: 'Nomor Lapor: '.($decision->reported_number ?? '-');
                                $village = $decision->village;
                                $signerName = 'Kepala Desa';
                                $signerPosition = 'Kepala Desa';
                                $isSigned = ! empty($decision->decision_number) && ! empty($decision->decision_at);
                                $signedAt = $decision->decision_at;
                            } else {
                                abort(404, 'Dokumen surat tidak ditemukan.');
                            }
                        }
                    }
                }
            }
        }

        return view('pages.verify-letter', [
            'uid' => $uid,
            'title' => $title,
            'letterCode' => $letterCode,
            'classificationCode' => $classificationCode,
            'subjectMatter' => $subjectMatter,
            'number' => $number,
            'date' => $date,
            'subject' => $subject,
            'subjectIdentifier' => $subjectIdentifier,
            'village' => $village,
            'signerName' => $signerName,
            'signerPosition' => $signerPosition,
            'isSigned' => $isSigned,
            'signedAt' => $signedAt,
        ]);
    }
}
