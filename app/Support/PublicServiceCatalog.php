<?php

namespace App\Support;

class PublicServiceCatalog
{
    public const CATEGORIES = [
        'all' => 'Semua Layanan',
        'keterangan' => 'Surat Keterangan',
        'pengantar' => 'Surat Pengantar',
        'nikah' => 'Formulir Nikah (N1–N6)',
        'pernyataan' => 'Surat Pernyataan',
        'kuasa' => 'Surat Kuasa',
        'rekomendasi' => 'Rekomendasi & Izin',
        'perjanjian' => 'Perjanjian & Kesepakatan',
    ];

    /**
     * Pemetaan kode jenis surat (singkatan resmi) dan kode klasifikasi arsip
     * berdasarkan Permendagri Nomor 83 Tahun 2022.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const LETTER_CODE_META = [
        'DOMICILE' => ['SKD', '400.12.2.1'],
        'SKTM' => ['SKTM', '400.9.10.2'],
        'BUSINESS' => ['SKU', '500.3.3.1'],
        'INCOME' => ['SKPH', '400.9.10.2'],
        'UNMARRIED' => ['SKBM', '400.12.3.2'],
        'DEATH_CERT' => ['SKK', '400.12.3.1'],
        'HEIR' => ['SKAW', '100.3.11.1'],
        'LOSS' => ['SKKH', '300.1.2.1'],
        'LAND' => ['SKT', '500.17.1.1'],
        'BIRTH_CERT_LETTER' => ['SKL-D', '400.12.3.1'],
        'DIFF_NAME' => ['SKBN', '400.12.2.1'],
        'SAME_PERSON' => ['SKSO', '400.12.2.1'],
        'WIDOW_WIDOWER' => ['SKDJ', '400.12.3.2'],
        'ORG_DOMICILE' => ['SKDU', '500.3.3.1'],
        'TEMP_RESIDENT' => ['SKPS', '400.12.2.1'],
        'HOUSE_OWNERSHIP' => ['SKKR', '600.2.1.1'],
        'VEHICLE_OWNERSHIP' => ['SKKK', '500.11.1.1'],
        'LAND_APPRAISAL' => ['SKHT', '500.17.1.1'],
        'PBB_PAID' => ['SKLP', '900.1.13.1'],
        'PARENT_INCOME' => ['SKPO', '400.9.10.2'],
        'ORPHAN_CERT' => ['SKYP', '400.9.10.1'],
        'DISABILITY_CERT' => ['SKDIS', '400.9.9.1'],
        'BURIAL_CERT' => ['SKPM', '400.11.1.1'],
        'TRAVEL_CERT' => ['SKJ', '400.12.2.1'],
        'MARRIAGE_VISITOR' => ['SKNN', '400.12.3.2'],
        'MARRIED_CERT' => ['SKSM', '400.12.3.2'],
        'DIVORCE_CERT' => ['SKCH', '400.12.3.2'],
        'SKPD_CERT' => ['SKPD', '400.12.2.1'],
        'TEMP_KTP_CERT' => ['SKPKTP', '400.12.2.1'],
        'NO_HOUSE_CERT' => ['SKBMR', '600.2.1.1'],
        'UNEMPLOYED_CERT' => ['SKBB', '500.15.1.1'],
        'GUARDIANSHIP_CERT' => ['SKPA', '400.2.1.1'],
        'GOOD_CONDUCT_CERT' => ['SKBBD', '300.1.2.1'],
        'LAND_HISTORY_CERT' => ['SKRT', '500.17.1.1'],
        'NO_ASSISTANCE_CERT' => ['SKTMB', '400.9.10.2'],
        'DISASTER_CERT' => ['SKBMU', '300.2.1.1'],
        'IRREGULAR_INCOME_CERT' => ['SKPTT', '400.9.10.2'],
        'REVOCATION_CERT' => ['SKPB', '000.1.2'],
        'KTP_REQUEST' => ['SP-KTP', '400.12.2.1'],
        'SKCK' => ['SP-SKCK', '300.1.2.1'],
        'MOVEMENT_REQ' => ['SP-PD', '400.12.2.1'],
        'MARRIAGE_INTRO' => ['SP-NKH', '400.12.3.2'],
        'INTRO_LIVESTOCK_GOODS' => ['SP-TRK', '500.7.2.1'],
        'INTRO_KK_KIA' => ['SP-KK', '400.12.2.1'],
        'INTRO_CIVIL_ACT' => ['SP-AKT', '400.12.3.1'],
        'INTRO_CROWD_PERMIT' => ['SP-IZN', '300.1.2.1'],
        'INTRO_PASSPORT_PMI' => ['SP-PMI', '500.15.6.1'],
        'INTRO_PBG_IMB' => ['SP-PBG', '600.1.15.2'],
        'INTRO_PBB_SHM_MUTATION' => ['SP-PBB', '900.1.13.1'],
        'INTRO_BPJS_KIS' => ['SP-BPJS', '400.7.2.1'],
        'INTRO_KUR_BANK' => ['SP-KUR', '500.3.3.1'],
        'INTRO_PLN_PDAM' => ['SP-PLN', '600.1.15.2'],
        'INTRO_SUBDISTRICT_REPORT' => ['SP-KEC', '400.10.2.2'],
        'NIKAH_N1' => ['N1', '400.12.3.2'],
        'NIKAH_N2' => ['N2', '400.12.3.2'],
        'NIKAH_N3' => ['N3', '400.12.3.2'],
        'NIKAH_N4' => ['N4', '400.12.3.2'],
        'NIKAH_N5' => ['N5', '400.12.3.2'],
        'NIKAH_N6' => ['N6', '400.12.3.1'],
        'STMT_DOMICILE' => ['SPN-DOM', '400.12.2.1'],
        'STMT_UNMARRIED' => ['SPN-BM', '400.12.3.2'],
        'STMT_POOR' => ['SPN-TM', '400.9.10.2'],
        'STMT_HEIR' => ['SPN-AW', '100.3.11.1'],
        'STMT_RESPONSIBLE' => ['SPN-TJ', '000.1.2'],
        'STMT_COMMITMENT' => ['SPN-KSG', '000.1.2'],
        'STMT_LAND_POSSESSION' => ['SPN-TNH', '500.17.1.1'],
        'STMT_MATTER' => ['SPN-PRH', '500.17.1.1'],
        'STMT_NO_DISPUTE' => ['SPN-TS', '500.17.1.1'],
        'STMT_NEIGHBOR_CONSENT' => ['SPN-PTG', '500.17.1.1'],
        'STMT_GRANT' => ['SPN-HBH', '500.17.1.1'],
        'STMT_FAMILY_CONSENT' => ['SPN-KLG', '000.1.2'],
        'POWER_ATT_LAND' => ['SKU-TNH', '500.17.1.1'],
        'POWER_ATT_HEIR' => ['SKU-AW', '100.3.11.1'],
        'POWER_ATT_DOCS' => ['SKU-DOK', '000.1.2'],
        'POWER_ATT_GENERAL' => ['SKU-UM', '000.1.2'],
        'REC_PROPOSAL' => ['SRK-PRP', '400.3.5.1'],
        'REC_FUEL_SUBSIDY' => ['SRK-BBM', '500.6.1.1'],
        'PERMIT_RESEARCH' => ['SIZ-PNL', '000.9.1.1'],
        'PERMIT_ASSET_LOAN' => ['SIZ-AST', '000.2.3.1'],
        'AGREE_MUTUAL' => ['SPJ-KSB', '300.1.2.1'],
        'AGREE_SALE' => ['SPJ-JBL', '500.17.1.1'],
        'AGREE_RENT' => ['SPJ-SWA', '500.17.1.1'],
        'AGREE_PROFIT_SHARE' => ['SPJ-BGH', '500.6.1.1'],
        'AGREE_COOPERATION' => ['SPJ-KJS', '100.2.2.1'],
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $items = [
            // === KELOMPOK 1: SURAT KETERANGAN (38 LAYANAN) ===
            'DOMICILE' => [
                'number' => 1,
                'code' => 'DOMICILE',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Domisili',
                'title' => 'SURAT KETERANGAN DOMISILI',
                'description' => 'Keterangan tempat tinggal atau domisili sah penduduk di desa.',
                'icon' => 'home',
                'template_file' => '01_Surat_Keterangan_Domisili.docx',
                'page' => 'public_service_domicile',
                'citizen_page' => 'citizen_domicile',
                'opening' => 'Atas permohonan yang bersangkutan, Pemerintah Desa telah memeriksa keterangan tempat tinggal aktual penduduk dengan data kependudukan sebagai berikut:',
                'closing' => 'Berdasarkan pemeriksaan tersebut, yang bersangkutan benar berdomisili di alamat tersebut di atas. Surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.',
                'extra_fields' => [
                    ['key' => 'domicile_address', 'label' => 'Alamat Domisili Sekarang', 'placeholder' => 'Contoh: Dusun Tobadak Induk RT 01 / RW 01'],
                    ['key' => 'residing_since', 'label' => 'Menetap Sejak', 'placeholder' => 'Contoh: Januari 2020'],
                ],
            ],
            'SKTM' => [
                'number' => 2,
                'code' => 'SKTM',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Tidak Mampu (SKTM)',
                'title' => 'SURAT KETERANGAN TIDAK MAMPU',
                'description' => 'Keterangan keadaan ekonomi keluarga tidak mampu untuk beasiswa, bansos, atau keringanan biaya kesehatan/sekolah.',
                'icon' => 'file',
                'template_file' => '02_Surat_Keterangan_Tidak_Mampu.docx',
                'page' => 'public_service_sktm',
                'citizen_page' => 'citizen_sktm',
                'opening' => 'Sehubungan dengan pengajuan permohonan, Pemerintah Desa telah memeriksa keadaan ekonomi rumah tangga yang bersangkutan berdasarkan data kependudukan dan profil kesejahteraan:',
                'closing' => 'Menurut hasil pemeriksaan, rumah tangga tersebut tergolong keluarga berpenghasilan rendah. Surat keterangan ini disampaikan sebagai bahan pertimbangan pada program/instansi terkait.',
            ],
            'BUSINESS' => [
                'number' => 3,
                'code' => 'BUSINESS',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Usaha (SKU)',
                'title' => 'SURAT KETERANGAN USAHA',
                'description' => 'Keterangan kepemilikan dan operasional kegiatan usaha mikro/kecil warga di wilayah desa.',
                'icon' => 'spark',
                'template_file' => '03_Surat_Keterangan_Usaha.docx',
                'page' => 'public_service_business',
                'citizen_page' => 'citizen_business',
                'opening' => 'Pemerintah Desa telah memeriksa keberadaan kegiatan usaha melalui catatan usaha desa dan peninjauan lokasi dengan rincian sebagai berikut:',
                'closing' => 'Berdasarkan pemeriksaan tersebut, yang bersangkutan benar memiliki dan mengelola usaha aktif di desa kami. Surat keterangan ini dibuat untuk pengurusan administrasi/perbankan.',
                'extra_fields' => [
                    ['key' => 'business_name', 'label' => 'Nama Usaha', 'placeholder' => 'Contoh: Toko Berkah Mandiri'],
                    ['key' => 'business_type', 'label' => 'Bidang / Jenis Usaha', 'placeholder' => 'Contoh: Perdagangan Sembako'],
                    ['key' => 'business_address', 'label' => 'Alamat Tempat Usaha', 'placeholder' => 'Contoh: Dusun Tobadak Induk RT 02'],
                    ['key' => 'business_started', 'label' => 'Mulai Beroperasi', 'placeholder' => 'Contoh: Tahun 2021'],
                ],
            ],
            'INCOME' => [
                'number' => 4,
                'code' => 'INCOME',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Penghasilan',
                'title' => 'SURAT KETERANGAN PENGHASILAN',
                'description' => 'Keterangan rincian taksiran penghasilan rata-rata penduduk per bulan untuk syarat administrasi atau pembiayaan.',
                'icon' => 'document',
                'template_file' => '04_Surat_Keterangan_Penghasilan.docx',
                'page' => 'public_service_income',
                'citizen_page' => 'citizen_income',
                'opening' => 'Menindaklanjuti permohonan yang bersangkutan, Pemerintah Desa telah mencocokkan keterangan penghasilan dengan catatan profil ekonomi keluarga di desa:',
                'closing' => 'Berdasarkan keterangan yang diperoleh, penghasilan rata-rata penduduk tersebut tercatat sebagaimana di atas. Surat ini diberikan untuk melengkapi berkas administrasi.',
                'extra_fields' => [
                    ['key' => 'income_amount', 'label' => 'Taksiran Penghasilan per Bulan', 'placeholder' => 'Contoh: Rp 2.500.000'],
                ],
            ],
            'UNMARRIED' => [
                'number' => 5,
                'code' => 'UNMARRIED',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Belum Menikah',
                'title' => 'SURAT KETERANGAN BELUM MENIKAH',
                'description' => 'Keterangan status belum pernah melangsungkan perkawinan untuk syarat melamar kerja, seleksi dinas, atau pendidikan.',
                'icon' => 'file',
                'template_file' => '05_Surat_Keterangan_Belum_Menikah.docx',
                'page' => 'public_service_unmarried',
                'citizen_page' => 'citizen_unmarried',
                'opening' => 'Atas permintaan yang bersangkutan, telah diperiksa dokumen identitas dan status perkawinan yang tercatat pada Pemerintah Desa:',
                'closing' => 'Berdasarkan penelusuran data kependudukan desa, yang bersangkutan sampai saat ini belum pernah melangsungkan perkawinan (berstatus belum kawin). Surat ini dibuat untuk digunakan semestinya.',
            ],
            'DEATH_CERT' => [
                'number' => 6,
                'code' => 'DEATH_CERT',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Kematian',
                'title' => 'SURAT KETERANGAN KEMATIAN',
                'description' => 'Keterangan peristiwa kematian penduduk berdasarkan laporan keluarga dan verifikasi pencatatan sipil desa.',
                'icon' => 'file',
                'template_file' => '06_Surat_Keterangan_Kematian.docx',
                'page' => 'public_service_death_cert',
                'citizen_page' => 'citizen_death_cert',
                'opening' => 'Pemerintah Desa menerangkan bahwa telah menerima laporan kematian dan mencocokkan data peristiwa meninggal dunia atas penduduk berikut:',
                'closing' => 'Surat keterangan kematian ini dibuat berdasarkan laporan keluarga dan bukti yang sah untuk dipergunakan dalam pengurusan administrasi kependudukan dan hak waris.',
                'extra_fields' => [
                    ['key' => 'deceased_name', 'label' => 'Nama Almarhum / Almarhumah', 'placeholder' => 'Nama lengkap yang meninggal'],
                    ['key' => 'death_date', 'label' => 'Tanggal Meninggal Dunia', 'placeholder' => 'Contoh: 10 Desember 2026'],
                    ['key' => 'death_place', 'label' => 'Tempat Meninggal', 'placeholder' => 'Contoh: RSUD Mamuju Tengah / Rumah'],
                ],
            ],
            'HEIR' => [
                'number' => 7,
                'code' => 'HEIR',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Ahli Waris',
                'title' => 'SURAT KETERANGAN AHLI WARIS',
                'description' => 'Keterangan penetapan dan susunan ahli waris yang sah atas peninggalan almarhum/almarhumah.',
                'icon' => 'users',
                'template_file' => '07_Surat_Keterangan_Ahli_Waris.docx',
                'page' => 'public_service_heir',
                'citizen_page' => 'citizen_heir',
                'opening' => 'Pemerintah Desa telah mencocokkan dokumen kematian dan hubungan keluarga yang diajukan berkaitan dengan almarhum/almarhumah pewaris berikut:',
                'closing' => 'Berdasarkan pemeriksaan dokumen kependudukan dan silsilah keluarga, nama-nama yang tercantum di atas adalah benar ahli waris yang sah dari pewaris.',
                'extra_fields' => [
                    ['key' => 'heir_notes', 'label' => 'Keterangan Pewaris & Susunan Ahli Waris', 'type' => 'textarea', 'placeholder' => 'Nama almarhum/almarhumah, tanggal wafat, dan daftar ahli waris'],
                ],
            ],
            'LOSS' => [
                'number' => 8,
                'code' => 'LOSS',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Kehilangan',
                'title' => 'SURAT KETERANGAN KEHILANGAN',
                'description' => 'Keterangan laporan kehilangan dokumen atau barang warga sebelum pengurusan ke kepolisian setempat.',
                'icon' => 'alert',
                'template_file' => '08_Surat_Keterangan_Kehilangan.docx',
                'page' => 'public_service_loss',
                'citizen_page' => 'citizen_loss',
                'opening' => 'Pemohon telah menyampaikan laporan kehilangan kepada Pemerintah Desa dengan keterangan identitas dan peristiwa sebagai berikut:',
                'closing' => 'Surat keterangan ini diberikan sebagai pengantar awal dari desa untuk pengurusan Surat Tanda Penerimaan Laporan Kehilangan (STPLK) di Kepolisian Sektor setempat.',
                'extra_fields' => [
                    ['key' => 'lost_item', 'label' => 'Rincian Dokumen / Barang Hilang', 'placeholder' => 'Contoh: KTP Asli, Ijazah, atau STNK'],
                    ['key' => 'lost_location', 'label' => 'Perkiraan Lokasi & Waktu Hilang', 'placeholder' => 'Contoh: Jalan Poros Tobadak, sekitar 12 Desember 2026'],
                ],
            ],
            'LAND' => [
                'number' => 9,
                'code' => 'LAND',
                'category_key' => 'keterangan',
                'category' => 'Surat Keterangan',
                'name' => 'Surat Keterangan Tanah',
                'title' => 'SURAT KETERANGAN TANAH',
                'description' => 'Keterangan riwayat penguasaan fisik, letak, dan status sebidang tanah di wilayah desa tidak dalam sengketa.',
                'icon' => 'home',
                'template_file' => '09_Surat_Keterangan_Tanah.docx',
                'page' => 'public_service_land',
                'citizen_page' => 'citizen_land',
                'opening' => 'Menindaklanjuti permohonan pemohon, Pemerintah Desa menelusuri buku register tanah / arsip desa berkaitan dengan bidang tanah berikut:',
                'closing' => 'Berdasarkan penelusuran buku register tanah desa dan pengecekan lapangan, bidang tanah tersebut dikuasai secara fisik dan tidak dalam sengketa dengan pihak lain.',
                'extra_fields' => [
                    ['key' => 'land_location', 'label' => 'Letak / Lokasi Bidang Tanah', 'placeholder' => 'Contoh: Dusun Tobadak Induk'],
                    ['key' => 'land_area', 'label' => 'Luas Bidang Tanah', 'placeholder' => 'Contoh: 500 m²'],
                    ['key' => 'land_boundaries', 'label' => 'Batas-Batas Tanah (U/S/T/B)', 'placeholder' => 'Utara: ..., Selatan: ..., Timur: ..., Barat: ...'],
                ],
            ],

            // === TAMBAHAN SURAT KETERANGAN DARI TEMPLATE DOCX (29 LAYANAN) ===
            ...self::extraEntries('keterangan', 'Surat Keterangan', 'file', 10, [
                ['BIRTH_CERT_LETTER', 'Surat Keterangan Lahir', '10_Surat_Keterangan_Lahir.docx', 'Keterangan kelahiran anak berdasarkan laporan orang tua dan bidan/penolong kelahiran.', [
                    ['key' => 'child_name', 'label' => 'Nama Anak', 'placeholder' => 'Nama lengkap bayi/anak'],
                    ['key' => 'birth_date_place', 'label' => 'Tempat & Tanggal Lahir', 'placeholder' => 'Contoh: Tobadak, 12 Desember 2026'],
                ]],
                ['DIFF_NAME', 'Surat Keterangan Beda Nama', '11_Surat_Keterangan_Beda_Nama.docx', 'Keterangan perbedaan penulisan nama atau identitas pada dua dokumen resmi yang berbeda.', [
                    ['key' => 'doc_one_name', 'label' => 'Nama pada Dokumen Pertama (KTP/KK)', 'placeholder' => 'Contoh: Muhammad Yusuf'],
                    ['key' => 'doc_two_name', 'label' => 'Nama pada Dokumen Kedua (Ijazah/Sertifikat)', 'placeholder' => 'Contoh: Muh. Yusuf'],
                ]],
                ['SAME_PERSON', 'Surat Keterangan Satu Orang Yang Sama', '12_Surat_Keterangan_Satu_Orang_Yang_Sama.docx', 'Penegasan bahwa dua identitas berbeda pada dokumen merupakan satu orang yang sama.', [
                    ['key' => 'identity_variant', 'label' => 'Perbedaan Data yang Diterangkan', 'placeholder' => 'Contoh: Perbedaan ejaan nama / tanggal lahir pada KTP dan Ijazah'],
                ]],
                ['WIDOW_WIDOWER', 'Surat Keterangan Duda / Janda', '13_Surat_Keterangan_Duda_Janda.docx', 'Keterangan status duda atau janda karena cerai mati maupun cerai hidup.', [
                    ['key' => 'status_detail', 'label' => 'Status & Dasar (Cerai Hidup / Cerai Mati)', 'placeholder' => 'Contoh: Janda (Cerai Mati) sejak tahun 2022'],
                ]],
                ['ORG_DOMICILE', 'Surat Keterangan Domisili Usaha / Lembaga', '14_Surat_Keterangan_Domisili_Usaha_Lembaga.docx', 'Keterangan domisili badan usaha, perusahaan, koperasi, atau lembaga di wilayah desa.', [
                    ['key' => 'entity_name', 'label' => 'Nama Usaha / Lembaga', 'placeholder' => 'Nama perusahaan / yayasan / lembaga'],
                    ['key' => 'entity_address', 'label' => 'Alamat Kedudukan / Kantor', 'placeholder' => 'Alamat lengkap di wilayah desa'],
                ]],
                ['TEMP_RESIDENT', 'Surat Keterangan Penduduk Sementara', '15_Surat_Keterangan_Penduduk_Sementara.docx', 'Keterangan domisili sementara bagi pendatang atau pekerja musiman di desa.', [
                    ['key' => 'origin_address', 'label' => 'Alamat Asal (Sesuai KTP)', 'placeholder' => 'Alamat daerah asal'],
                    ['key' => 'stay_duration', 'label' => 'Lama / Keperluan Tinggal Sementara', 'placeholder' => 'Contoh: 6 bulan bekerja di proyek'],
                ]],
                ['HOUSE_OWNERSHIP', 'Surat Keterangan Kepemilikan Rumah', '16_Surat_Keterangan_Kepemilikan_Rumah.docx', 'Keterangan penguasaan dan kepemilikan bangunan rumah tempat tinggal warga.', [
                    ['key' => 'house_address', 'label' => 'Alamat & Ukuran Bangunan Rumah', 'placeholder' => 'Contoh: Dusun Salubiro, tipe 6x9 m'],
                ]],
                ['VEHICLE_OWNERSHIP', 'Surat Keterangan Kepemilikan Kendaraan', '17_Surat_Keterangan_Kepemilikan_Kendaraan.docx', 'Keterangan kepemilikan fisik kendaraan bermotor atau perahu untuk keperluan administrasi.', [
                    ['key' => 'vehicle_brand', 'label' => 'Jenis / Merk Kendaraan', 'placeholder' => 'Contoh: Sepeda Motor Honda Beat'],
                    ['key' => 'plate_number', 'label' => 'Nomor Polisi / Rangka / Mesin', 'placeholder' => 'Contoh: DC 1234 XX'],
                ]],
                ['LAND_APPRAISAL', 'Surat Keterangan Harga Taksiran Tanah', '18_Surat_Keterangan_Harga_Taksiran_Tanah.docx', 'Keterangan taksiran nilai jual objek pajak atau harga pasar wajar tanah di desa.', [
                    ['key' => 'land_location', 'label' => 'Letak & Luas Tanah', 'placeholder' => 'Lokasi dan luas (m² / ha)'],
                    ['key' => 'estimated_price', 'label' => 'Perkiraan Harga Taksiran per m² / Total', 'placeholder' => 'Contoh: Rp 150.000 / m²'],
                ]],
                ['PBB_PAID', 'Surat Keterangan Lunas PBB', '19_Surat_Keterangan_Lunas_PBB.docx', 'Keterangan pelunasan Pajak Bumi dan Bangunan (PBB-P2) atas objek pajak warga.', [
                    ['key' => 'nop', 'label' => 'Nomor Objek Pajak (NOP)', 'placeholder' => '76.06.xxx.xxx.xxx-xxxx.0'],
                    ['key' => 'tax_year', 'label' => 'Tahun Pajak Lunas', 'placeholder' => 'Contoh: 2026'],
                ]],
                ['PARENT_INCOME', 'Surat Keterangan Penghasilan Orang Tua', '20_Surat_Keterangan_Penghasilan_Orang_Tua.docx', 'Keterangan penghasilan orang tua/wali untuk syarat beasiswa, KIP Kuliah, atau sekolah.', [
                    ['key' => 'student_name', 'label' => 'Nama Anak / Mahasiswa', 'placeholder' => 'Nama anak yang mengajukan beasiswa'],
                    ['key' => 'income_amount', 'label' => 'Penghasilan Orang Tua per Bulan', 'placeholder' => 'Contoh: Rp 1.800.000'],
                ]],
                ['ORPHAN_CERT', 'Surat Keterangan Yatim / Piatu', '21_Surat_Keterangan_Yatim_Piatu.docx', 'Keterangan status anak yatim, piatu, atau yatim piatu untuk bantuan sosial & pendidikan.', [
                    ['key' => 'orphan_status', 'label' => 'Status (Yatim / Piatu / Yatim Piatu)', 'placeholder' => 'Contoh: Yatim (Ayah wafat tahun 2021)'],
                ]],
                ['DISABILITY_CERT', 'Surat Keterangan Disabilitas', '22_Surat_Keterangan_Disabilitas.docx', 'Keterangan kondisi penyandang disabilitas untuk layanan aksesibilitas dan bantuan sosial.', [
                    ['key' => 'disability_type', 'label' => 'Jenis / Keterangan Disabilitas', 'placeholder' => 'Contoh: Tunanetra / Tunadaksa'],
                ]],
                ['BURIAL_CERT', 'Surat Keterangan Pemakaman', '23_Surat_Keterangan_Pemakaman.docx', 'Keterangan pelaksanaan pemakaman jenazah di TPU desa atau pemakaman keluarga.', [
                    ['key' => 'deceased_name', 'label' => 'Nama Almarhum / Almarhumah', 'placeholder' => 'Nama lengkap jenazah'],
                    ['key' => 'burial_location', 'label' => 'Lokasi & Tanggal Pemakaman', 'placeholder' => 'Contoh: TPU Desa Tobadak, 12 Desember 2026'],
                ]],
                ['TRAVEL_CERT', 'Surat Keterangan Jalan / Bepergian', '24_Surat_Keterangan_Jalan_Bepergian.docx', 'Keterangan bepergian ke luar daerah untuk urusan pekerjaan, keluarga, atau dinas.', [
                    ['key' => 'destination', 'label' => 'Tujuan Perjalanan', 'placeholder' => 'Contoh: Kota Makassar, Sulawesi Selatan'],
                    ['key' => 'travel_period', 'label' => 'Waktu / Lama Perjalanan', 'placeholder' => 'Contoh: 15–22 Desember 2026'],
                ]],
                ['MARRIAGE_VISITOR', 'Surat Keterangan Numpang Nikah', '25_Surat_Keterangan_Numpang_Nikah.docx', 'Keterangan pengantar numpang nikah bagi warga luar daerah atau warga yang menikah di luar wilayah.', [
                    ['key' => 'prospective_spouse_name', 'label' => 'Nama Calon Pasangan & Lokasi KUA Tujuan', 'placeholder' => 'Nama pasangan dan KUA kecamatan tujuan'],
                ]],
                ['MARRIED_CERT', 'Surat Keterangan Sudah Menikah', '26_Surat_Keterangan_Sudah_Menikah.docx', 'Keterangan status telah melangsungkan pernikahan secara sah menurut catatan desa.', [
                    ['key' => 'spouse_name', 'label' => 'Nama Pasangan (Suami/Istri)', 'placeholder' => 'Nama lengkap pasangan'],
                ]],
                ['DIVORCE_CERT', 'Surat Keterangan Cerai Hidup', '27_Surat_Keterangan_Cerai_Hidup.docx', 'Keterangan status telah bercerai hidup berdasarkan akta cerai atau putusan pengadilan.', [
                    ['key' => 'divorce_doc_number', 'label' => 'Nomor Akta Cerai / Putusan', 'placeholder' => 'Opsional jika ada'],
                ]],
                ['SKPD_CERT', 'Surat Keterangan Pindah Datang (SKPD)', '28_Surat_Keterangan_Pindah_Datang_SKPD.docx', 'Keterangan pelaporan kedatangan penduduk baru yang pindah masuk ke wilayah desa.', [
                    ['key' => 'origin_region', 'label' => 'Daerah Asal Kepindahan', 'placeholder' => 'Desa, Kecamatan, Kabupaten asal'],
                ]],
                ['TEMP_KTP_CERT', 'Surat Keterangan Pengganti KTP Sementara', '29_Surat_Keterangan_Pengganti_KTP_Sementara.docx', 'Keterangan identitas sementara selama proses cetak KTP-el di Dinas Dukcapil.', []],
                ['NO_HOUSE_CERT', 'Surat Keterangan Belum Memiliki Rumah', '30_Surat_Keterangan_Belum_Memiliki_Rumah.docx', 'Keterangan belum memiliki rumah tinggal sendiri untuk syarat KPR bersubsidi atau bantuan perumahan.', []],
                ['UNEMPLOYED_CERT', 'Surat Keterangan Belum Bekerja', '31_Surat_Keterangan_Belum_Bekerja.docx', 'Keterangan belum memiliki pekerjaan tetap untuk syarat seleksi kerja atau kartu prakerja/bansos.', []],
                ['GUARDIANSHIP_CERT', 'Surat Keterangan Perwalian / Pengasuhan Anak', '32_Surat_Keterangan_Perwalian_Pengasuhan_Anak.docx', 'Keterangan penunjukan wali atau pengasuh sah anak di bawah umur.', [
                    ['key' => 'child_name', 'label' => 'Nama Anak yang Diasuh', 'placeholder' => 'Nama lengkap anak'],
                ]],
                ['GOOD_CONDUCT_CERT', 'Surat Keterangan Berkelakuan Baik Desa', '33_Surat_Keterangan_Berkelakuan_Baik_Desa.docx', 'Keterangan kelakuan baik warga menurut catatan ketertiban masyarakat desa.', []],
                ['LAND_HISTORY_CERT', 'Surat Keterangan Riwayat Tanah', '34_Surat_Keterangan_Riwayat_Tanah.docx', 'Uraian kronologis kepemilikan/peralihan sebidang tanah dari pemilik awal hingga sekarang.', [
                    ['key' => 'land_location', 'label' => 'Letak, Luas & Riwayat Singkat Tanah', 'type' => 'textarea', 'placeholder' => 'Uraikan asal-usul tanah dan peralihan haknya'],
                ]],
                ['NO_ASSISTANCE_CERT', 'Surat Keterangan Tidak Menerima Bantuan', '35_Surat_Keterangan_Tidak_Menerima_Bantuan.docx', 'Keterangan bahwa warga belum/tidak terdaftar sebagai penerima program bantuan sosial tertentu.', [
                    ['key' => 'program_name', 'label' => 'Jenis Program Bantuan yang Dimaksud', 'placeholder' => 'Contoh: PKH / BPNT / BLT Dana Desa'],
                ]],
                ['DISASTER_CERT', 'Surat Keterangan Bencana / Musibah', '36_Surat_Keterangan_Bencana_Musibah.docx', 'Keterangan warga terdampak bencana alam, banjir, angin kencang, atau kebakaran.', [
                    ['key' => 'disaster_detail', 'label' => 'Jenis Musibah & Kerugian', 'placeholder' => 'Contoh: Kebakaran dapur rumah pada 10 Desember 2026'],
                ]],
                ['IRREGULAR_INCOME_CERT', 'Surat Keterangan Penghasilan Tidak Tetap', '37_Surat_Keterangan_Penghasilan_Tidak_Tetap.docx', 'Keterangan bagi pekerja lepas/buruh/petani dengan penghasilan harian/musiman tidak tetap.', [
                    ['key' => 'income_range', 'label' => 'Kisaran Penghasilan Bulanan', 'placeholder' => 'Contoh: Rp 1.000.000 – Rp 1.500.000'],
                ]],
                ['REVOCATION_CERT', 'Surat Keterangan Pencabutan / Pembatalan', '38_Surat_Keterangan_Pencabutan_Pembatalan.docx', 'Keterangan pencabutan atau pembatalan surat keterangan/pernyataan desa sebelumnya.', [
                    ['key' => 'revoked_letter_number', 'label' => 'Nomor & Tanggal Surat yang Dicabut', 'placeholder' => 'Nomor surat sebelumnya'],
                ]],
            ]),

            // === KELOMPOK 2: SURAT PENGANTAR (15 LAYANAN) ===
            'KTP_REQUEST' => [
                'number' => 39,
                'code' => 'KTP_REQUEST',
                'category_key' => 'pengantar',
                'category' => 'Surat Pengantar',
                'name' => 'Surat Pengantar Pembuatan KTP',
                'title' => 'SURAT PENGANTAR PEMBUATAN KTP',
                'description' => 'Pengantar permohonan perekaman atau penerbitan KTP-el baru/hilang/rusak ke Dinas Dukcapil / Kecamatan.',
                'icon' => 'file',
                'template_file' => '01_Surat_Pengantar_Pembuatan_KTP.docx',
                'page' => 'public_service_ktp_request',
                'citizen_page' => 'citizen_ktp_request',
                'opening' => 'Dengan hormat, Pemerintah Desa mengantar warga dengan identitas berikut untuk permohonan perekaman / penerbitan KTP-el:',
                'closing' => 'Demikian surat pengantar ini diberikan untuk melengkapi berkas permohonan KTP-el pada Dinas Kependudukan dan Pencatatan Sipil / Kecamatan.',
            ],
            'SKCK' => [
                'number' => 40,
                'code' => 'SKCK',
                'category_key' => 'pengantar',
                'category' => 'Surat Pengantar',
                'name' => 'Surat Pengantar SKCK',
                'title' => 'SURAT PENGANTAR SKCK',
                'description' => 'Pengantar rekomendasi catatan kelakuan baik untuk pengurusan SKCK di Polsek atau Polres.',
                'icon' => 'shield',
                'template_file' => '02_Surat_Pengantar_SKCK.docx',
                'page' => 'public_service_skck',
                'citizen_page' => 'citizen_skck',
                'opening' => 'Dengan hormat, Pemerintah Desa memberikan rekomendasi dan pengantar bagi warga berikut untuk pengurusan SKCK:',
                'closing' => 'Berdasarkan catatan di desa kami, yang bersangkutan selama ini bertingkah laku baik dan tidak pernah terlibat kasus hukum. Surat pengantar ini dibuat untuk melengkapi berkas SKCK di Kepolisian.',
            ],
            'MOVEMENT_REQ' => [
                'number' => 41,
                'code' => 'MOVEMENT_REQ',
                'category_key' => 'pengantar',
                'category' => 'Surat Pengantar',
                'name' => 'Surat Pengantar Pindah Domisili',
                'title' => 'SURAT PENGANTAR PINDAH DOMISILI',
                'description' => 'Pengantar permohonan surat keterangan pindah WNI antar desa/kelurahan, kecamatan, atau kabupaten/kota.',
                'icon' => 'arrow-right',
                'template_file' => '03_Surat_Pengantar_Pindah_Domisili.docx',
                'page' => 'public_service_movement_req',
                'citizen_page' => 'citizen_movement_req',
                'opening' => 'Dengan hormat, Pemerintah Desa mengantar permohonan kepindahan domisili penduduk dengan identitas berikut:',
                'closing' => 'Demikian surat pengantar pindah domisili ini diberikan untuk diteruskan ke Dinas Dukcapil / Kecamatan guna proses penerbitan Surat Keterangan Pindah WNI (SKPWNI).',
            ],
            'MARRIAGE_INTRO' => [
                'number' => 42,
                'code' => 'MARRIAGE_INTRO',
                'category_key' => 'pengantar',
                'category' => 'Surat Pengantar',
                'name' => 'Surat Pengantar Nikah (N1-N4)',
                'title' => 'SURAT PENGANTAR NIKAH',
                'description' => 'Surat pengantar rekomendasi pernikahan bagi warga yang akan mendaftarkan perkawinan di KUA / Catatan Sipil.',
                'icon' => 'file',
                'template_file' => '04_Surat_Pengantar_Nikah.docx',
                'page' => 'public_service_marriage_intro',
                'citizen_page' => 'citizen_marriage_intro',
                'opening' => 'Dengan hormat, Pemerintah Desa memberikan pengantar permohonan pernikahan (Form Model N1-N4) kepada warga dengan identitas berikut:',
                'closing' => 'Demikian surat pengantar nikah ini dibuat dengan sesungguhnya untuk dapat diproses lebih lanjut pada Kantor Urusan Agama (KUA) / Kantor Catatan Sipil.',
                'extra_fields' => [
                    ['key' => 'prospective_spouse_name', 'label' => 'Nama Lengkap Calon Pasangan', 'placeholder' => 'Nama calon pasangan nikah'],
                ],
            ],
            ...self::extraEntries('pengantar', 'Surat Pengantar', 'arrow-right', 43, [
                ['INTRO_LIVESTOCK_GOODS', 'Surat Pengantar Ternak / Barang', '05_Surat_Pengantar_Ternak_Barang.docx', 'Pengantar pengiriman atau pengangkutan ternak dan hasil bumi/barang ke luar daerah.', [
                    ['key' => 'cargo_detail', 'label' => 'Jenis & Jumlah Ternak / Barang', 'placeholder' => 'Contoh: 5 ekor sapi potong / 2 ton kakao'],
                    ['key' => 'destination', 'label' => 'Tujuan Pengiriman', 'placeholder' => 'Contoh: Pasar Hewan Topoyo'],
                ]],
                ['INTRO_KK_KIA', 'Surat Pengantar Pembuatan KK & KIA', '06_Surat_Pengantar_Pembuatan_KK_KIA.docx', 'Pengantar penerbitan atau pembaruan Kartu Keluarga (KK) dan Kartu Identitas Anak (KIA).', []],
                ['INTRO_CIVIL_ACT', 'Surat Pengantar Akta Kelahiran / Kematian', '07_Surat_Pengantar_Akta_Kelahiran_Kematian.docx', 'Pengantar pengurusan Akta Kelahiran atau Akta Kematian ke Dinas Dukcapil.', []],
                ['INTRO_CROWD_PERMIT', 'Surat Pengantar Izin Keramaian', '08_Surat_Pengantar_Izin_Keramaian.docx', 'Pengantar permohonan izin keramaian acara hajatan, turnamen, atau kegiatan warga ke Kepolisian.', [
                    ['key' => 'event_detail', 'label' => 'Nama Acara, Tanggal & Lokasi', 'placeholder' => 'Contoh: Acara Resepsi Pernikahan, 20 Desember 2026'],
                ]],
                ['INTRO_PASSPORT_PMI', 'Surat Pengantar Paspor / PMI', '09_Surat_Pengantar_Pembuatan_Paspor_PMI.docx', 'Pengantar pembuatan paspor atau persyaratan Pekerja Migran Indonesia (PMI).', []],
                ['INTRO_PBG_IMB', 'Surat Pengantar Rekomendasi PBG / IMB', '10_Surat_Pengantar_Rekomendasi_PBG_IMB.docx', 'Pengantar permohonan Persetujuan Bangunan Gedung (PBG) / IMB ke dinas terkait.', [
                    ['key' => 'building_detail', 'label' => 'Jenis, Luas & Lokasi Bangunan', 'placeholder' => 'Contoh: Bangunan Ruko 2 Lantai, Jl. Poros Tobadak'],
                ]],
                ['INTRO_PBB_SHM_MUTATION', 'Surat Pengantar Mutasi / Balik Nama PBB & SHM', '11_Surat_Pengantar_Mutasi_Balik_Nama_PBB_SHM.docx', 'Pengantar pengurusan mutasi SPPT PBB atau balik nama sertifikat tanah (SHM) ke Bapenda/BPN.', [
                    ['key' => 'nop_or_shm', 'label' => 'Nomor NOP / SHM & Nama Pemilik Baru', 'placeholder' => 'Nomor sertifikat/NOP dan nama tujuan balik nama'],
                ]],
                ['INTRO_BPJS_KIS', 'Surat Pengantar Jaminan Kesehatan (BPJS / KIS)', '12_Surat_Pengantar_Jaminan_Kesehatan_BPJS_KIS.docx', 'Pengantar aktivasi atau pendaftaran peserta BPJS Kesehatan / PBI-KIS di Dinas Sosial/Kesehatan.', []],
                ['INTRO_KUR_BANK', 'Surat Pengantar Rekomendasi KUR / Rekening Bank', '13_Surat_Pengantar_Rekomendasi_KUR_Rekening_Bank.docx', 'Pengantar pembukaan rekening bank atau pengajuan Kredit Usaha Rakyat (KUR).', [
                    ['key' => 'bank_name', 'label' => 'Nama Bank Tujuan', 'placeholder' => 'Contoh: BRI Unit Tobadak / Bank Sulselbar'],
                ]],
                ['INTRO_PLN_PDAM', 'Surat Pengantar Pemasangan Listrik PLN / PDAM', '14_Surat_Pengantar_Pemasangan_Listrik_PLN_PDAM.docx', 'Pengantar permohonan pasang baru sambungan listrik PLN atau air bersih PDAM.', [
                    ['key' => 'utility_target', 'label' => 'Layanan (PLN / PDAM) & Daya/Kapasitas', 'placeholder' => 'Contoh: Pasang Baru Listrik PLN 900 VA'],
                ]],
                ['INTRO_SUBDISTRICT_REPORT', 'Surat Pengantar Laporan Desa ke Kecamatan', '15_Surat_Pengantar_Laporan_Desa_Ke_Kecamatan.docx', 'Surat pengantar resmi penyampaian berkas atau laporan administrasi desa ke Camat.', []],
            ]),

            // === KELOMPOK 3: FORMULIR NIKAH MODEL N1-N6 (6 LAYANAN) ===
            ...self::extraEntries('nikah', 'Formulir Nikah (N1–N6)', 'users', 54, [
                ['NIKAH_N1', 'Formulir Nikah Model N1 (Pengantar Nikah)', '01_Formulir_Nikah_Model_N1_Pengantar_Nikah.docx', 'Surat pengantar nikah resmi dari Kepala Desa untuk pendaftaran kehendak nikah di KUA.', [
                    ['key' => 'prospective_spouse_name', 'label' => 'Nama Calon Mempelai Pasangan', 'placeholder' => 'Nama lengkap calon pasangan'],
                    ['key' => 'parents_names', 'label' => 'Nama Ayah & Ibu Kandung Pemohon', 'placeholder' => 'Nama Ayah dan Nama Ibu'],
                ]],
                ['NIKAH_N2', 'Formulir Nikah Model N2 (Permohonan Kehendak Nikah)', '02_Formulir_Nikah_Model_N2_Permohonan_Kehendak_Nikah.docx', 'Permohonan kehendak nikah yang memuat jadwal hari, tanggal, jam, dan tempat akad nikah.', [
                    ['key' => 'marriage_schedule', 'label' => 'Hari, Tanggal, Jam & Tempat Akad', 'placeholder' => 'Contoh: Minggu, 27 Desember 2026 pukul 09.00 WITA di Masjid Tobadak'],
                ]],
                ['NIKAH_N3', 'Formulir Nikah Model N3 (Persetujuan Mempelai)', '03_Formulir_Nikah_Model_N3_Persetujuan_Mempelai.docx', 'Surat persetujuan kedua calon mempelai tanpa paksaan untuk melangsungkan pernikahan.', [
                    ['key' => 'prospective_spouse_name', 'label' => 'Nama Calon Pasangan', 'placeholder' => 'Nama lengkap calon suami/istri'],
                ]],
                ['NIKAH_N4', 'Formulir Nikah Model N4 (Surat Izin Orang Tua)', '04_Formulir_Nikah_Model_N4_Surat_Izin_Orang_Tua.docx', 'Surat izin resmi dari ayah/ibu/wali untuk pernikahan anak.', [
                    ['key' => 'parents_names', 'label' => 'Nama Orang Tua / Wali Pemberi Izin', 'placeholder' => 'Nama lengkap orang tua/wali'],
                ]],
                ['NIKAH_N5', 'Formulir Nikah Model N5 (Surat Keterangan Kematian Suami/Istri)', '05_Formulir_Nikah_Model_N5_Surat_Keterangan_Kematian_Suami_Istri.docx', 'Keterangan kematian suami/istri terdahulu sebagai syarat nikah kembali.', [
                    ['key' => 'deceased_spouse', 'label' => 'Nama Almarhum/ah Suami/Istri & Tahun Wafat', 'placeholder' => 'Nama pasangan terdahulu dan tanggal wafat'],
                ]],
                ['NIKAH_N6', 'Formulir Nikah Model N6 (Keterangan Tentang Orang Tua)', '06_Formulir_Nikah_Model_N6_Surat_Keterangan_Orang_Tua.docx', 'Keterangan identitas atau kematian orang tua calon mempelai.', [
                    ['key' => 'parents_names', 'label' => 'Keterangan Nama & Status Orang Tua', 'placeholder' => 'Nama ayah/ibu dan status (masih hidup / almarhum)'],
                ]],
            ]),

            // === KELOMPOK 4: SURAT PERNYATAAN & PERSETUJUAN (12 LAYANAN) ===
            'STMT_DOMICILE' => [
                'number' => 60,
                'code' => 'STMT_DOMICILE',
                'category_key' => 'pernyataan',
                'category' => 'Surat Pernyataan',
                'name' => 'Surat Pernyataan Domisili',
                'title' => 'SURAT PERNYATAAN DOMISILI',
                'description' => 'Surat pernyataan mandiri penduduk mengenai keabsahan dan tempat tinggal aktual yang tercatat di desa.',
                'icon' => 'home',
                'template_file' => '01_Surat_Pernyataan_Domisili.docx',
                'page' => 'public_service_stmt_domicile',
                'citizen_page' => 'citizen_stmt_domicile',
                'opening' => 'Saya yang bertanda tangan di bawah ini, menyatakan dengan sesungguhnya bertempat tinggal dan berdomisili pada alamat berikut:',
                'closing' => 'Surat pernyataan domisili ini saya buat dengan penuh kesadaran dan kebenaran untuk dipergunakan sebagaimana mestinya.',
            ],
            'STMT_UNMARRIED' => [
                'number' => 61,
                'code' => 'STMT_UNMARRIED',
                'category_key' => 'pernyataan',
                'category' => 'Surat Pernyataan',
                'name' => 'Surat Pernyataan Belum Menikah',
                'title' => 'SURAT PERNYATAAN BELUM MENIKAH',
                'description' => 'Surat pernyataan pribadi bermaterai mengenai status belum pernah menikah yang diketahui pemerintah desa.',
                'icon' => 'file',
                'template_file' => '02_Surat_Pernyataan_Belum_Menikah.docx',
                'page' => 'public_service_stmt_unmarried',
                'citizen_page' => 'citizen_stmt_unmarried',
                'opening' => 'Saya yang bertanda tangan di bawah ini, menyatakan dengan sebenar-benarnya mengenai status perkawinan saya:',
                'closing' => 'Sampai dengan saat ini saya belum pernah melangsungkan perkawinan secara hukum agama maupun negara. Apabila pernyataan ini tidak benar, saya bersedia dituntut sesuai hukum.',
            ],
            'STMT_POOR' => [
                'number' => 62,
                'code' => 'STMT_POOR',
                'category_key' => 'pernyataan',
                'category' => 'Surat Pernyataan',
                'name' => 'Surat Pernyataan Tidak Mampu',
                'title' => 'SURAT PERNYATAAN TIDAK MAMPU',
                'description' => 'Surat pernyataan keadaan ekonomi keluarga kurang mampu yang ditandatangani pemohon dan diregistrasi di desa.',
                'icon' => 'file',
                'template_file' => '03_Surat_Pernyataan_Tidak_Mampu.docx',
                'page' => 'public_service_stmt_poor',
                'citizen_page' => 'citizen_stmt_poor',
                'opening' => 'Saya yang bertanda tangan di bawah ini, menyatakan keadaan ekonomi keluarga saya sebagai berikut:',
                'closing' => 'Pernyataan ini dibuat dengan sesungguhnya untuk melengkapi persyaratan permohonan bantuan / keringanan biaya dan dapat dipertanggungjawabkan kebenarannya.',
            ],
            'STMT_HEIR' => [
                'number' => 63,
                'code' => 'STMT_HEIR',
                'category_key' => 'pernyataan',
                'category' => 'Surat Pernyataan',
                'name' => 'Surat Pernyataan Ahli Waris',
                'title' => 'SURAT PERNYATAAN AHLI WARIS',
                'description' => 'Surat pernyataan bersama para ahli waris atas pembagian atau penetapan hak waris yang diketahui oleh desa.',
                'icon' => 'users',
                'template_file' => '04_Surat_Pernyataan_Ahli_Waris.docx',
                'page' => 'public_service_stmt_heir',
                'citizen_page' => 'citizen_stmt_heir',
                'opening' => 'Kami yang bertanda tangan di bawah ini, selaku para ahli waris yang sah dari almarhum/almarhumah:',
                'closing' => 'Surat pernyataan bersama ahli waris ini dibuat dengan penuh tanggung jawab dan disaksikan oleh pemerintah desa untuk keperluan administrasi peninggalan pewaris.',
                'extra_fields' => [
                    ['key' => 'heir_notes', 'label' => 'Keterangan Pewaris & Daftar Ahli Waris', 'type' => 'textarea', 'placeholder' => 'Nama pewaris dan para ahli waris'],
                ],
            ],
            'STMT_RESPONSIBLE' => [
                'number' => 64,
                'code' => 'STMT_RESPONSIBLE',
                'category_key' => 'pernyataan',
                'category' => 'Surat Pernyataan',
                'name' => 'Surat Pernyataan Tanggung Jawab',
                'title' => 'SURAT PERNYATAAN TANGGUNG JAWAB',
                'description' => 'Surat pernyataan pertanggungjawaban mutlak atas kebenaran data, dokumen, atau kegiatan tertentu.',
                'icon' => 'shield',
                'template_file' => '05_Surat_Pernyataan_Tanggung_Jawab.docx',
                'page' => 'public_service_stmt_responsible',
                'citizen_page' => 'citizen_stmt_responsible',
                'opening' => 'Saya yang bertanda tangan di bawah ini, menyatakan bertanggung jawab penuh atas kebenaran data dan berkas yang disampaikan:',
                'closing' => 'Apabila terdapat kekeliruan atau ketidakbenaran, saya bersedia bertanggung jawab sepenuhnya sesuai dengan peraturan perundang-undangan yang berlaku.',
            ],
            'STMT_COMMITMENT' => [
                'number' => 65,
                'code' => 'STMT_COMMITMENT',
                'category_key' => 'pernyataan',
                'category' => 'Surat Pernyataan',
                'name' => 'Surat Pernyataan Kesanggupan',
                'title' => 'SURAT PERNYATAAN KESANGGUPAN',
                'description' => 'Surat pernyataan komitmen/kesanggupan melaksanakan kewajiban atau syarat program bantuan/pembangunan desa.',
                'icon' => 'check',
                'template_file' => '06_Surat_Pernyataan_Kesanggupan.docx',
                'page' => 'public_service_stmt_commitment',
                'citizen_page' => 'citizen_stmt_commitment',
                'opening' => 'Saya yang bertanda tangan di bawah ini, menyatakan kesanggupan untuk melaksanakan ketentuan dan kewajiban sebagai berikut:',
                'closing' => 'Surat pernyataan kesanggupan ini saya buat dengan sukarela dan tanpa paksaan untuk dipergunakan sebagaimana mestinya.',
            ],
            ...self::extraEntries('pernyataan', 'Surat Pernyataan', 'file', 66, [
                ['STMT_LAND_POSSESSION', 'Surat Pernyataan Penguasaan Fisik Bidang Tanah', '07_Surat_Pernyataan_Penguasaan_Fisik_Tanah.docx', 'Pernyataan penguasaan fisik bidang tanah (sporadik) secara terus-menerus tanpa sengketa.', [
                    ['key' => 'land_location', 'label' => 'Letak & Luas Tanah', 'placeholder' => 'Lokasi, luas (m²), dan batas tanah'],
                ]],
                ['STMT_MATTER', 'Surat Pernyataan Perihal / Keterangan Pribadi', '08_Surat_Pernyataan_Perihal.docx', 'Surat pernyataan umum untuk berbagai keperluan administratif warga bermaterai.', []],
                ['STMT_NO_DISPUTE', 'Surat Pernyataan Tidak Sengketa', '09_Surat_Pernyataan_Tidak_Sengketa.docx', 'Pernyataan bahwa objek tanah atau aset tidak sedang dalam sengketa/sitaan pihak mana pun.', [
                    ['key' => 'land_location', 'label' => 'Objek Tanah / Aset', 'placeholder' => 'Letak dan nomor persil/sertifikat'],
                ]],
                ['STMT_NEIGHBOR_CONSENT', 'Surat Pernyataan Persetujuan Tetangga / Batas', '10_Surat_Pernyataan_Persetujuan_Tetangga.docx', 'Persetujuan tetangga berbatasan untuk pembangunan, izin usaha, atau pengukuran tanah.', [
                    ['key' => 'neighbor_names', 'label' => 'Nama Tetangga Berbatasan (U/S/T/B)', 'placeholder' => 'Daftar nama pemilik lahan berbatasan'],
                ]],
                ['STMT_GRANT', 'Surat Pernyataan Hibah Tanah / Aset', '11_Surat_Pernyataan_Hibah.docx', 'Pernyataan penyerahan hibah tanah/aset dari pemberi hibah kepada penerima hibah.', [
                    ['key' => 'grantee_name', 'label' => 'Nama Penerima Hibah & Objek Hibah', 'placeholder' => 'Nama penerima dan rincian objek hibah'],
                ]],
                ['STMT_FAMILY_CONSENT', 'Surat Pernyataan Persetujuan Keluarga', '12_Surat_Pernyataan_Persetujuan_Keluarga.docx', 'Persetujuan suami/istri/keluarga untuk keperluan bekerja di luar negeri, kredit, atau pengalihan aset.', [
                    ['key' => 'consent_subject', 'label' => 'Hal yang Disetujui Keluarga', 'placeholder' => 'Contoh: Persetujuan suami/istri untuk pengajuan pembiayaan'],
                ]],
            ]),

            // === KELOMPOK 5: SURAT KUASA (4 LAYANAN) ===
            'POWER_ATT_LAND' => [
                'number' => 72,
                'code' => 'POWER_ATT_LAND',
                'category_key' => 'kuasa',
                'category' => 'Surat Kuasa',
                'name' => 'Surat Kuasa Khusus Menjual Tanah',
                'title' => 'SURAT KUASA KHUSUS MENJUAL TANAH',
                'description' => 'Pemberian kuasa khusus perwakilan transaksi atau pengurusan administrasi jual beli bidang tanah.',
                'icon' => 'home',
                'template_file' => '01_Surat_Kuasa_Khusus_Menjual_Tanah.docx',
                'page' => 'public_service_power_att_land',
                'citizen_page' => 'citizen_power_att_land',
                'opening' => 'Saya yang bertanda tangan di bawah ini selaku pemberi kuasa yang sah atas bidang tanah, memberikan kuasa khusus kepada:',
                'closing' => 'Surat kuasa khusus ini diberikan untuk mewakili pemberi kuasa dalam pengurusan administrasi penjualan bidang tanah sesuai kesepakatan.',
                'extra_fields' => [
                    ['key' => 'attorney_name', 'label' => 'Nama Penerima Kuasa', 'placeholder' => 'Nama lengkap penerima kuasa'],
                    ['key' => 'attorney_nik', 'label' => 'NIK Penerima Kuasa', 'placeholder' => '16 digit NIK penerima kuasa'],
                    ['key' => 'land_location', 'label' => 'Letak & Luas Bidang Tanah', 'placeholder' => 'Lokasi, luas, dan nomor bukti hak'],
                    ['key' => 'bank_account', 'label' => 'Rekening Penerimaan Pembayaran', 'placeholder' => 'Contoh: Bank BRI No. Rek ... a.n. Pemberi Kuasa'],
                ],
            ],
            'POWER_ATT_HEIR' => [
                'number' => 73,
                'code' => 'POWER_ATT_HEIR',
                'category_key' => 'kuasa',
                'category' => 'Surat Kuasa',
                'name' => 'Surat Kuasa Khusus Ahli Waris',
                'title' => 'SURAT KUASA KHUSUS AHLI WARIS',
                'description' => 'Pemberian kuasa khusus dari seluruh ahli waris kepada salah seorang perwakilan keluarga.',
                'icon' => 'users',
                'template_file' => '02_Surat_Kuasa_Khusus_Ahli_Waris.docx',
                'page' => 'public_service_power_att_heir',
                'citizen_page' => 'citizen_power_att_heir',
                'opening' => 'Kami yang bertanda tangan di bawah ini selaku seluruh ahli waris yang sah, memberikan kuasa khusus kepada salah satu perwakilan ahli waris berikut:',
                'closing' => 'Surat kuasa ahli waris ini dibuat untuk mewakili para ahli waris dalam pengurusan hak waris pada instansi yang berwenang.',
                'extra_fields' => [
                    ['key' => 'attorney_name', 'label' => 'Nama Penerima Kuasa', 'placeholder' => 'Nama lengkap ahli waris penerima kuasa'],
                    ['key' => 'attorney_nik', 'label' => 'NIK Penerima Kuasa', 'placeholder' => '16 digit NIK'],
                    ['key' => 'heir_notes', 'label' => 'Keterangan Pewaris & Daftar Ahli Waris', 'type' => 'textarea', 'placeholder' => 'Nama pewaris dan para ahli waris'],
                ],
            ],
            'POWER_ATT_DOCS' => [
                'number' => 74,
                'code' => 'POWER_ATT_DOCS',
                'category_key' => 'kuasa',
                'category' => 'Surat Kuasa',
                'name' => 'Surat Kuasa Pengambilan Dokumen',
                'title' => 'SURAT KUASA PENGAMBILAN DOKUMEN',
                'description' => 'Pemberian kuasa perwakilan pengambilan berkas/dokumen kependudukan resmi di kantor desa atau instansi lain.',
                'icon' => 'file',
                'template_file' => '03_Surat_Kuasa_Khusus_Pengambilan_Dokumen.docx',
                'page' => 'public_service_power_att_docs',
                'citizen_page' => 'citizen_power_att_docs',
                'opening' => 'Saya yang bertanda tangan di bawah ini karena berhalangan hadir, memberikan kuasa khusus pengambilan dokumen kepada:',
                'closing' => 'Surat kuasa ini berlaku khusus untuk pengambilan berkas/dokumen tersebut di atas dan menandatangani tanda terima resmi.',
                'extra_fields' => [
                    ['key' => 'attorney_name', 'label' => 'Nama Penerima Kuasa', 'placeholder' => 'Nama lengkap penerima kuasa'],
                    ['key' => 'attorney_nik', 'label' => 'NIK Penerima Kuasa', 'placeholder' => '16 digit NIK'],
                    ['key' => 'doc_type', 'label' => 'Jenis Dokumen yang Diambil', 'placeholder' => 'Contoh: KTP-el, KK, Akta Kelahiran, atau Ijazah'],
                ],
            ],
            ...self::extraEntries('kuasa', 'Surat Kuasa', 'file', 75, [
                ['POWER_ATT_GENERAL', 'Surat Kuasa Umum', '04_Surat_Kuasa_Umum.docx', 'Pemberian kuasa umum untuk pengurusan administrasi warga yang berhalangan hadir.', [
                    ['key' => 'attorney_name', 'label' => 'Nama Penerima Kuasa', 'placeholder' => 'Nama lengkap penerima kuasa'],
                    ['key' => 'attorney_nik', 'label' => 'NIK Penerima Kuasa', 'placeholder' => '16 digit NIK'],
                ]],
            ]),

            // === KELOMPOK 6: SURAT REKOMENDASI & IZIN (4 LAYANAN) ===
            ...self::extraEntries('rekomendasi', 'Rekomendasi & Izin', 'shield', 76, [
                ['REC_PROPOSAL', 'Surat Rekomendasi Proposal / Bantuan', '01_Surat_Rekomendasi_Proposal_Bantuan.docx', 'Rekomendasi Kepala Desa atas pengajuan proposal kelompok tani, UMKM, atau lembaga masyarakat.', [
                    ['key' => 'proposal_title', 'label' => 'Judul Proposal & Nama Kelompok/Lembaga', 'placeholder' => 'Contoh: Proposal Bantuan Alsintan Poktan Tunas Harapan'],
                    ['key' => 'target_agency', 'label' => 'Instansi Tujuan Proposal', 'placeholder' => 'Contoh: Dinas Pertanian Kab. Mamuju Tengah'],
                ]],
                ['REC_FUEL_SUBSIDY', 'Surat Rekomendasi Pembelian BBM Subsidi', '02_Surat_Rekomendasi_Pembelian_BBM_Subsidi.docx', 'Rekomendasi pembelian BBM bersubsidi bagi petani, nelayan, atau pelaku usaha mikro desa.', [
                    ['key' => 'equipment_type', 'label' => 'Jenis Mesin / Alat (Traktor / Kapal Nelayan)', 'placeholder' => 'Contoh: Perahu Motor Tempel 15 PK'],
                    ['key' => 'fuel_quota', 'label' => 'Kebutuhan & Jenis BBM', 'placeholder' => 'Contoh: Solar 100 Liter / Bulan di SPBU Tobadak'],
                ]],
                ['PERMIT_RESEARCH', 'Surat Izin Penelitian / KKN Mahasiswa', '03_Surat_Izin_Penelitian_KKN_Mahasiswa.docx', 'Pemberian izin penelitian, survei lapangan, atau Kuliah Kerja Nyata (KKN) di wilayah desa.', [
                    ['key' => 'institution_name', 'label' => 'Asal Kampus / Instansi & Judul Kegiatan', 'placeholder' => 'Contoh: Universitas Hasanuddin - KKN Tematik'],
                    ['key' => 'research_period', 'label' => 'Jangka Waktu Pelaksanaan', 'placeholder' => 'Contoh: 1 Januari – 15 Februari 2027'],
                ]],
                ['PERMIT_ASSET_LOAN', 'Surat Izin Pinjam Pakai Aset / Fasilitas Desa', '04_Surat_Izin_Pinjam_Pakai_Aset_Desa.docx', 'Izin peminjaman aula, lapangan, tenda, atau aset desa untuk kegiatan warga/lembaga.', [
                    ['key' => 'asset_name', 'label' => 'Nama Aset / Fasilitas Desa', 'placeholder' => 'Contoh: Aula Balai Desa Tobadak / Lapangan Merdeka'],
                    ['key' => 'loan_period', 'label' => 'Tanggal & Jam Peminjaman', 'placeholder' => 'Contoh: 20 Desember 2026 pukul 08.00–17.00 WITA'],
                ]],
            ]),

            // === KELOMPOK 7: SURAT PERJANJIAN & KESEPAKATAN (5 LAYANAN) ===
            ...self::extraEntries('perjanjian', 'Perjanjian & Kesepakatan', 'document', 80, [
                ['AGREE_MUTUAL', 'Surat Kesepakatan Bersama', '01_Surat_Kesepakatan_Bersama.docx', 'Kesepakatan bersama antar warga/pihak dalam penyelesaian masalah atau kerja sama sosial.', [
                    ['key' => 'second_party_name', 'label' => 'Nama & NIK Pihak Kedua', 'placeholder' => 'Nama lengkap dan NIK pihak kedua'],
                    ['key' => 'agreement_scope', 'label' => 'Pokok Kesepakatan', 'type' => 'textarea', 'placeholder' => 'Uraikan poin kesepakatan kedua belah pihak'],
                ]],
                ['AGREE_SALE', 'Surat Perjanjian Jual Beli', '02_Surat_Perjanjian_Jual_Beli.docx', 'Perjanjian jual beli tanah, hasil kebun, atau barang bernilai yang diregister di desa.', [
                    ['key' => 'second_party_name', 'label' => 'Nama & NIK Pihak Pembeli (Pihak Kedua)', 'placeholder' => 'Nama lengkap dan NIK pembeli'],
                    ['key' => 'object_detail', 'label' => 'Objek & Nilai Transaksi Jual Beli', 'placeholder' => 'Uraikan objek dan nilai harga jual beli'],
                ]],
                ['AGREE_RENT', 'Surat Perjanjian Sewa Menyewa', '03_Surat_Perjanjian_Sewa_Menyewa.docx', 'Perjanjian sewa menyewa lahan, rumah, atau kios antara pemilik dan penyewa.', [
                    ['key' => 'second_party_name', 'label' => 'Nama & NIK Penyewa (Pihak Kedua)', 'placeholder' => 'Nama lengkap dan NIK penyewa'],
                    ['key' => 'rent_detail', 'label' => 'Objek Sewa, Jangka Waktu & Nilai Sewa', 'placeholder' => 'Contoh: Kios Pasar Desa selama 1 tahun senilai Rp 6.000.000'],
                ]],
                ['AGREE_PROFIT_SHARE', 'Surat Perjanjian Bagi Hasil', '04_Surat_Perjanjian_Bagi_Hasil.docx', 'Perjanjian pengelolaan lahan pertanian/perkebunan/tambak dengan skema bagi hasil.', [
                    ['key' => 'second_party_name', 'label' => 'Nama & NIK Penggarap (Pihak Kedua)', 'placeholder' => 'Nama lengkap dan NIK penggarap'],
                    ['key' => 'share_ratio', 'label' => 'Objek Lahan & Persentase Bagi Hasil', 'placeholder' => 'Contoh: Kebun Sawit 2 Ha, bagi hasil 60:40'],
                ]],
                ['AGREE_COOPERATION', 'Surat Kesepakatan Kerjasama', '05_Surat_Kesepakatan_Kerjasama.docx', 'Naskah kesepakatan kerja sama usaha atau program antar warga/BUMDes/mitra.', [
                    ['key' => 'second_party_name', 'label' => 'Nama Mitra / Pihak Kedua', 'placeholder' => 'Nama instansi/perorangan mitra'],
                    ['key' => 'coop_scope', 'label' => 'Ruang Lingkup & Masa Berlaku Kerjasama', 'placeholder' => 'Uraikan ruang lingkup dan durasi kerja sama'],
                ]],
            ]),
        ];

        foreach ($items as $code => &$item) {
            [$letterCode, $classificationCode] = self::LETTER_CODE_META[$code] ?? [$code, '400.12.2.1'];
            $item['letter_code'] = $letterCode;
            $item['classification_code'] = $classificationCode;
        }
        unset($item);

        return $items;
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string, 3: string, 4: array<int, array<string, string>>}>  $defs
     * @return array<string, array<string, mixed>>
     */
    private static function extraEntries(string $categoryKey, string $categoryLabel, string $icon, int $startNumber, array $defs): array
    {
        $entries = [];
        $num = $startNumber;

        foreach ($defs as [$code, $name, $templateFile, $description, $extraFields]) {
            $slug = strtolower($code);
            $opening = match ($categoryKey) {
                'pengantar' => "Dengan hormat, Pemerintah Desa memberikan surat pengantar {$name} kepada warga dengan identitas berikut:",
                'nikah' => "Yang bertanda tangan di bawah ini menerangkan data permohonan pernikahan ({$name}) atas warga berikut:",
                'pernyataan' => 'Saya yang bertanda tangan di bawah ini menyatakan dengan sebenar-benarnya:',
                'kuasa' => 'Saya yang bertanda tangan di bawah ini selaku Pemberi Kuasa, memberikan kuasa kepada:',
                'rekomendasi' => "Yang bertanda tangan di bawah ini, Kepala Desa, memberikan rekomendasi/izin ({$name}) kepada:",
                'perjanjian' => "Pada hari ini kami yang bertanda tangan di bawah ini sepakat mengikatkan diri dalam {$name}:",
                default => 'Yang bertanda tangan di bawah ini menerangkan bahwa penduduk dengan identitas berikut:',
            };

            $closing = match ($categoryKey) {
                'pengantar' => 'Demikian surat pengantar ini dibuat untuk dipergunakan pada instansi terkait sebagaimana mestinya.',
                'nikah' => 'Demikian formulir keterangan nikah ini dibuat dengan sesungguhnya untuk proses pendaftaran perkawinan di KUA / Catatan Sipil.',
                'pernyataan' => 'Demikian surat pernyataan ini dibuat dengan penuh kesadaran dan tanggung jawab tanpa paksaan dari pihak mana pun.',
                'kuasa' => 'Demikian surat kuasa ini dibuat untuk dipergunakan sebagaimana mestinya.',
                'rekomendasi' => 'Demikian surat rekomendasi/izin ini diterbitkan untuk dapat dipergunakan sebagaimana mestinya.',
                'perjanjian' => 'Demikian surat perjanjian/kesepakatan ini dibuat rangkap secukupnya untuk ditaati oleh kedua belah pihak dan diketahui Pemerintah Desa.',
                default => 'Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.',
            };

            $entries[$code] = [
                'number' => $num++,
                'code' => $code,
                'category_key' => $categoryKey,
                'category' => $categoryLabel,
                'name' => $name,
                'title' => mb_strtoupper($name),
                'description' => $description,
                'icon' => $icon,
                'template_file' => $templateFile,
                'page' => 'public_service_'.$slug,
                'citizen_page' => 'citizen_'.$slug,
                'opening' => $opening,
                'closing' => $closing,
                'extra_fields' => $extraFields,
            ];
        }

        return $entries;
    }

    public static function find(string $code): ?array
    {
        return self::all()[$code] ?? null;
    }

    public static function codes(): array
    {
        return array_keys(self::all());
    }

    public static function titleFor(string $code): string
    {
        return self::find($code)['title'] ?? str_replace('_', ' ', $code);
    }

    public static function nameFor(string $code): string
    {
        return self::find($code)['name'] ?? $code;
    }

    public static function classificationFor(string $code, string $fallback = '000.1.2'): string
    {
        return self::LETTER_CODE_META[$code][1] ?? $fallback;
    }
}
