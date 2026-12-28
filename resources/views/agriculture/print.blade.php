<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pertanian {{ $year }}</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; line-height: 1.35; }
        .doc-header { text-align: center; margin: 6px 0 12px; }
        .doc-header h1 { font-size: 13.5px; margin: 0; letter-spacing: 0.4px; }
        .doc-header h2 { font-size: 10px; margin: 3px 0 0; font-weight: normal; color: #374151; }
        .summary { margin: 10px 0 14px; width: 100%; border-collapse: collapse; }
        .summary td { text-align: center; border: 1px solid #9ca3af; padding: 6px; background: #f8fafc; width: 20%; }
        .summary strong { font-size: 11px; color: #065f46; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #4b5563; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #ecfdf5; color: #064e3b; font-size: 8.5px; text-transform: uppercase; }
        .num { text-align: right; }
        .center { text-align: center; }
        .section { margin: 12px 0 5px; text-align: left; font-weight: bold; font-size: 10px; color: #065f46; border-left: 3px solid #059669; padding-left: 6px; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .sign-table td { border: 0; text-align: center; width: 50%; vertical-align: top; }
        .sign-space { height: 48px; }
    </style>
</head>
<body>
    @include('partials.village-book-header', ['village' => $village])

    <div class="doc-header">
        <h1>LAPORAN PERTANIAN DESA</h1>
        <h2>DESA {{ mb_strtoupper($village->name) }} &middot; TAHUN {{ $year }} &middot; Dicetak pada {{ now()->translatedFormat('d F Y') }}</h2>
    </div>

    <table class="summary">
        <tr>
            <td>Petani Aktif<br><strong>{{ number_format($summary['farmers'], 0, ',', '.') }}</strong></td>
            <td>Kelompok Tani<br><strong>{{ number_format($summary['groups'], 0, ',', '.') }}</strong></td>
            <td>Luas Lahan<br><strong>{{ number_format($summary['land_ha'], 2, ',', '.') }} ha</strong></td>
            <td>Total Panen ({{ $year }})<br><strong>{{ number_format($summary['harvest_total'], 2, ',', '.') }} kg</strong></td>
            <td>Pengajuan Bantuan<br><strong>{{ number_format($summary['assistance_active'] ?? 0, 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <p class="section">I. REKAPITULASI KELOMPOK TANI</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:26px;">No.</th>
                <th style="width:75px;">Kode</th>
                <th>Nama Kelompok Tani</th>
                <th>Ketua</th>
                <th class="center" style="width:65px;">Anggota</th>
                <th>Dasar Hukum / Akta</th>
                <th style="width:60px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($groups as $group)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $group->code }}</td>
                    <td><strong>{{ $group->name ?? '-' }}</strong></td>
                    <td>{{ $group->chair?->resident?->full_name ?? '-' }}</td>
                    <td class="center">{{ $group->members->count() }} orang</td>
                    <td>
                        {{ $group->legal_basis_number ?: '-' }}
                        @if($group->organization?->deed_document_path)
                            (Akta Terlampir)
                        @endif
                    </td>
                    <td class="center">{{ $group->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">Belum ada data kelompok tani.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="section">II. REKAPITULASI LAHAN PERTANIAN</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:26px;">No.</th>
                <th style="width:70px;">Kode</th>
                <th>Nama Lahan</th>
                <th>Penggarap</th>
                <th>Kelompok Tani</th>
                <th class="num" style="width:75px;">Luas (Ha)</th>
                <th>Irigasi &amp; Tanah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lands as $land)
                @php($irrigationLabels = ['IRRIGATED' => 'Irigasi Teknis', 'RAINFED' => 'Tadah Hujan', 'PUMP' => 'Pompa', 'TIDAL' => 'Pasang Surut', 'OTHER' => 'Lainnya'])
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $land->code }}</td>
                    <td>{{ $land->name }}</td>
                    <td>{{ $land->operator?->resident?->full_name ?? '-' }}</td>
                    <td>{{ $land->group?->name ?? '-' }}</td>
                    <td class="num">{{ number_format((float) $land->area_sqm / 10000, 2, ',', '.') }} ha</td>
                    <td>{{ $irrigationLabels[$land->irrigation_type] ?? ($land->irrigation_type ?: '-') }}{{ $land->soil_type ? ' / '.$land->soil_type : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">Belum ada data lahan pertanian.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="section">III. REKAPITULASI HASIL PANEN PERTANIAN TAHUN {{ $year }}</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:26px;">No.</th>
                <th style="width:68px;">Tanggal</th>
                <th>Lahan</th>
                <th>Penggarap</th>
                <th>Komoditas</th>
                <th>Musim</th>
                <th class="num">Jumlah</th>
                <th style="width:55px;">Mutu</th>
            </tr>
        </thead>
        <tbody>
            @forelse($harvests as $row)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $row->harvested_at->format('d-m-Y') }}</td>
                    <td>{{ $row->cultivation?->land?->name ?? '-' }}</td>
                    <td>{{ $row->cultivation?->land?->operator?->resident?->full_name ?? '-' }}</td>
                    <td>{{ $row->cultivation?->commodity?->name ?? '-' }}</td>
                    <td>{{ $row->cultivation?->season?->name ?? '-' }}</td>
                    <td class="num">{{ number_format($row->quantity, 2, ',', '.') }} {{ $row->unit }}</td>
                    <td class="center">{{ $row->quality_grade ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Belum ada data panen pada tahun ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="section">IV. REKAPITULASI BANTUAN PERTANIAN</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:26px;">No.</th>
                <th>Program Bantuan</th>
                <th>Pemohon (Petani / Poktan)</th>
                <th class="num">Diajukan</th>
                <th class="num">Disalurkan</th>
                <th>Dokumen Syarat</th>
                <th style="width:70px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($applications as $app)
                @php($appStatus = ['SUBMITTED' => 'Diajukan', 'VERIFIED' => 'Diverifikasi', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'DISTRIBUTED' => 'Disalurkan'][$app->status] ?? $app->status)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $app->program?->name ?? '-' }}</td>
                    <td>{{ $app->group?->name ?? $app->farmer?->resident?->full_name ?? '-' }}</td>
                    <td class="num">{{ number_format((float) $app->requested_quantity, 2, ',', '.') }} {{ $app->program?->distribution_unit ?? '' }}</td>
                    <td class="num">{{ number_format($app->distributedQuantity(), 2, ',', '.') }} {{ $app->program?->distribution_unit ?? '' }}</td>
                    <td>
                        {{ $app->proposal_document_path ? 'Proposal Terlampir' : 'Tanpa Proposal' }}
                        @if($app->supporting_document_path)
                            • Dok. Pendukung
                        @endif
                    </td>
                    <td class="center">{{ $appStatus }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">Belum ada pengajuan bantuan pertanian.</td></tr>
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
