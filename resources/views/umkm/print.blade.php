<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan UMKM {{ $year }}</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; line-height: 1.35; }
        .doc-header { text-align: center; margin: 6px 0 12px; }
        .doc-header h1 { font-size: 13.5px; margin: 0; letter-spacing: 0.4px; }
        .doc-header p { margin: 3px 0 0; color: #4b5563; font-size: 9px; }
        .summary { display: table; width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary td { border: 1px solid #9ca3af; padding: 6px; text-align: center; background: #f8fafc; width: 20%; }
        .summary strong { display: block; font-size: 11px; margin-top: 2px; color: #065f46; }
        .section { margin: 12px 0 5px; font-weight: bold; font-size: 10px; color: #065f46; border-left: 3px solid #059669; padding-left: 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #4b5563; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #ecfdf5; color: #064e3b; font-size: 8.5px; text-transform: uppercase; text-align: left; }
        .num { text-align: right; }
        .center { text-align: center; }
        .sub { color: #4b5563; font-size: 8px; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .sign-table td { border: 0; text-align: center; width: 50%; vertical-align: top; }
        .sign-space { height: 48px; }
    </style>
</head>
<body>
    @include('partials.village-book-header', ['village' => $village])

    <div class="doc-header">
        <h1>LAPORAN USAHA MIKRO, KECIL, DAN MENENGAH (UMKM)</h1>
        <p>DESA {{ mb_strtoupper($village->name) }} &middot; TAHUN {{ $year }} &middot; Dicetak pada {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    <table class="summary">
        <tr>
            <td>Usaha Aktif Disetujui<strong>{{ number_format($summary['businesses'], 0, ',', '.') }}</strong></td>
            <td>Pemilik Terdata<strong>{{ number_format($summary['owners'], 0, ',', '.') }}</strong></td>
            <td>Legalitas Terverifikasi<strong>{{ number_format($summary['legalities'] ?? 0, 0, ',', '.') }}</strong></td>
            <td>Produk / Jasa Aktif<strong>{{ number_format($summary['products'], 0, ',', '.') }}</strong></td>
            <td>Omzet / Laba ({{ $year }})<strong>Rp {{ number_format($summary['turnover'], 0, ',', '.') }}</strong><span class="sub">Laba: Rp {{ number_format($summary['turnover'] - $summary['expenses'], 0, ',', '.') }}</span></td>
        </tr>
    </table>

    <p class="section">I. REKAPITULASI DATA USAHA, LEGALITAS &amp; PRODUK UMKM</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:24px;">No.</th>
                <th>Kode &amp; Usaha</th>
                <th>Pemilik</th>
                <th>Sektor &amp; Skala</th>
                <th>Legalitas Usaha</th>
                <th>Produk &amp; Jasa</th>
                <th class="num">Omzet ({{ $year }})</th>
                <th class="num">Laba Sederhana</th>
                <th style="width:65px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($businesses as $business)
                @php($rows = $metrics->where('umkm_business_id', $business->id))
                @php($turnover = (float) $rows->sum('turnover'))
                @php($expenses = (float) $rows->sum('expenses'))
                @php($scaleLabel = ['MICRO' => 'Mikro', 'SMALL' => 'Kecil', 'MEDIUM' => 'Menengah'][$business->scale] ?? $business->scale)
                @php($statusLabel = ['DRAFT' => 'Draf', 'SUBMITTED' => 'Diajukan', 'VERIFIED' => 'Diverifikasi', 'APPROVED' => 'Disetujui', 'REVISION_REQUIRED' => 'Revisi', 'REJECTED' => 'Ditolak'][$business->verification_status] ?? $business->verification_status)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $business->code }}<br><strong>{{ $business->name }}</strong></td>
                    <td>{{ $business->owner?->full_name ?? '-' }}<br><span class="sub">NIK ••••{{ substr((string) $business->owner?->nik, -4) }}</span></td>
                    <td>{{ $business->category?->name ?? '-' }}<br><span class="sub">{{ $scaleLabel }}</span></td>
                    <td>
                        @forelse($business->legalities as $leg)
                            <div>{{ $leg->type }}{{ $leg->document_number ? ' ('.$leg->document_number.')' : '' }} <span class="sub">[{{ $leg->status === 'VERIFIED' ? 'Terverifikasi' : 'Belum' }}]</span></div>
                        @empty
                            <span class="sub">Belum ada legalitas</span>
                        @endforelse
                    </td>
                    <td>
                        @forelse($business->products->where('is_active', true) as $prod)
                            <div>{{ $prod->name }} <span class="sub">(Rp {{ number_format($prod->price, 0, ',', '.') }})</span></div>
                        @empty
                            <span class="sub">Belum ada produk</span>
                        @endforelse
                    </td>
                    <td class="num">Rp {{ number_format($turnover, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($turnover - $expenses, 0, ',', '.') }}</td>
                    <td class="center">{{ $statusLabel }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center">Belum ada data UMKM.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="section">II. REKAPITULASI PEMBINAAN &amp; PELATIHAN UMKM</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:24px;">No.</th>
                <th>Nama Pelatihan</th>
                <th>Penyelenggara</th>
                <th style="width:95px;">Tanggal</th>
                <th class="center" style="width:65px;">Peserta</th>
                <th style="width:70px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($trainings as $training)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td><strong>{{ $training->title }}</strong></td>
                    <td>{{ $training->organizer ?: '-' }}</td>
                    <td>{{ $training->starts_at?->format('d-m-Y') ?? '-' }}</td>
                    <td class="center">{{ $training->participants_count ?? 0 }} orang</td>
                    <td class="center">{{ $training->status }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">Belum ada data pembinaan/pelatihan UMKM.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td></td>
            <td>
                <div>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}</div>
                <div>Mengetahui,</div>
                <div><strong>Kepala {{ $village->type ?? 'Desa' }} {{ $village->name }}</strong></div>
                <div class="sign-space"></div>
                <div><strong><u>{{ $villageHead?->name ?? '........................................' }}</u></strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
