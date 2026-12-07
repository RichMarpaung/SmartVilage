<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Ringkasan Eksekutif - {{ $selectionLabel }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm 14mm 14mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .header h3 {
            margin: 0;
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header h2 {
            margin: 2px 0;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #065f46;
        }
        .header p {
            margin: 1px 0;
            font-size: 7.5pt;
            color: #475569;
        }
        .doc-title {
            text-align: center;
            margin: 6px 0 10px 0;
        }
        .doc-title h4 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.5px;
        }
        .doc-title p {
            margin: 2px 0 0 0;
            font-size: 8pt;
            color: #64748b;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .meta-table td {
            padding: 4px 8px;
            font-size: 7.5pt;
        }
        .section-title {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #065f46;
            border-bottom: 1.5px solid #065f46;
            padding-bottom: 2px;
            margin: 10px 0 6px 0;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .grid-table th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            text-align: left;
            color: #334155;
        }
        .grid-table td {
            border: 1px solid #e2e8f0;
            padding: 4px 6px;
            font-size: 7.5pt;
        }
        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 4px;
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-critical {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #f87171;
        }
        .badge-warning {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }
        .badge-info {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #7dd3fc;
        }
        .badge-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .footer {
            margin-top: 18px;
            width: 100%;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8pt;
        }
    </style>
</head>
<body>
    <div class="header">
        <h3>PEMERINTAH KABUPATEN MAMUJU TENGAH</h3>
        <h2>SISTEM INFORMASI SMART VILLAGE</h2>
        <p>Dashboard Eksekutif, Pengawasan Kebijakan & Sistem Peringatan Dini (EWS)</p>
        <p>Wilayah Kerja: {{ $selectionLabel }} · Provinsi Sulawesi Barat</p>
    </div>

    <div class="doc-title">
        <h4>RINGKASAN EKSEKUTIF PEMBANGUNAN & LAYANAN DESA</h4>
        <p>Periode Data: {{ $periodLabel ?? 'Bulan Berjalan' }} · Dihasilkan pada: {{ $generatedAt }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 20%; font-weight: bold;">Cakupan Wilayah</td>
            <td style="width: 30%;">: {{ $selectionLabel }}</td>
            <td style="width: 20%; font-weight: bold;">Dicetak Oleh</td>
            <td style="width: 30%;">: {{ $user->name }} ({{ $user->activeRoleName() ?? 'Pejabat' }})</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Status Sistem</td>
            <td>: Operasional Terpadu</td>
            <td style="font-weight: bold;">Jumlah Desa Terlayani</td>
            <td>: {{ $overview['spatial']['villageCount'] ?? 1 }} Desa</td>
        </tr>
    </table>

    {{-- 1. INDIKATOR UTAMA (KPI) --}}
    <div class="section-title">1. Indikator Kinerja Utama (Executive KPIs)</div>
    <table class="grid-table">
        <thead>
            <tr>
                <th style="width: 30%;">Indikator</th>
                <th style="width: 25%;">Realisasi / Capaian</th>
                <th style="width: 20%;">Satuan Ukur</th>
                <th style="width: 25%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($overview['kpis'] ?? [] as $kpi)
                <tr>
                    <td style="font-weight: bold;">{{ $kpi['label'] }}</td>
                    <td style="font-weight: bold; color: #065f46;">{{ $kpi['value'] }}</td>
                    <td>{{ $kpi['unit'] }}</td>
                    <td style="color: #64748b;">Terverifikasi sistem</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- 2. EARLY WARNING SYSTEM (EWS) --}}
    @php
        $ewsAlerts = is_array($overview['ews'] ?? null) && isset($overview['ews']['alerts']) ? $overview['ews']['alerts'] : ($overview['ews'] ?? []);
    @endphp
    <div class="section-title">2. Sistem Peringatan Dini & Isu Kritis (Early Warning System)</div>
    <table class="grid-table">
        <thead>
            <tr>
                <th style="width: 15%;">Tingkat</th>
                <th style="width: 35%;">Peringatan & Masalah Terdeteksi</th>
                <th style="width: 50%;">Deskripsi & Tindak Lanjut yang Diperlukan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ewsAlerts as $alert)
                @php
                    $badgeClass = match($alert['level'] ?? 'INFO') {
                        'CRITICAL' => 'badge-critical',
                        'WARNING' => 'badge-warning',
                        default => 'badge-info',
                    };
                @endphp
                <tr>
                    <td><span class="badge {{ $badgeClass }}">{{ $alert['badge'] ?? $alert['level'] ?? 'INFO' }}</span></td>
                    <td style="font-weight: bold;">{{ $alert['title'] }}</td>
                    <td>{{ $alert['message'] ?? $alert['description'] ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #166534; font-weight: bold; padding: 10px;">
                        ✓ Seluruh indikator berada dalam batas normal / terkendali (Tidak ada peringatan kritis aktif).
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- 3. REALISASI APBDES 5 BIDANG --}}
    @if(!empty($overview['finance']['bidang']))
        <div class="section-title">3. Realisasi Anggaran Pendapatan & Belanja Desa (APBDes 5 Bidang)</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th style="width: 10%;">Kode</th>
                    <th style="width: 40%;">Bidang Pengeluaran</th>
                    <th style="width: 20%; text-align: right;">Anggaran (Pagu)</th>
                    <th style="width: 20%; text-align: right;">Realisasi</th>
                    <th style="width: 10%; text-align: center;">%</th>
                </tr>
            </thead>
            <tbody>
                @foreach($overview['finance']['bidang'] as $b)
                    <tr>
                        <td style="font-family: monospace; font-weight: bold;">{{ $b['code'] }}</td>
                        <td>{{ $b['label'] }}</td>
                        <td style="text-align: right;">{{ $b['budgetFull'] ?? $b['budget'] }}</td>
                        <td style="text-align: right; font-weight: bold; color: #065f46;">{{ $b['amountFull'] ?? $b['amount'] }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $b['pct'] }}%</td>
                    </tr>
                @endforeach
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="2" style="text-align: right;">TOTAL BELANJA :</td>
                    <td style="text-align: right;">{{ $overview['finance']['budgetFull'] ?? 'Rp 0' }}</td>
                    <td style="text-align: right; color: #065f46;">{{ $overview['finance']['realizationFull'] ?? 'Rp 0' }}</td>
                    <td style="text-align: center;">{{ $overview['finance']['absorptionText'] ?? '0%' }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- 4. CAPAIAN SDGS DESA --}}
    @php
        $sdgsGoals = is_array($overview['sdgs'] ?? null) && isset($overview['sdgs']['goals']) ? $overview['sdgs']['goals'] : ($overview['sdgs'] ?? []);
    @endphp
    @if(!empty($sdgsGoals))
        <div class="section-title">4. Capaian Indikator Pembangunan Berkelanjutan (SDGs Desa)</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th style="width: 8%;">SDGs</th>
                    <th style="width: 30%;">Tujuan SDGs</th>
                    <th style="width: 32%;">Target Kebijakan</th>
                    <th style="width: 18%;">Status / Metrik</th>
                    <th style="width: 12%; text-align: center;">Skor Indeks</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sdgsGoals as $sdg)
                    <tr>
                        <td style="text-align: center; font-weight: bold; color: #065f46;">#{{ $sdg['number'] }}</td>
                        <td style="font-weight: bold;">{{ $sdg['title'] }}</td>
                        <td>{{ $sdg['target'] }}</td>
                        <td>{{ $sdg['metric'] }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $sdg['score'] }} / 100</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- 5. RINGKASAN SPASIAL & SUMBER DAYA --}}
    <div class="section-title">5. Data Spasial & Potensi Desa</div>
    <table class="grid-table">
        <tr>
            <td style="width: 25%;"><strong>Persil Terpetakan:</strong> {{ $overview['spatial']['parcelCount'] ?? 0 }} bidang</td>
            <td style="width: 25%;"><strong>Lahan Pertanian:</strong> {{ $overview['economy']['agricultureAreaHa'] ?? 0 }} Ha</td>
            <td style="width: 25%;"><strong>Kelompok Nelayan/Pokdakan:</strong> {{ $overview['economy']['fisheryGroups'] ?? 0 }} kelompok</td>
            <td style="width: 25%;"><strong>UMKM / Destinasi Wisata:</strong> {{ ($overview['spatial']['umkmCount'] ?? 0) }} UMKM / {{ ($overview['economy']['tourismDestinations'] ?? 0) }} Wisata</td>
        </tr>
    </table>

    <table class="signature-table">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Pejabat Verifikator / Pengawas</strong>
                <br><br><br><br>
                <u>( .................................................... )</u><br>
                NIP/Jabatan: .......................................
            </td>
            <td>
                {{ $selectionLabel }}, {{ $periodLabel ?? now()->translatedFormat('F Y') }}<br>
                <strong>Kepala Wilayah / Penanggung Jawab</strong>
                <br><br><br><br>
                <u>( .................................................... )</u><br>
                NIP/Jabatan: .......................................
            </td>
        </tr>
    </table>
</body>
</html>
