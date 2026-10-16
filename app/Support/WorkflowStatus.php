<?php

namespace App\Support;

use Illuminate\Support\Str;

class WorkflowStatus
{
    /**
     * @return array{label: string, tooltip: string, tone: string}
     */
    public static function resolve(
        string $status,
        string $context = 'generic',
        ?string $label = null,
        ?string $tooltip = null,
        ?string $assignee = null,
    ): array {
        $status = Str::upper($status);
        $context = Str::lower($context);
        $meta = self::contexts()[$context][$status] ?? self::generic($status);

        $resolvedTooltip = $tooltip ?? $meta['tooltip'];
        if ($assignee && str_contains($resolvedTooltip, ':assignee')) {
            $resolvedTooltip = str_replace(':assignee', $assignee, $resolvedTooltip);
        } else {
            $resolvedTooltip = str_replace(':assignee', 'petugas yang ditugaskan', $resolvedTooltip);
        }

        return [
            'label' => $label ?: $meta['label'],
            'tooltip' => $resolvedTooltip,
            'tone' => $meta['tone'],
        ];
    }

    /**
     * @return array<string, array<string, array{label: string, tooltip: string, tone: string}>>
     */
    private static function contexts(): array
    {
        $service = [
            'DRAFT' => self::item('Draft', 'Lengkapi draft sebelum mengajukan verifikasi.', 'stone'),
            'SIGNED' => self::item('Menunggu Penomoran', 'Sudah ditandatangani. Menunggu nomor surat sebelum diterbitkan.', 'sky'),
            'PENDING' => self::item('Menunggu Verifikasi', 'Menunggu verifikasi oleh petugas pelayanan desa.', 'amber'),
            'VERIFIED' => self::item('Menunggu Tanda Tangan', 'Verifikasi selesai. Menunggu tindakan penandatangan yang ditugaskan.', 'sky'),
            'APPROVED' => self::item('Diterbitkan', 'Surat telah selesai diproses dan siap dicetak.', 'emerald'),
            'REJECTED' => self::item('Perlu Perbaikan', 'Menunggu perbaikan data oleh pemohon atau petugas pengaju.', 'rose'),
        ];

        return [
            'complaint' => [
                'DRAFT' => self::item('Draf', 'Pengaduan belum diajukan.', 'stone'),
                'SUBMITTED' => self::item('Diajukan', 'Menunggu verifikasi pengaduan normal.', 'amber'),
                'REVISION_REQUIRED' => self::item('Perlu Perbaikan', 'Pelapor perlu memperbaiki data pengaduan.', 'rose'),
                'VERIFIED' => self::item('Terverifikasi', 'Pengaduan sudah diverifikasi dan menunggu penugasan.', 'sky'),
                'ASSIGNED' => self::item('Ditugaskan', 'Pengaduan sudah diteruskan ke penerima sesuai tugasnya.', 'sky'),
                'IN_PROGRESS' => self::item('Ditindaklanjuti', 'Penerima sedang menangani pengaduan.', 'sky'),
                'RESOLVED' => self::item('Diselesaikan', 'Semua tugas penerima selesai, menunggu penutupan pengaduan.', 'emerald'),
                'CLOSED' => self::item('Ditutup', 'Pengaduan selesai dan sudah ditutup.', 'emerald'),
                'REOPENED' => self::item('Dibuka Kembali', 'Pengaduan perlu ditindaklanjuti kembali oleh penerima.', 'amber'),
                'REJECTED' => self::item('Ditolak', 'Pengaduan ditolak berdasarkan catatan pemeriksa.', 'rose'),
                'CANCELLED' => self::item('Dibatalkan', 'Pengajuan pengaduan sudah dibatalkan.', 'stone'),
            ],
            'public_service' => $service,
            'population_letter' => $service,
            'population_change' => [
                'PENDING' => self::item('Menunggu Verifikasi', 'Menunggu verifikasi perubahan data oleh Kasi Pemerintahan.', 'amber'),
                'APPROVED' => self::item('Disetujui', 'Perubahan data telah disetujui oleh Kasi Pemerintahan.', 'emerald'),
                'REJECTED' => self::item('Ditolak', 'Perubahan data ditolak. Lihat catatan pemeriksa untuk perbaikan.', 'rose'),
            ],
            'resident_verification' => [
                'PENDING' => self::item('Menunggu Verifikasi', 'Menunggu verifikasi data penduduk oleh Kasi Pemerintahan.', 'amber'),
                'VERIFIED' => self::item('Terverifikasi', 'Data penduduk telah diverifikasi oleh petugas berwenang.', 'emerald'),
                'REJECTED' => self::item('Ditolak', 'Data penduduk ditolak dan perlu diperbaiki oleh operator desa.', 'rose'),
            ],
            'family_card_verification' => [
                'PENDING' => self::item('Menunggu Verifikasi', 'Menunggu verifikasi anggota atau dokumen Kartu Keluarga oleh Kasi Pemerintahan.', 'amber'),
                'VERIFIED' => self::item('Terverifikasi', 'Anggota atau dokumen Kartu Keluarga telah diverifikasi.', 'emerald'),
                'ACTIVE' => self::item('Aktif', 'Kartu Keluarga aktif dan dapat digunakan dalam layanan.', 'emerald'),
                'INACTIVE' => self::item('Tidak aktif', 'Kartu Keluarga tidak aktif.', 'stone'),
            ],
            'family_decile_verification' => [
                'PENDING' => self::item('Menunggu Verifikasi', 'Menunggu verifikasi desil oleh Kasi Pemerintahan atau petugas verifikasi desa yang berwenang. Pemeriksa harus berbeda dari pencatat.', 'amber'),
                'VERIFIED' => self::item('Terverifikasi', 'Catatan desil telah diperiksa oleh petugas berwenang dan dapat menjadi acuan keluarga.', 'emerald'),
                'REJECTED' => self::item('Ditolak', 'Catatan desil ditolak. Lihat alasan pemeriksaan pada detail catatan.', 'rose'),
                'VOID' => self::item('Dibatalkan', 'Catatan desil dibatalkan dan tidak digunakan sebagai acuan keluarga. Lihat alasan pembatalan pada detail catatan.', 'stone'),
            ],
            'special_population' => [
                'PENDING' => self::item('Menunggu Verifikasi', 'Menunggu verifikasi data khusus oleh Kasi Pemerintahan.', 'amber'),
                'VERIFIED' => self::item('Menunggu Penetapan', 'Verifikasi selesai. Menunggu penetapan oleh Kepala Desa.', 'sky'),
                'APPROVED' => self::item('Ditetapkan', 'Data khusus telah ditetapkan oleh Kepala Desa.', 'emerald'),
                'REJECTED' => self::item('Ditolak', 'Data khusus ditolak. Lihat catatan pemeriksa untuk perbaikan.', 'rose'),
            ],
            'document_application' => [
                'DRAFT' => self::item('Draft Lokal', 'Pengajuan masih dicatat dan disiapkan di desa.', 'stone'),
                'DOCUMENTS_INCOMPLETE' => self::item('Dokumen Belum Lengkap', 'Pemohon perlu melengkapi persyaratan yang dicatat petugas.', 'rose'),
                'DOCUMENTS_COMPLETE' => self::item('Siap Diserahkan Manual', 'Berkas lengkap dan siap diserahkan melalui prosedur manual.', 'sky'),
                'SENT_TO_DUKCAPIL' => self::item('Diserahkan Manual', 'Petugas telah mencatat penyerahan manual berdasarkan nomor bukti/referensi.', 'amber'),
                'IN_PROCESS' => self::item('Diproses Berdasarkan Konfirmasi', 'Status dicatat manual dari informasi atau bukti yang diterima petugas.', 'amber'),
                'COMPLETED' => self::item('Dokumen Selesai', 'Petugas mencatat bahwa proses eksternal telah selesai berdasarkan bukti manual.', 'emerald'),
                'DOCUMENT_RECEIVED' => self::item('Dokumen Diterima', 'Serah terima dokumen kepada pemohon telah dicatat.', 'emerald'),
            ],
            'outgoing_letter' => [
                'DRAFT' => self::item('Draft', 'Draft masih disusun oleh pembuat surat.', 'stone'),
                'IN_PRECHECK' => self::item('Menunggu Verifikasi', 'Menunggu pemeriksa tahap pertama sesuai alur surat.', 'amber'),
                'IN_REVIEW' => self::item('Verifikasi Lanjutan', 'Menunggu pemeriksa tahap berikutnya sesuai alur surat.', 'amber'),
                'PENDING_APPROVAL' => self::item('Menunggu Tanda Tangan', 'Menunggu persetujuan dan tanda tangan oleh :assignee.', 'sky'),
                'REVISION_REQUIRED' => self::item('Perlu Perbaikan', 'Menunggu perbaikan draft oleh pembuat surat.', 'rose'),
                'APPROVED' => self::item('Menunggu Tanda Tangan', 'Surat disetujui dan menunggu penandatanganan oleh :assignee.', 'sky'),
                'SIGNED' => self::item('Ditandatangani', 'Surat telah ditandatangani dan menunggu penomoran oleh Kaur Tata Usaha.', 'sky'),
                'NUMBERED' => self::item('Diterbitkan / Bernomor', 'Surat siap dicetak dan didistribusikan oleh petugas administrasi desa.', 'sky'),
                'DISTRIBUTED' => self::item('Terdistribusi', 'Surat telah didistribusikan dan menunggu pengarsipan oleh petugas administrasi desa.', 'emerald'),
                'ARCHIVED' => self::item('Diarsipkan', 'Seluruh proses surat keluar telah selesai dan surat sudah diarsipkan.', 'emerald'),
            ],
            'incoming_letter' => [
                'RECEIVED' => self::item('Diterima', 'Menunggu registrasi dan nomor agenda oleh petugas administrasi desa.', 'amber'),
                'REGISTERED' => self::item('Teregistrasi', 'Surat sudah diregistrasi dan menunggu arahan atau disposisi pimpinan desa.', 'sky'),
                'DISPOSITIONED' => self::item('Didisposisikan', 'Menunggu tindak lanjut dari penerima disposisi.', 'sky'),
                'IN_PROGRESS' => self::item('Sedang Diproses', 'Surat sedang ditindaklanjuti oleh penerima disposisi.', 'amber'),
                'COMPLETED' => self::item('Selesai', 'Tindak lanjut surat masuk telah diselesaikan.', 'emerald'),
                'ARCHIVED' => self::item('Diarsipkan', 'Surat masuk telah selesai dan disimpan dalam arsip digital.', 'emerald'),
            ],
            'disposition' => [
                'PENDING' => self::item('Belum Dibaca', 'Menunggu dibaca dan ditindaklanjuti oleh :assignee.', 'amber'),
                'READ' => self::item('Sudah Dibaca', 'Disposisi sudah dibaca dan menunggu diproses oleh :assignee.', 'sky'),
                'IN_PROGRESS' => self::item('Sedang Diproses', 'Disposisi sedang ditindaklanjuti oleh :assignee.', 'amber'),
                'COMPLETED' => self::item('Selesai', 'Penerima disposisi telah menyelesaikan tindak lanjut.', 'emerald'),
                'FORWARDED' => self::item('Diteruskan', 'Disposisi telah diteruskan kepada penerima berikutnya.', 'sky'),
            ],
            'archive' => [
                'ACTIVE' => self::item('Aktif', 'Arsip aktif dan tersedia sesuai tingkat aksesnya.', 'emerald'),
                'ARCHIVED' => self::item('Diarsipkan', 'Arsip telah memasuki tahap penyimpanan permanen.', 'stone'),
                'DESTRUCTION_PROPOSED' => self::item('Usulan Pemusnahan', 'Menunggu keputusan retensi oleh pejabat pengelola arsip.', 'amber'),
            ],
            'ocr' => [
                'NOT_REQUESTED' => self::item('Belum Dijalankan', 'OCR belum diminta untuk versi dokumen ini.', 'stone'),
                'PENDING' => self::item('Dalam Antrean', 'Menunggu diproses oleh layanan OCR.', 'amber'),
                'PROCESSING' => self::item('Sedang Diproses', 'Dokumen sedang dibaca oleh layanan OCR.', 'sky'),
                'REVIEW_REQUIRED' => self::item('Perlu Diperiksa', 'Menunggu pemeriksaan dan konfirmasi hasil OCR oleh Kaur Tata Usaha atau Sekretaris Desa.', 'amber'),
                'CONFIRMED' => self::item('Terkonfirmasi', 'Hasil OCR telah diperiksa dan dapat digunakan untuk pencarian.', 'emerald'),
                'FAILED' => self::item('Gagal', 'Pemrosesan OCR gagal. Operator Desa, Kaur Tata Usaha, atau Sekretaris Desa dapat memeriksa kesalahan dan mengulang proses.', 'rose'),
                'CANCELLED' => self::item('Dibatalkan', 'Pekerjaan OCR duplikat dibatalkan otomatis. Gunakan pekerjaan OCR terbaru untuk melanjutkan.', 'stone'),
            ],
            'announcement' => [
                'DRAFT' => self::item('Draft', 'Pengumuman masih disusun oleh pembuat.', 'stone'),
                'IN_REVIEW' => self::item('Dalam Review', 'Menunggu review oleh Sekretaris Desa.', 'amber'),
                'REVISION_REQUIRED' => self::item('Perlu Perbaikan', 'Menunggu perbaikan oleh pembuat pengumuman.', 'rose'),
                'READY_TO_PUBLISH' => self::item('Siap Dipublikasikan', 'Menunggu publikasi oleh Kepala Desa atau Sekretaris Desa.', 'sky'),
                'SCHEDULED' => self::item('Terjadwal', 'Menunggu waktu publikasi otomatis sesuai jadwal.', 'sky'),
                'PUBLISHED' => self::item('Tayang', 'Pengumuman sedang dipublikasikan kepada audiens tujuan.', 'emerald'),
                'EXPIRED' => self::item('Berakhir', 'Masa tayang pengumuman telah berakhir.', 'stone'),
                'RETRACTED' => self::item('Dicabut', 'Pengumuman telah dicabut oleh pejabat berwenang.', 'rose'),
            ],
            'agenda' => [
                'DRAFT' => self::item('Draft', 'Agenda masih disusun oleh petugas pengelola.', 'stone'),
                'SCHEDULED' => self::item('Terjadwal', 'Menunggu waktu pelaksanaan oleh penanggung jawab agenda.', 'sky'),
                'IN_PROGRESS' => self::item('Berlangsung', 'Agenda sedang dilaksanakan oleh penanggung jawab.', 'amber'),
                'COMPLETED' => self::item('Selesai', 'Agenda telah selesai dan hasil kegiatan sudah dicatat.', 'emerald'),
                'CANCELLED' => self::item('Dibatalkan', 'Agenda dibatalkan. Lihat alasan pembatalan pada detail.', 'rose'),
            ],
            'login_audit' => [
                'SUCCESS' => self::item('Berhasil', 'Proses login berhasil dan dicatat dalam audit.', 'emerald'),
                'FAILED' => self::item('Gagal', 'Proses login gagal. Lihat alasan kegagalan pada detail audit.', 'rose'),
            ],
        ];
    }

    /**
     * @return array{label: string, tooltip: string, tone: string}
     */
    private static function generic(string $status): array
    {
        return self::item(
            Str::of($status)->replace('_', ' ')->headline()->toString(),
            'Status proses saat ini: '.Str::of($status)->replace('_', ' ')->lower()->toString().'.',
            match (true) {
                str_contains($status, 'PENDING'), str_contains($status, 'WAITING'), str_contains($status, 'REVIEW') => 'amber',
                str_contains($status, 'APPROVED'), str_contains($status, 'VERIFIED'), str_contains($status, 'COMPLETED'), str_contains($status, 'SUCCESS') => 'emerald',
                str_contains($status, 'REJECTED'), str_contains($status, 'FAILED'), str_contains($status, 'CANCELLED') => 'rose',
                default => 'stone',
            },
        );
    }

    /**
     * @return array{label: string, tooltip: string, tone: string}
     */
    private static function item(string $label, string $tooltip, string $tone): array
    {
        return compact('label', 'tooltip', 'tone');
    }
}
