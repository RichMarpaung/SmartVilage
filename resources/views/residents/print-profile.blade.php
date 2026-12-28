<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Informasi Penduduk - {{ $resident->nik }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 15mm 15mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }
        .header h3 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header h2 {
            margin: 2px 0;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #065f46;
        }
        .header p {
            margin: 1px 0;
            font-size: 7.5pt;
            color: #475569;
        }
        .doc-title {
            text-align: center;
            margin: 8px 0 12px 0;
        }
        .doc-title h4 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .doc-title span {
            font-size: 8pt;
            color: #475569;
        }
        .section-box {
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .section-header {
            background-color: #f1f5f9;
            padding: 4px 8px;
            font-weight: bold;
            font-size: 8.5pt;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            text-transform: uppercase;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
        }
        .grid-table td {
            padding: 3px 6px;
            vertical-align: top;
            font-size: 8pt;
        }
        .grid-table td.label {
            width: 21%;
            color: #475569;
        }
        .grid-table td.colon {
            width: 2%;
            text-align: center;
        }
        .grid-table td.value {
            width: 27%;
            font-weight: 600;
            color: #0f172a;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background-color: #f8fafc;
            border-bottom: 1px solid #cbd5e1;
            border-right: 1px solid #e2e8f0;
            padding: 4px 5px;
            font-size: 7.5pt;
            font-weight: bold;
            color: #334155;
            text-align: left;
        }
        .data-table td {
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            padding: 3.5px 5px;
            font-size: 7.5pt;
            vertical-align: top;
        }
        .data-table th:last-child,
        .data-table td:last-child {
            border-right: none;
        }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: bold;
            background: #e2e8f0;
            color: #0f172a;
        }
        .badge-emerald {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-amber {
            background: #fef3c7;
            color: #92400e;
        }
        .footer-sign {
            margin-top: 16px;
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .footer-sign td {
            width: 50%;
            vertical-align: top;
            font-size: 8pt;
        }
        .sign-box {
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $genderLabels = ['MALE' => 'Laki-laki', 'FEMALE' => 'Perempuan'];
        $religionLabels = ['ISLAM'=>'Islam','PROTESTANT'=>'Kristen Protestan','CATHOLIC'=>'Katolik','HINDU'=>'Hindu','BUDDHIST'=>'Buddha','CONFUCIAN'=>'Konghucu','BELIEF'=>'Kepercayaan'];
        $maritalLabels = ['SINGLE'=>'Belum Kawin','MARRIED'=>'Kawin','DIVORCED'=>'Cerai Hidup','WIDOWED'=>'Cerai Mati'];
        $marriageRegistrationLabels = ['UNKNOWN'=>'Belum Diketahui','NOT_APPLICABLE'=>'Tidak Berlaku','REGISTERED'=>'Tercatat','UNREGISTERED'=>'Belum Tercatat'];
        $relationshipLabels = ['HEAD'=>'Kepala Keluarga','HUSBAND'=>'Suami','WIFE'=>'Istri','CHILD'=>'Anak','ADOPTED_CHILD'=>'Anak Angkat','DOMESTIC_HELPER'=>'Pembantu','CHILD_IN_LAW'=>'Menantu','GRANDCHILD'=>'Cucu','PARENT'=>'Orang Tua','PARENT_IN_LAW'=>'Mertua','RELATIVE'=>'Famili Lain','OTHER'=>'Lainnya'];
        $educationLabels = ['NONE'=>'Tidak/Belum Sekolah','NO_SCHOOL'=>'Tidak/Belum Sekolah','ELEMENTARY'=>'SD/Sederajat','JUNIOR_HIGH'=>'SMP/Sederajat','SENIOR_HIGH'=>'SMA/Sederajat','DIPLOMA'=>'Diploma','BACHELOR'=>'Sarjana','POSTGRADUATE'=>'Pascasarjana','MASTER'=>'Magister','DOCTORATE'=>'Doktor'];
        $employmentStatusLabels = ['EMPLOYED' => 'Bekerja / Berpenghasilan', 'UNEMPLOYED' => 'Tidak / Belum Bekerja', 'STUDENT' => 'Pelajar / Mahasiswa', 'HOMEMAKER' => 'Mengurus Rumah Tangga', 'RETIRED' => 'Pensiunan'];
        $citizenshipLabels = ['INDONESIAN_CITIZEN'=>'Warga Negara Indonesia','FOREIGN_CITIZEN'=>'Warga Negara Asing'];
        $residentStatusLabels = ['PERMANENT'=>'Penduduk Tetap','TEMPORARY'=>'Penduduk Sementara'];
        $lifeStatusLabels = ['ALIVE' => 'Hidup', 'DECEASED' => 'Meninggal Dunia', 'MOVED' => 'Pindah'];

        $village = $resident->village;
        $district = $village?->district;
        $regency = $district?->regency;
        $province = $regency?->province;

        $decileRecords = $resident->familyCard?->decileRecords ?? collect();
        $verifiedDecile = $decileRecords->firstWhere('status', 'VERIFIED');
        $pendingDecile = ! $verifiedDecile ? $decileRecords->firstWhere('status', 'PENDING') : null;
        $decileText = $verifiedDecile
            ? ($verifiedDecile->value_type === 'DECILE' ? 'Desil '.$verifiedDecile->decile : 'Di luar cakupan 1–10')
            : ($pendingDecile
                ? ($pendingDecile->value_type === 'DECILE' ? 'Desil '.$pendingDecile->decile.' (Menunggu Verifikasi)' : 'Di luar cakupan (Menunggu Verifikasi)')
                : 'Belum tercatat');
    @endphp

    <div class="header">
        <h3>PEMERINTAH {{ strtoupper($regency?->name ?? 'KABUPATEN') }}</h3>
        <h3>KECAMATAN {{ strtoupper($district?->name ?? '-') }}</h3>
        <h2>PEMERINTAH DESA {{ strtoupper($village?->name ?? '-') }}</h2>
        <p>{{ $province?->name ? 'Provinsi '.$province->name.' • ' : '' }}Sistem Informasi Kependudukan Desa</p>
    </div>

    <div class="doc-title">
        <h4>PROFIL INFORMASI PENDUDUK</h4>
        <span>NIK: <strong>{{ $resident->nik }}</strong> &bull; No. KK: <strong>{{ $resident->family_card_number ?: '-' }}</strong> &bull; Kelengkapan Profil: <strong>{{ $profileCompletion }}%</strong></span>
    </div>

    <div class="section-box">
        <div class="section-header">I. IDENTITAS &amp; BIODATA PENDUDUK</div>
        <table class="grid-table">
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->full_name }}</td>
                <td class="label">NIK</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->nik }}</td>
            </tr>
            <tr>
                <td class="label">Jenis Kelamin</td>
                <td class="colon">:</td>
                <td class="value">{{ $genderLabels[$resident->gender] ?? '-' }}</td>
                <td class="label">Tempat, Tanggal Lahir</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->birth_place ?: '-' }}, {{ $resident->birth_date?->format('d/m/Y') ?? '-' }}{{ $resident->birth_date ? ' ('.$resident->birth_date->age.' thn)' : '' }}</td>
            </tr>
            <tr>
                <td class="label">Golongan Darah</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->blood_type ?: '-' }}</td>
                <td class="label">Agama</td>
                <td class="colon">:</td>
                <td class="value">{{ $religionLabels[$resident->religion] ?? ($resident->religion ?: '-') }}</td>
            </tr>
            <tr>
                <td class="label">Status Perkawinan</td>
                <td class="colon">:</td>
                <td class="value">{{ $maritalLabels[$resident->marital_status] ?? ($resident->marital_status ?: '-') }}</td>
                <td class="label">Pencatatan Perkawinan</td>
                <td class="colon">:</td>
                <td class="value">{{ $marriageRegistrationLabels[$resident->marriage_registration_status] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Pendidikan Terakhir</td>
                <td class="colon">:</td>
                <td class="value">{{ $educationLabels[$resident->education_level] ?? ($resident->education_level ?: '-') }}</td>
                <td class="label">Status Pekerjaan</td>
                <td class="colon">:</td>
                <td class="value">{{ $employmentStatusLabels[$resident->employment_status] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Pekerjaan</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->occupation ?: '-' }}</td>
                <td class="label">Pendapatan / Bulan</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->monthly_income ? 'Rp '.number_format((float) $resident->monthly_income, 0, ',', '.') : '-' }}</td>
            </tr>
            <tr>
                <td class="label">Kewarganegaraan</td>
                <td class="colon">:</td>
                <td class="value">{{ $citizenshipLabels[$resident->citizenship] ?? 'Warga Negara Indonesia' }}</td>
                <td class="label">Status Penduduk / Hidup</td>
                <td class="colon">:</td>
                <td class="value">{{ $residentStatusLabels[$resident->resident_status] ?? 'Penduduk Tetap' }} / {{ $lifeStatusLabels[$resident->life_status] ?? 'Hidup' }}</td>
            </tr>
            <tr>
                <td class="label">Nama Ayah</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->father_name ?: '-' }}</td>
                <td class="label">Nama Ibu</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->mother_name ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Telepon / HP</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->phone ?: '-' }}</td>
                <td class="label">Email</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->email ?: '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-box">
        <div class="section-header">II. ALAMAT &amp; WILAYAH DOMISILI</div>
        <table class="grid-table">
            <tr>
                <td class="label">Desa / Kelurahan</td>
                <td class="colon">:</td>
                <td class="value">{{ $village?->name ?? '-' }}</td>
                <td class="label">Dusun</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->hamlet?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">RT / RW</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->neighborhoodUnit?->name ?? ($resident->rt || $resident->rw ? 'RT '.($resident->rt ?: '-').' / RW '.($resident->rw ?: '-') : '-') }}</td>
                <td class="label">Koordinat Rumah</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->latitude && $resident->longitude ? $resident->latitude.', '.$resident->longitude : '-' }}</td>
            </tr>
            <tr>
                <td class="label">Alamat Domisili</td>
                <td class="colon">:</td>
                <td class="value" colspan="4">{{ $resident->current_address ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Alamat Sesuai KTP</td>
                <td class="colon">:</td>
                <td class="value" colspan="4">{{ $resident->ktp_address ?: '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-box">
        <div class="section-header">III. STATUS KELUARGA &amp; DESIL KESEJAHTERAAN</div>
        <table class="grid-table">
            <tr>
                <td class="label">Nomor Kartu Keluarga</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->family_card_number ?: '-' }}</td>
                <td class="label">Hubungan Dalam KK</td>
                <td class="colon">:</td>
                <td class="value">{{ $relationshipLabels[$resident->family_relationship] ?? ($resident->family_relationship ?: '-') }}</td>
            </tr>
            <tr>
                <td class="label">Status Desil Keluarga</td>
                <td class="colon">:</td>
                <td class="value">
                    <span class="badge {{ $verifiedDecile ? 'badge-emerald' : ($pendingDecile ? 'badge-amber' : '') }}">{{ $decileText }}</span>
                </td>
                <td class="label">Sumber &amp; Periode Desil</td>
                <td class="colon">:</td>
                <td class="value">
                    @if($verifiedDecile)
                        {{ $verifiedDecile->source_name }} ({{ $verifiedDecile->source_period }})
                    @elseif($pendingDecile)
                        {{ $pendingDecile->source_name }} ({{ $pendingDecile->source_period }})
                    @else
                        -
                    @endif
                </td>
            </tr>
        </table>
        @if($familyMembers->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 28%;">Nama Anggota Keluarga</th>
                        <th style="width: 22%;">NIK</th>
                        <th style="width: 15%;">Jenis Kelamin</th>
                        <th style="width: 18%;">Hubungan KK</th>
                        <th style="width: 12%;">Usia</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($familyMembers as $idx => $member)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $member->full_name }}</strong>
                                @if($member->id === $resident->id)
                                    <span class="badge badge-emerald">Subjek</span>
                                @endif
                            </td>
                            <td>{{ $member->nik }}</td>
                            <td>{{ $genderLabels[$member->gender] ?? '-' }}</td>
                            <td>{{ $relationshipLabels[$member->family_relationship] ?? '-' }}</td>
                            <td>{{ $member->birth_date ? $member->birth_date->age.' thn' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="section-box">
        <div class="section-header">IV. KESEHATAN, JAMINAN SOSIAL &amp; VERIFIKASI</div>
        <table class="grid-table">
            <tr>
                <td class="label">Status BPJS</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->bpjs_status ?: 'TIDAK_ADA' }}</td>
                <td class="label">Nomor BPJS</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->bpjs_number ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Penyakit Kronis</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->chronic_disease ?: 'Tidak ada' }}</td>
                <td class="label">Disabilitas</td>
                <td class="colon">:</td>
                <td class="value">
                    @if($resident->specialPopulationRecords->isNotEmpty())
                        {{ $resident->specialPopulationRecords->pluck('classification')->implode(', ') }}
                    @else
                        Tidak ada
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">Status Verifikasi Data</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->verification_status === 'VERIFIED' ? 'Terverifikasi Desa' : 'Menunggu Verifikasi' }}</td>
                <td class="label">Petugas Verifikator</td>
                <td class="colon">:</td>
                <td class="value">{{ $resident->verifier?->name ?? '-' }}{{ $resident->verified_at ? ' ('.$resident->verified_at->format('d/m/Y').')' : '' }}</td>
            </tr>
            @if($resident->notes)
                <tr>
                    <td class="label">Catatan</td>
                    <td class="colon">:</td>
                    <td class="value" colspan="4">{{ $resident->notes }}</td>
                </tr>
            @endif
        </table>
    </div>

    <table class="footer-sign">
        <tr>
            <td>
                <p style="margin: 0; color: #475569;">Dicetak pada: {{ now()->format('d/m/Y H:i') }} WITA</p>
                <p style="margin: 2px 0 0 0; color: #475569;">Oleh: {{ $printedBy->name }}</p>
            </td>
            <td class="sign-box">
                <p style="margin: 0;">{{ $village?->name ?? 'Desa' }}, {{ now()->translatedFormat('d F Y') }}</p>
                <p style="margin: 2px 0 42px 0;">Petugas Kependudukan Desa,</p>
                <p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $printedBy->name }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
