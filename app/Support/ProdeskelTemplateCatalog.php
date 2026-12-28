<?php

namespace App\Support;

/**
 * Definisi baris standar Format Profil Desa dan Kelurahan (Prodeskel)
 * sesuai Permendagri & diselaraskan dengan UU No. 3 Tahun 2024 serta PP No. 16 Tahun 2026.
 */
class ProdeskelTemplateCatalog
{
    public static function foodCropCommodities(): array
    {
        return [
            'Jagung', 'Kacang Kedelai', 'Kacang Panjang', 'Kacang Tanah', 'Kacang Merah',
            'Padi Sawah', 'Padi Ladang', 'Ubi Kayu', 'Ubi Jalar', 'Cabe', 'Bawang Merah',
            'Bawang Putih', 'Tomat', 'Sawi', 'Kentang', 'Kubis', 'Mentimun', 'Buncis',
            'Brokoli', 'Terong', 'Bayam', 'Kangkung', 'Kacang Turis', 'Umbi-umbian Lain',
            'Selada', 'Talas', 'Wortel', 'Tumpang Sari',
        ];
    }

    public static function fruitCommodities(): array
    {
        return [
            'Jeruk', 'Alpukat', 'Mangga', 'Rambutan', 'Manggis', 'Salak', 'Apel',
            'Pepaya', 'Belimbing', 'Durian', 'Sawo', 'Duku', 'Kokosan', 'Pisang',
            'Markisa', 'Lengkeng', 'Semangka', 'Limau', 'Jeruk Nipis', 'Melon',
            'Jambu Air', 'Nangka', 'Sirsak', 'Kedondong', 'Anggur', 'Melinjo',
            'Nenas', 'Jambu Klutuk', 'Murbei',
        ];
    }

    public static function medicinalPlants(): array
    {
        return [
            'Jahe', 'Kunyit', 'Lengkuas', 'Mengkudu', 'Daun Dewa', 'Kumis Kucing',
            'Buah Merah', 'Sambiloto', 'Temulawak', 'Temu Hitam', 'Temu Putih',
            'Temu Putri', 'Temu Kunci', 'Daun Sirih', 'Kayu Manis', 'Daun Sereh',
            'Mahkota Dewa', 'Akar Wangi', 'Kencur', 'Jamur',
        ];
    }

    public static function plantationCommodities(): array
    {
        return [
            'Kelapa', 'Kelapa Sawit', 'Kopi', 'Cengkeh', 'Coklat / Kakao', 'Pinang',
            'Lada', 'Karet', 'Jambu Mete', 'Tembakau', 'Pala', 'Vanili', 'Jarak Pagar',
            'Jarak Kepyar', 'Tebu', 'Kapuk', 'Kemiri', 'Teh',
        ];
    }

    public static function forestProducts(): array
    {
        return [
            ['Kayu', 'M³/th'], ['Madu Lebah', 'liter/th'], ['Rotan', 'Ton/th'], ['Damar', 'Ton/th'],
            ['Bambu', 'M³/th'], ['Jati', 'M³/th'], ['Nilam', 'Ton/th'], ['Lontar', 'Ton/th'],
            ['Sagu', 'Ton/th'], ['Enau', 'Ton/th'], ['Mahoni', 'M³/th'], ['Cemara', 'M³/th'],
            ['Kayu Cendana', 'Ton/th'], ['Kayu Gaharu', 'Ton/th'], ['Sarang Burung', 'Ton/th'],
            ['Meranti', 'M³/th'], ['Kayu Besi', 'M³/th'], ['Kayu Ulin', 'M³/th'],
            ['Kemenyan', 'Ton/th'], ['Gambir', 'Ton/th'], ['Minyak Kayu Putih', 'Ton/th'],
            ['Gula Enau', 'Ton/th'], ['Gula Lontar', 'Ton/th'], ['Arang', 'Ton/th'], ['Jati Belanda', 'M³/th'],
        ];
    }

    public static function livestockTypes(): array
    {
        return [
            'Sapi', 'Kerbau', 'Babi', 'Ayam Kampung', 'Ayam Broiler', 'Bebek', 'Kuda',
            'Kambing', 'Domba', 'Angsa', 'Burung Puyuh', 'Kelinci', 'Burung Walet',
            'Anjing', 'Kucing', 'Ular Kobra', 'Burung Unta', 'Ular Piton',
            'Burung Cendrawasih', 'Burung Kakatua', 'Burung Beo', 'Burung Merak',
            'Burung Langka Lainnya', 'Buaya',
        ];
    }

    public static function fishTypes(): array
    {
        return [
            'Tuna', 'Salmon', 'Hiu', 'Kakap', 'Tenggiri', 'Jambal', 'Pari', 'Kuwe',
            'Belanak', 'Cumi', 'Gurita', 'Sarden', 'Bawal', 'Baronang', 'Kembung',
            'Ikan Ekor Kuning', 'Kerapu/Sunuk', 'Teripang', 'Barabara', 'Cucut', 'Layur',
            'Ayam-ayam', 'Udang/Lobster', 'Tembang', 'Bandeng', 'Nener', 'Kerang',
            'Kepiting', 'Mas', 'Rajungan', 'Mujair', 'Lele', 'Gabus', 'Patin', 'Nila',
            'Sepat', 'Gurame', 'Belut', 'Penyu', 'Rumput Laut', 'Kodok', 'Katak',
        ];
    }

    public static function mineralTypes(): array
    {
        return [
            'Batu Kali', 'Batu Gunung', 'Batu Kapur', 'Pasir', 'Emas', 'Nikel', 'Belerang',
            'Batu Marmer', 'Batu Cadas', 'Batu Apung', 'Pasir Kwarsa', 'Batubara',
            'Batu Granit', 'Batu Gamping', 'Mangan', 'Batu Trass', 'Batu Putih',
            'Pasir Batu', 'Pasir Besi', 'Batu Gips', 'Minyak Bumi', 'Gas Alam',
            'Kulit Kerang', 'Timah', 'Tanah Garam', 'Biji Besi', 'Uranium', 'Bauksit', 'Tanah Liat',
        ];
    }

    public static function marketingChannels(): array
    {
        return [
            'Dijual langsung ke konsumen',
            'Dijual ke pasar',
            'Dijual melalui KUD / BUMDes',
            'Dijual melalui tengkulak',
            'Dijual melalui pengecer',
            'Dijual ke lumbung desa/kelurahan',
            'Tidak dijual (konsumsi sendiri)',
        ];
    }

    public static function tourismSiteTypes(): array
    {
        return [
            'Laut (Wisata Pulau, Taman Laut, Situs Sejarah Bahari, Pantai)',
            'Danau (Wisata Air, Hutan Wisata, Situs Purbakala)',
            'Gunung (Wisata Hutan, Taman Nasional, Bumi Perkemahan)',
            'Agrowisata',
            'Hutan Khusus',
            'Goa',
            'Cagar Budaya',
            'Arung Jeram',
            'Situs Sejarah dan Museum',
            'Air Terjun',
            'Padang Savana',
        ];
    }

    public static function ethnicGroups(): array
    {
        return [
            'Aceh', 'Batak', 'Nias', 'Mentawai', 'Melayu', 'Minang', 'Kubu', 'Anak Dalam',
            'Badui', 'Betawi', 'Sunda', 'Jawa', 'Madura', 'Bali', 'Banjar', 'Dayak',
            'Bugis', 'Makassar', 'Mandar', 'Sasak', 'Ambon', 'Minahasa', 'Flores', 'Papua',
            'Timor', 'Sabu', 'Rote', 'Sumba', 'Ternate', 'Tolaki', 'Buton', 'Muna',
            'Mikongga', 'Wanci', 'Alor', 'Benoa', 'Tunjung', 'Mbojo', 'Samawa', 'Tionghoa',
            'Etnis Lainnya',
        ];
    }

    public static function developmentPotentialSectors(): array
    {
        return [
            'Potensi Tanaman Pangan',
            'Potensi Tanaman Apotik Hidup',
            'Potensi Perkebunan',
            'Potensi Kehutanan',
            'Potensi Peternakan',
            'Potensi Perikanan',
            'Potensi Pertambangan',
            'Potensi Jasa dan Perdagangan',
            'Potensi Industri',
            'Potensi Wisata',
            'Potensi Persawahan',
            'Potensi Komoditi Buah-buahan',
        ];
    }

    public static function villageTypologies(): array
    {
        return [
            'Desa/Kelurahan Persawahan',
            'Desa/Kelurahan Perladangan',
            'Desa/Kelurahan Perkebunan',
            'Desa/Kelurahan Peternakan',
            'Desa/Kelurahan Nelayan',
            'Desa/Kelurahan Pertambangan',
            'Desa/Kelurahan Kerajinan & Industri Kecil',
            'Desa/Kelurahan Industri Sedang dan Besar',
            'Desa/Kelurahan Jasa dan Perdagangan',
            'Desa/Kelurahan Pariwisata',
        ];
    }

    public static function pdrbSectors(): array
    {
        return [
            'A. Subsektor Pertanian (Padi, Palawija, Hortikultura)' => [
                'Luas tanaman tahun ini (Ha)', 'Nilai produksi tahun ini (Rp)',
                'Biaya pemupukan (Rp)', 'Biaya bibit (Rp)', 'Biaya obat (Rp)', 'Biaya lainnya (Rp)',
            ],
            'B. Subsektor Perkebunan' => [
                'Luas tanaman tahun ini (Ha)', 'Nilai produksi tahun ini (Rp)',
                'Biaya pemupukan (Rp)', 'Biaya bibit (Rp)', 'Biaya obat (Rp)', 'Biaya lainnya (Rp)',
            ],
            'C. Subsektor Peternakan' => [
                'Total nilai produksi tahun ini (Rp)', 'Total nilai bahan baku yang digunakan (Rp)',
                'Total nilai bahan penolong yang digunakan (Rp)', 'Jumlah total ternak tahun ini (Ekor)',
            ],
            'D. Subsektor Perikanan' => [
                'Total nilai produksi tahun ini (Rp)', 'Total nilai bahan baku yang digunakan (Rp)',
                'Total nilai bahan penolong yang digunakan (Rp)', 'Total biaya antara yang dihabiskan (Rp)',
                'Total jumlah jenis usaha perikanan',
            ],
            'E. Sektor Pertambangan dan Galian' => [
                'Total nilai produksi tahun ini (Rp)', 'Total nilai bahan baku (Rp)',
                'Total nilai bahan penolong (Rp)', 'Total biaya antara (Rp)', 'Jumlah jenis bahan tambang dan galian',
            ],
            'F. Sektor Kerajinan' => [
                'Total nilai produksi (Rp)', 'Total nilai bahan baku (Rp)',
                'Total nilai bahan penolong (Rp)', 'Total biaya antara (Rp)', 'Total jenis kerajinan rumah tangga',
            ],
            'G. Sektor Industri Pengolahan (Pakaian, Pangan, Migas, Non-Migas)' => [
                'Total nilai produksi tahun ini (Rp)', 'Total nilai bahan baku (Rp)',
                'Total nilai bahan penolong (Rp)', 'Total biaya antara (Rp)', 'Total jumlah jenis industri',
            ],
            'H. Subsektor Kehutanan' => [
                'Total nilai produksi (Rp)', 'Total nilai bahan baku (Rp)',
                'Total nilai bahan penolong (Rp)', 'Total biaya antara (Rp)',
            ],
            'I. Sektor Perdagangan, Hotel dan Restoran' => [
                'Total nilai transaksi perdagangan besar & eceran (Rp)', 'Total nilai aset perdagangan (Rp)',
                'Jumlah penginapan / akomodasi (Unit)', 'Jumlah restoran / rumah makan (Unit)',
                'Total pendapatan yang diperoleh (Rp)',
            ],
            'J. Sektor Bangunan / Konstruksi' => [
                'Jumlah bangunan tahun ini (Unit)', 'Biaya pemeliharaan yang dikeluarkan (Rp)',
                'Total nilai bangunan yang ada (Rp)', 'Biaya antara lainnya (Rp)',
            ],
            'K. Sektor Keuangan, Persewaan dan Jasa Perusahaan' => [
                'Jumlah transaksi perbankan (Unit)', 'Jumlah nilai transaksi perbankan (Rp)',
                'Jumlah lembaga keuangan bukan bank (Unit)', 'Jumlah usaha persewaan bangunan & tanah (Unit)',
                'Total nilai persewaan yang dicapai (Rp)',
            ],
            'L. Sektor Jasa-Jasa (Pemerintahan, Swasta, Sosial, Perorangan)' => [
                'Jumlah jenis jasa pelayanan pemerintahan', 'Nilai transaksi pelayanan pemerintahan (Rp)',
                'Jumlah usaha jasa pelayanan sosial', 'Jumlah jenis jasa pelayanan perorangan & rumah tangga',
            ],
            'M. Sektor Angkutan dan Komunikasi' => [
                'Jumlah jenis kegiatan pengangkutan', 'Jumlah total kendaraan angkutan (Unit)',
                'Nilai total transaksi pengangkutan (Rp)', 'Jumlah kegiatan informasi & telekomunikasi',
                'Nilai transaksi informasi & telekomunikasi (Rp)',
            ],
            'N. Sektor Listrik, Gas dan Air Minum' => [
                'Jumlah kegiatan pembangkit & penyaluran listrik', 'Nilai produksi & transaksi listrik (Rp)',
                'Jumlah kegiatan penyediaan gas', 'Jumlah kegiatan penyediaan & penyaluran air minum',
                'Nilai produksi & transaksi air minum (Rp)',
            ],
        ];
    }

    public static function diseaseOutbreaks(): array
    {
        return ['Muntaber', 'Demam Berdarah', 'Kolera', 'Polio', 'Cikungunya', 'Flu Burung', 'Busung Lapar', 'Kelaparan'];
    }

    public static function chronicDiseases(): array
    {
        return ['Jantung', 'Liver', 'Paru-paru', 'Kanker', 'Stroke', 'Diabetes Melitus', 'Ginjal', 'Malaria', 'Lepra/Kusta', 'HIV/AIDS', 'Gila/Stress', 'TBC', 'ISPA', 'Asma'];
    }

    public static function securityCategories(): array
    {
        return [
            'A. Konflik SARA' => [
                'Kasus konflik pada tahun ini',
                'Kasus konflik SARA pada tahun ini',
                'Jumlah kasus pertengkaran/perkelahian antar tetangga',
                'Jumlah kasus pertengkaran/perkelahian antar RT/RW',
                'Jumlah konflik antar masyarakat pendatang dengan penduduk asli',
                'Jumlah konflik antara masyarakat dengan pemerintah',
                'Jumlah konflik antara masyarakat dengan perusahaan',
                'Jumlah korban luka/meninggal akibat konflik SARA',
                'Jumlah pelaku konflik yang diadili/diproses secara hukum',
            ],
            'B. Perkelahian' => [
                'Kasus perkelahian yang terjadi pada tahun ini',
                'Kasus perkelahian yang menimbulkan korban jiwa',
                'Kasus perkelahian yang menimbulkan luka parah',
                'Kasus perkelahian yang menimbulkan kerugian material',
                'Jumlah pelaku yang diadili atau diproses secara hukum',
            ],
            'C. Pencurian & Penyerobotan Tanah' => [
                'Kasus pencurian dan perampokan pada tahun ini',
                'Jumlah pencurian dengan kekerasan senjata api',
                'Kasus penjarahan dan penyerobotan tanah',
                'Jumlah pelaku yang diadili atau diproses secara hukum',
            ],
            'D. Perjudian, Penipuan, Miras & Narkoba' => [
                'Jumlah penduduk yang memiliki kebiasaan berjudi',
                'Jumlah kasus penipuan dan/atau penggelapan',
                'Jumlah kasus sengketa warisan, jual beli, dan utang piutang',
                'Jumlah warung/toko yang menyediakan miras',
                'Jumlah kasus mabuk/kematian akibat miras & narkoba',
                'Jumlah pelaku miras & narkoba yang diproses secara hukum',
            ],
            'E. Pembunuhan, Penculikan, Kejahatan Seksual & KDRT' => [
                'Jumlah kasus pembunuhan / bunuh diri pada tahun ini',
                'Jumlah kasus penculikan',
                'Jumlah kasus kejahatan seksual / perkosaan',
                'Jumlah kasus kekerasan dalam rumah tangga (suami/istri/anak/orang tua)',
                'Jumlah kasus teror, intimidasi, dan selebaran gelap',
            ],
        ];
    }

    public static function communityEducationInstitutions(): array
    {
        return [
            ['Jumlah perpustakaan desa/kelurahan', 'Unit'],
            ['Jumlah taman bacaan desa/kelurahan', 'Unit'],
            ['Jumlah perpustakaan keliling', 'Unit'],
            ['Jumlah sanggar belajar', 'Unit'],
            ['Jumlah kegiatan lembaga pendidikan luar sekolah', 'Kegiatan'],
            ['Jumlah kelompok belajar Paket A', 'Kelompok'],
            ['Jumlah peserta ujian Paket A', 'Orang'],
            ['Jumlah kelompok belajar Paket B', 'Kelompok'],
            ['Jumlah peserta ujian Paket B', 'Orang'],
            ['Jumlah kelompok belajar Paket C', 'Kelompok'],
            ['Jumlah peserta ujian Paket C', 'Orang'],
            ['Jumlah lembaga kursus keterampilan', 'Unit'],
            ['Jumlah peserta kursus keterampilan', 'Orang'],
        ];
    }

    public static function mutualAidActivities(): array
    {
        return [
            'Pembangunan rumah',
            'Pengolahan tanah',
            'Pembiayaan pendidikan anak sekolah/kuliah/kursus',
            'Pemeliharaan fasilitas umum dan fasilitas sosial/prasarana dan sarana',
            'Pemberian modal usaha',
            'Pengerjaan sawah dan kebun',
            'Penangkapan ikan dan usaha peternakan lainnya',
            'Menjaga ketertiban, ketenteraman dan keamanan',
            'Peristiwa kematian',
            'Menjaga kebersihan desa/kelurahan',
            'Membangun jalan/jembatan/saluran air/irigasi',
            'Memberantas sarang nyamuk dan kesehatan lingkungan lainnya',
            'Kerjasama antar desa/kelurahan',
            'Penyelesaian konflik oleh masyarakat sendiri',
            'Menolong keluarga tidak mampu dan fakir miskin',
            'Penanggulangan bencana dan bulan bakti gotong royong',
        ];
    }
}
