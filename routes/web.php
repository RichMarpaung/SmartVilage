<?php

use App\Actions\AuthenticatePortalUser;
use App\Actions\RevokeUserSessions;
use App\Http\Controllers\AdministrationReportController;
use App\Http\Controllers\CitizenLandParcelController;
use App\Http\Controllers\ComplaintReportController;
use App\Http\Controllers\DownloadFamilyImportTemplateController;
use App\Http\Controllers\DownloadVillageImportTemplateController;
use App\Http\Controllers\DownloadReportExportController;
use App\Http\Controllers\AgricultureReportController;
use App\Http\Controllers\FisheryReportController;
use App\Http\Controllers\PopulationReportController;
use App\Http\Controllers\PortalPageController;
use App\Http\Controllers\PrintAdministrativeRegionsController;
use App\Http\Controllers\PrintBirthLetterController;
use App\Http\Controllers\PrintBumdesReportController;
use App\Http\Controllers\PrintDeathLetterController;
use App\Http\Controllers\PrintExecutiveSummaryController;
use App\Http\Controllers\PrintFamilyProfileController;
use App\Http\Controllers\PrintGeneralAdministrationBookController;
use App\Http\Controllers\PrintMovementLetterController;
use App\Http\Controllers\PrintOutgoingLetterController;
use App\Http\Controllers\PrintPopulationAdministrationBookController;
use App\Http\Controllers\PrintVillageAssetLabelController;
use App\Http\Controllers\PrintVillageAssetRegisterController;
use App\Http\Controllers\PrintVillageCashLandBookController;
use App\Http\Controllers\PrintVillageFinanceReportController;
use App\Http\Controllers\ShowVillageFinanceSpjController;
use App\Http\Controllers\PrintVillageHeadDecisionBookController;
use App\Http\Controllers\PrintVillageInventoryBookController;
use App\Http\Controllers\PrintVillageLandBookController;
use App\Http\Controllers\PrintVillageOfficialBookController;
use App\Http\Controllers\PrintVillageProfileController;
use App\Http\Controllers\PrintVillageRegisterBookController;
use App\Http\Controllers\PrintVillageRegulationBookController;
use App\Http\Controllers\ShowCitizenRegistrationKtpController;
use App\Http\Controllers\ShowComplaintAttachmentController;
use App\Http\Controllers\ShowDigitalArchiveVersionController;
use App\Http\Controllers\ShowFamilyCardDocumentController;
use App\Http\Controllers\ShowFamilyDecileEvidenceController;
use App\Http\Controllers\ShowIncomingLetterAttachmentController;
use App\Http\Controllers\ShowOutgoingLetterVersionController;
use App\Http\Controllers\ShowPopulationChangePhotoController;
use App\Http\Controllers\ShowPopulationExternalVerificationEvidenceController;
use App\Http\Controllers\ShowResidentDocumentVersionController;
use App\Http\Controllers\ShowResidentPhotoController;
use App\Http\Controllers\ShowVillageOfficialDocumentController;
use App\Http\Controllers\ShowVillageOfficialPhotoController;
use App\Http\Controllers\ShowSocialAssistanceDecisionDocumentController;
use App\Http\Controllers\ShowSocialAssistanceEvidenceController;
use App\Http\Controllers\ShowTourismMediumController;
use App\Http\Controllers\ShowVillageLandLegalityDocumentController;
use App\Http\Controllers\ShowVillageLandSurveyMediumController;
use App\Http\Controllers\ShowVillageRevenuePaymentProofController;
use App\Http\Controllers\ShowVillageTaxObjectMediumController;
use App\Http\Controllers\SocialAssistanceReportController;
use App\Http\Controllers\StuntingEvidenceController;
use App\Http\Controllers\StuntingReportController;
use App\Http\Controllers\TourismReportController;
use App\Http\Controllers\UmkmReportController;
use App\Http\Controllers\VillageLandMapController;
use App\Http\Controllers\VillageLandReportController;
use App\Http\Controllers\VillageTaxMapController;
use App\Http\Controllers\VillageTaxReportController;
use App\Http\Controllers\VoterDataReportController;
use App\Support\LoginCaptcha;
use App\Support\PortalPages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

Route::get('/', function (AuthenticatePortalUser $authenticate) {
    if (session()->has('smart_village_role')) {
        return redirect()->route('dashboard');
    }

    $user = Auth::user();

    if ($user && $user->is_active && ($resolved = $authenticate->resolvePortal($user->loadMissing('roles'))) !== null) {
        [$roleCode, $portal] = $resolved;

        session([
            'smart_village_role' => $portal,
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->displayName(),
            'smart_village_user_email' => $user->email,
        ]);

        return redirect()->route('dashboard');
    }

    return view('pages.home');
})->name('home');

Route::post('/login', function (Request $request, AuthenticatePortalUser $authenticate, LoginCaptcha $captcha) {
    $credentials = $request->validate([
        'login' => ['required', 'string', 'min:3'],
        'password' => ['required', 'string'],
        'captcha' => ['required', 'string'],
    ], [
        'captcha.required' => 'Kode captcha wajib diisi.',
    ]);

    if (! $captcha->verify($credentials['captcha'])) {
        throw ValidationException::withMessages([
            'captcha' => 'Kode captcha tidak sesuai.',
        ]);
    }

    [$user, $roleCode, $portal] = $authenticate->handle($credentials['login'], $credentials['password']);

    Auth::login($user, $request->boolean('remember'));
    $request->session()->regenerate();
    $user->forceFill(['last_login_at' => now()])->save();

        session([
            'smart_village_role' => $portal,
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->displayName(),
            'smart_village_user_email' => $user->email,
        ]);

    return redirect()->route('dashboard');
})->name('login.submit');
Route::get('/pendaftaran-masyarakat/status/{token}', function (string $token) {
    abort_unless(preg_match('/^[A-Za-z0-9]{64}$/', $token), 404);

    return view('pages.citizen-registration-status', compact('token'));
})->middleware('private-response')->name('citizen-registration.status');

Route::get('/layanan/verifikasi/{uid}', \App\Http\Controllers\VerifyLetterController::class)->name('public-services.verify-letter');
Route::get('/etalase-umkm', \App\Http\Controllers\UmkmStorefrontController::class)->name('umkm.storefront');
Route::get('/etalase-bumdes', \App\Http\Controllers\BumdesShowcaseController::class)->name('bumdes.showcase');
Route::get('/wisata-desa', \App\Http\Controllers\TourismShowcaseController::class)->name('tourism.showcase');
Route::get('/wisata-desa/foto/{uid}', \App\Http\Controllers\PublicTourismMediumController::class)->name('tourism.public-media.show');
Route::get('/umkm/media/{type}/{uid}', \App\Http\Controllers\ShowUmkmMediaController::class)->name('umkm.media.show');
Route::middleware(['auth', 'active-user', 'private-response'])->group(function (): void {
    Route::get('/pendaftaran-masyarakat/ktp/{uid}', ShowCitizenRegistrationKtpController::class)->name('citizen-registration.ktp');
    Route::get('/masyarakat/politik-adat/kader/{uid}/sk', \App\Http\Controllers\ShowPoliticalCadreDocumentController::class)->name('politics-cadres.sk-document');
    Route::get('/masyarakat/politik-adat/laporan/cetak', [\App\Http\Controllers\PoliticsAndCustomsReportController::class, 'print'])->name('politics-customs.report.print');
    Route::get('/masyarakat/politik-adat/laporan/unduh', [\App\Http\Controllers\PoliticsAndCustomsReportController::class, 'download'])->name('politics-customs.report.download');
    Route::get('/jdih/dokumen/{uid}', \App\Http\Controllers\ShowJdihDocumentController::class)->name('jdih.document.show');
    Route::view('/password/change', 'pages.change-password')->name('password.change');
    Route::put('/password/change', function (Request $request, RevokeUserSessions $sessions) {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        $user = $request->user();
        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        $sessions->handle($user, $request->session()->getId());
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Password berhasil diperbarui.');
    })->name('password.update');

    Route::get('/dashboard', [PortalPageController::class, 'index'])->name('dashboard');

    // Setiap halaman modul memiliki route sendiri (mis. /pengaduan/dashboard).
    foreach (PortalPages::routes() as $portalPage => $portalPath) {
        if ($portalPage === 'dashboard') {
            continue;
        }

        Route::get('/'.$portalPath, [PortalPageController::class, 'show'])
            ->defaults('portalPage', $portalPage)
            ->name('portal.'.$portalPage);
    }
    Route::get('/warga/services', fn () => redirect()->to(PortalPages::url('citizen_services')));
    Route::get('/warga/status-pengajuan', fn () => redirect()->to(PortalPages::url('citizen_services')));
    Route::get('/kependudukan/kelahiran/{uid}/surat', PrintBirthLetterController::class)->name('birth-registrations.print');
    Route::get('/kependudukan/kematian/{uid}/surat', PrintDeathLetterController::class)->name('death-registrations.print');
    Route::get('/kependudukan/pindah-datang/{uid}/surat', PrintMovementLetterController::class)->name('movement-registrations.print');
    Route::get('/kependudukan/data-pemilih/cetak', [VoterDataReportController::class, 'print'])->name('voter-data.print');
    Route::get('/kependudukan/data-pemilih/unduh', [VoterDataReportController::class, 'download'])->name('voter-data.download');
    Route::get('/kependudukan/kartu-keluarga/unduh-template-impor', DownloadFamilyImportTemplateController::class)->name('family-cards.import-template');
    Route::get('/kependudukan/kartu-keluarga/{uid}/cetak-profil', PrintFamilyProfileController::class)->name('family-cards.print-profile');
    Route::get('/kependudukan/penduduk/{uid}/cetak-profil', \App\Http\Controllers\PrintResidentProfileController::class)->name('residents.print-profile');
    Route::get('/kependudukan/kartu-keluarga/dokumen/{uid}', ShowFamilyCardDocumentController::class)->name('family-cards.documents.show');
    Route::get('/kependudukan/kartu-keluarga/desil/{uid}/bukti', ShowFamilyDecileEvidenceController::class)->name('family-deciles.evidence');
    Route::get('/kependudukan/penduduk/{uid}/foto', ShowResidentPhotoController::class)->name('residents.photo');
    Route::get('/kependudukan/dokumen/versi/{uid}', ShowResidentDocumentVersionController::class)->name('resident-document-versions.show');
    Route::get('/kependudukan/perubahan/{uid}/foto-usulan', ShowPopulationChangePhotoController::class)->name('population-changes.photo');
    Route::get('/kependudukan/verifikasi-eksternal/{uid}/bukti', ShowPopulationExternalVerificationEvidenceController::class)->name('population-external-verifications.evidence');
    Route::get('/kependudukan/laporan/cetak', [PopulationReportController::class, 'print'])->name('population-reports.print');
    Route::get('/kependudukan/laporan/unduh', [PopulationReportController::class, 'download'])->name('population-reports.download');
    Route::get('/kependudukan/buku-administrasi-penduduk/{book}/cetak', PrintPopulationAdministrationBookController::class)->name('population-administration-books.print');
    Route::get('/laporan/ekspor/{uid}/unduh', DownloadReportExportController::class)->name('report-exports.download');
    Route::get('/administrasi-desa/surat-masuk/lampiran/{uid}', ShowIncomingLetterAttachmentController::class)->name('incoming-letter-attachments.show');
    Route::get('/administrasi-desa/lembaga-desa/cetak', [\App\Http\Controllers\PrintVillageOrganizationController::class, 'printAll'])->name('village-organizations.print-all');
    Route::get('/administrasi-desa/lembaga-desa/{uid}/cetak', [\App\Http\Controllers\PrintVillageOrganizationController::class, 'printProfile'])->name('village-organizations.print');
    Route::get('/administrasi-desa/lembaga-desa/{uid}/logo', \App\Http\Controllers\ShowVillageOrganizationLogoController::class)->name('village-organizations.logo');
    Route::get('/administrasi-desa/lembaga-desa/{uid}/akta', \App\Http\Controllers\ShowVillageOrganizationDeedController::class)->name('village-organizations.deed');
    Route::get('/masyarakat/lembaga-pendidikan/{uid}/dokumen', \App\Http\Controllers\ShowVillageEducationDocumentController::class)->name('village-education.document');
    Route::get('/masyarakat/anak-tidak-sekolah/laporan/cetak', [\App\Http\Controllers\OutOfSchoolChildrenReportController::class, 'print'])->name('ats.report.print');
    Route::get('/masyarakat/anak-tidak-sekolah/laporan/unduh', [\App\Http\Controllers\OutOfSchoolChildrenReportController::class, 'download'])->name('ats.report.download');
    Route::get('/administrasi-desa/aparat/{uid}/cv', \App\Http\Controllers\PrintVillageOfficialCvController::class)->name('village-officials.cv');
    Route::get('/administrasi-desa/peraturan/cetak', PrintVillageRegulationBookController::class)->name('village-regulations.print');
    Route::get('/administrasi-desa/buku-administrasi-umum/{book}/cetak', PrintGeneralAdministrationBookController::class)->name('general-administration-books.print');
    Route::get('/buku-desa/register/{book}/cetak', PrintVillageRegisterBookController::class)->name('village-register-books.print');
    Route::get('/buku-desa/register/catatan/{uid}/dokumen', \App\Http\Controllers\ShowVillageRegisterEntryDocumentController::class)->name('village-register-entries.document');
    Route::get('/administrasi-desa/keputusan-kepala-desa/cetak', PrintVillageHeadDecisionBookController::class)->name('village-head-decisions.print');
    Route::get('/administrasi-desa/aparat-pemerintah-desa/unduh-template-impor', [DownloadVillageImportTemplateController::class, 'officials'])->name('village-officials.import-template');
    Route::get('/administrasi-desa/aparat-pemerintah-desa/cetak', PrintVillageOfficialBookController::class)->name('village-officials.print');
    Route::get('/administrasi-desa/aparat-pemerintah-desa/{uid}/foto', ShowVillageOfficialPhotoController::class)->name('village-officials.photo');
    Route::get('/administrasi-desa/aparat-pemerintah-desa/{uid}/dokumen-sk/{type}', ShowVillageOfficialDocumentController::class)->whereIn('type', ['appointment', 'dismissal'])->name('village-officials.sk-document');
    Route::get('/administrasi-desa/profil/unduh-template-impor', [DownloadVillageImportTemplateController::class, 'profile'])->name('village-profile.import-template');
    Route::get('/administrasi-desa/profil/{village:uid}/cetak', PrintVillageProfileController::class)->name('village-profile.print');
    Route::get('/administrasi-desa/wilayah/unduh-template-impor', [DownloadVillageImportTemplateController::class, 'regions'])->name('administrative-regions.import-template');
    Route::get('/administrasi-desa/wilayah/{village:uid}/cetak', PrintAdministrativeRegionsController::class)->name('administrative-regions.print');
    Route::get('/keuangan-desa/inventaris-kekayaan/cetak', PrintVillageInventoryBookController::class)->name('village-inventories.print');
    Route::get('/keuangan-desa/aset/cetak', PrintVillageAssetRegisterController::class)->name('village-assets.print');
    Route::get('/keuangan-desa/aset/{uid}/label', PrintVillageAssetLabelController::class)->name('village-assets.label');
    Route::get('/keuangan-desa/tanah-kas-desa/cetak', PrintVillageCashLandBookController::class)->name('village-cash-lands.print');
    Route::get('/keuangan-desa/laporan/{report}/cetak', PrintVillageFinanceReportController::class)->name('village-finance.print');
    Route::get('/keuangan-desa/laporan/{report}/unduh', [PrintVillageFinanceReportController::class, 'download'])->name('village-finance.download');
    Route::get('/keuangan-desa/transaksi/{uid}/spj', ShowVillageFinanceSpjController::class)->name('village-finance.spj.show');
    Route::get('/bumdes/laporan/cetak', PrintBumdesReportController::class)->name('bumdes.report.print');
    Route::get('/bumdes/laporan/unduh', [PrintBumdesReportController::class, 'download'])->name('bumdes.report.download');
    Route::get('/umkm/laporan/cetak', [UmkmReportController::class, 'print'])->name('umkm.report.print');
    Route::get('/umkm/laporan/unduh', [UmkmReportController::class, 'download'])->name('umkm.report.download');
    Route::get('/pertanian/laporan/cetak', [AgricultureReportController::class, 'print'])->name('agriculture.report.print');
    Route::get('/pertanian/laporan/unduh', [AgricultureReportController::class, 'download'])->name('agriculture.report.download');
    Route::get('/pertanian/bantuan/dokumen/{uid}/{type}', \App\Http\Controllers\ShowAgricultureApplicationDocumentController::class)->name('agriculture.assistance-documents.show');
    Route::get('/perikanan/laporan/cetak', [FisheryReportController::class, 'print'])->name('fishery.report.print');
    Route::get('/perikanan/laporan/unduh', [FisheryReportController::class, 'download'])->name('fishery.report.download');
    Route::get('/pariwisata/foto/{uid}', ShowTourismMediumController::class)->name('tourism.media.show');
    Route::get('/pariwisata/sampul/{uid}', \App\Http\Controllers\ShowTourismCoverController::class)->name('tourism.cover.show');
    Route::get('/pariwisata/fasilitas-dokumen/{uid}', \App\Http\Controllers\ShowTourismFacilityDocumentController::class)->name('tourism.facility-document.show');
    Route::get('/pariwisata/laporan/cetak', [TourismReportController::class, 'print'])->name('tourism.report.print');
    Route::get('/pariwisata/laporan/unduh', [TourismReportController::class, 'download'])->name('tourism.report.download');
    Route::get('/stunting/laporan/{format}', StuntingReportController::class)->name('stunting.report');
    Route::get('/stunting/bukti/{uid}', StuntingEvidenceController::class)->name('stunting.evidence');
    Route::get('/administrasi-desa/buku-tanah/cetak', PrintVillageLandBookController::class)->name('village-lands.print');
    Route::get('/administrasi-desa/persil/peta', VillageLandMapController::class)->name('village-lands.map');
    Route::get('/administrasi-desa/persil/laporan', VillageLandReportController::class)->name('village-lands.report');
    Route::get('/administrasi-desa/persil/media-survei/{uid}', ShowVillageLandSurveyMediumController::class)->name('village-lands.survey-media.show');
    Route::get('/administrasi-desa/persil/dokumen-kepemilikan/{uid}', ShowVillageLandLegalityDocumentController::class)->name('village-lands.legality-document.show');
    Route::get('/portal-warga/persil', CitizenLandParcelController::class)->name('citizen.land-parcels');
    Route::get('/administrasi-desa/surat-keluar/{uid}/cetak', PrintOutgoingLetterController::class)->name('outgoing-letters.print');
    Route::get('/administrasi-desa/surat-keluar/versi/{uid}', ShowOutgoingLetterVersionController::class)->name('outgoing-letter-versions.show');
    Route::get('/administrasi-desa/arsip/versi/{uid}', ShowDigitalArchiveVersionController::class)->name('digital-archive-versions.show');
    Route::get('/administrasi-desa/pajak-retribusi/pembayaran/{uid}/bukti', ShowVillageRevenuePaymentProofController::class)->name('village-revenue-payment.proof');
    Route::get('/administrasi-desa/pajak-retribusi/objek/{uid}/foto', ShowVillageTaxObjectMediumController::class)->name('village-tax-object.medium');
    Route::get('/administrasi-desa/pajak-retribusi/peta', VillageTaxMapController::class)->name('village-tax.map');
    Route::get('/administrasi-desa/pajak-retribusi/laporan/{report}', VillageTaxReportController::class)->name('village-tax.report');
    Route::get('/administrasi-desa/laporan/cetak', [AdministrationReportController::class, 'print'])->name('administration-reports.print');
    Route::get('/administrasi-desa/laporan/unduh', [AdministrationReportController::class, 'download'])->name('administration-reports.download');
    Route::get('/bantuan-sosial/laporan/cetak', [SocialAssistanceReportController::class, 'print'])->name('social-assistance.reports.print');
    Route::get('/bantuan-sosial/laporan/unduh', [SocialAssistanceReportController::class, 'csv'])->name('social-assistance.reports.csv');
    Route::get('/bantuan-sosial/pengajuan/{uid}/keputusan', ShowSocialAssistanceDecisionDocumentController::class)->name('social-assistance.applications.decision');
    Route::get('/bantuan-sosial/penyaluran/{uid}/bukti', ShowSocialAssistanceEvidenceController::class)->name('social-assistance.distributions.evidence');
    Route::get('/pengaduan/lampiran/{uid}', ShowComplaintAttachmentController::class)->name('complaints.attachments.show');
    Route::get('/pengaduan/laporan/cetak', [ComplaintReportController::class, 'print'])->name('complaints.reports.print');
    Route::get('/pengaduan/laporan/unduh', [ComplaintReportController::class, 'csv'])->name('complaints.reports.csv');
    Route::get('/eksekutif/laporan/cetak', PrintExecutiveSummaryController::class)->name('executive-summary.print');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');
});
