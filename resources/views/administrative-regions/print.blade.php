<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Wilayah Administrasi {{ $village->name }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; font-size: 10.5px; line-height: 1.4; margin: 0; padding: 16px; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .no-print { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 16px; padding: 10px 14px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; }
        .btn-print { background: #15803d; color: #fff; border: 0; padding: 7px 14px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 11px; }
        .btn-close { background: #fff; color: #334155; border: 1px solid #cbd5e1; padding: 7px 12px; border-radius: 6px; cursor: pointer; font-size: 11px; }
        .doc-title { text-align: center; margin: 8px 0 14px; }
        .doc-title h1 { font-size: 14px; margin: 0 0 3px; text-transform: uppercase; letter-spacing: 0.4px; }
        .doc-title p { font-size: 10px; color: #475569; margin: 0; }
        .section-title { font-size: 11.5px; font-weight: bold; text-transform: uppercase; color: #065f46; border-left: 3px solid #15803d; padding-left: 8px; margin: 14px 0 8px; }
        .summary-grid { display: table; width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 12px; }
        .summary-cell { display: table-cell; width: 20%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 7px 9px; background: #f8fafc; vertical-align: top; }
        .summary-label { font-size: 8.5px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .summary-value { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .summary-sub { font-size: 8.5px; color: #475569; margin-top: 2px; }
        .overview-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; margin-bottom: 14px; background: #fff; page-break-inside: avoid; }
        .overview-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 9.5px; color: #334155; }
        .dusun-card { border: 1px solid #94a3b8; border-radius: 6px; margin-bottom: 14px; overflow: hidden; page-break-inside: avoid; }
        .dusun-header { display: table; width: 100%; background: #f0fdf4; border-bottom: 1px solid #bbf7d0; padding: 8px 10px; }
        .dusun-info { display: table-cell; vertical-align: top; padding-right: 12px; }
        .dusun-map { display: table-cell; width: 190px; vertical-align: top; text-align: right; }
        .dusun-title { font-size: 12px; font-weight: bold; color: #14532d; margin: 0 0 4px; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 999px; font-size: 8.5px; font-weight: bold; }
        .badge-active { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-inactive { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .badge-gis { background: #e0f2fe; color: #075985; border: 1px solid #7dd3fc; }
        .meta-grid { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .meta-grid td { border: 0; padding: 2px 8px 2px 0; font-size: 9.5px; color: #334155; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: middle; font-size: 9.5px; }
        table.data-table th { background: #f1f5f9; color: #1e293b; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        .gis-cell { display: flex; align-items: center; gap: 6px; }
        .coords { font-family: Consolas, monospace; font-size: 8.5px; color: #475569; }
        .muted { color: #64748b; font-size: 9px; }
        .sign-wrap { width: 100%; margin-top: 18px; page-break-inside: avoid; }
        .sign-box { width: 240px; margin-left: auto; text-align: center; font-size: 10px; }
        .sign-space { height: 54px; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <strong>Pratinjau Laporan Wilayah Administrasi &amp; GIS</strong>
            <span class="muted"> — {{ $village->type ?? 'Desa' }} {{ $village->name }}</span>
        </div>
        <div>
            <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
            <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    @include('partials.village-book-header', ['village' => $village])

    <div class="doc-title">
        <h1>LAPORAN WILAYAH ADMINISTRASI DESA {{ strtoupper($village->name) }}</h1>
        <p>
            Kecamatan {{ $village->district?->name ?? '—' }},
            {{ $village->district?->regency?->type ?? 'Kabupaten' }} {{ $village->district?->regency?->name ?? '—' }},
            Provinsi {{ $village->district?->regency?->province?->name ?? '—' }}
            • Dicetak pada {{ now()->translatedFormat('d F Y, H:i') }}
        </p>
    </div>

    <div class="section-title">I. Ringkasan Wilayah &amp; Demografi Desa</div>
    <div class="summary-grid">
        <div class="summary-cell">
            <div class="summary-label">Dusun / Wilayah</div>
            <div class="summary-value">{{ $summary['hamlets'] }}</div>
            <div class="summary-sub">{{ $summary['active_hamlets'] }} dusun aktif</div>
        </div>
        <div class="summary-cell">
            <div class="summary-label">RW &amp; RT</div>
            <div class="summary-value">{{ $summary['rws'] }} RW / {{ $summary['rts'] }} RT</div>
            <div class="summary-sub">{{ $summary['address_areas'] }} area alamat</div>
        </div>
        <div class="summary-cell">
            <div class="summary-label">Total Penduduk</div>
            <div class="summary-value">{{ number_format($villageStats['residents']) }}</div>
            <div class="summary-sub">L: {{ number_format($villageStats['male']) }} • P: {{ number_format($villageStats['female']) }}</div>
        </div>
        <div class="summary-cell">
            <div class="summary-label">Kepala Keluarga</div>
            <div class="summary-value">{{ number_format($villageStats['families']) }} KK</div>
            <div class="summary-sub">
                @if($profile?->area_size)
                    Luas: {{ rtrim(rtrim((string) $profile->area_size, '0'), '.') }} {{ $profile->area_unit ?? 'Ha' }}
                @else
                    Luas wilayah belum diisi
                @endif
            </div>
        </div>
        <div class="summary-cell">
            <div class="summary-label">Pemetaan GIS</div>
            <div class="summary-value">{{ $summary['mapped_total'] }} / {{ $summary['total_units'] }}</div>
            <div class="summary-sub">Wilayah berpolygon aktif</div>
        </div>
    </div>

    <div class="section-title">II. Peta Sebaran GIS Wilayah Desa</div>
    <div class="overview-box">
        <div class="overview-meta">
            <span>
                <strong>Batas Administrasi Desa:</strong>
                @if($villageGeom)
                    <span class="badge badge-gis">Terpetakan (v{{ $villageGeom->version }})</span>
                    <span class="coords">Titik Tengah: {{ $villageGeom->center_latitude }}, {{ $villageGeom->center_longitude }}</span>
                @else
                    <span class="badge badge-inactive">Batas Desa Belum Dipetakan</span>
                @endif
            </span>
            @if($profile?->office_latitude && $profile?->office_longitude)
                <span class="coords">Kantor Desa: {{ $profile->office_latitude }}, {{ $profile->office_longitude }}</span>
            @endif
        </div>
        @if($overviewSvg)
            <div style="display:flex;justify-content:center;">{!! $overviewSvg !!}</div>
        @else
            <div class="muted" style="text-align:center; padding: 18px 0;">Belum ada polygon GIS yang dipetakan untuk desa maupun dusun.</div>
        @endif
    </div>

    <div class="section-title">III. Detail Tiap Daerah (Dusun, RW, RT &amp; Peta GIS)</div>
    @forelse($hamletCards as $index => $card)
        @php($hamlet = $card['model'])
        <div class="dusun-card">
            <div class="dusun-header">
                <div class="dusun-info">
                    <div class="dusun-title">
                        {{ $index + 1 }}. {{ $hamlet->name }}
                        <span class="badge {{ $hamlet->is_active ? 'badge-active' : 'badge-inactive' }}">
                            {{ $hamlet->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        @if($card['geometry'])
                            <span class="badge badge-gis">GIS v{{ $card['geometry']->version }}</span>
                        @endif
                    </div>
                    <table class="meta-grid">
                        <tr>
                            <td><strong>Kepala Dusun:</strong> {{ $card['head']?->official_name ?? 'Belum ditetapkan' }}</td>
                            <td><strong>Jumlah RW / RT:</strong> {{ $card['rw_count'] }} RW • {{ $card['rt_count'] }} RT</td>
                        </tr>
                        <tr>
                            <td><strong>Penduduk:</strong> {{ number_format($card['stats']['residents']) }} jiwa (L: {{ number_format($card['stats']['male']) }}, P: {{ number_format($card['stats']['female']) }})</td>
                            <td><strong>Jumlah KK:</strong> {{ number_format($card['stats']['families']) }} KK</td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <strong>Koordinat GIS Dusun:</strong>
                                @if($card['geometry'])
                                    <span class="coords">{{ $card['geometry']->center_latitude }}, {{ $card['geometry']->center_longitude }}</span>
                                    @if($card['geometry']->notes)
                                        <span class="muted"> — {{ $card['geometry']->notes }}</span>
                                    @endif
                                @else
                                    <span class="muted">Belum dipetakan di GIS Wilayah</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="dusun-map">
                    @if($card['svg'])
                        {!! $card['svg'] !!}
                    @else
                        <div style="width:180px;height:90px;border:1px dashed #cbd5e1;border-radius:4px;display:inline-flex;align-items:center;justify-content:center;color:#94a3b8;font-size:8.5px;background:#fff;">
                            Peta GIS Dusun Belum Ada
                        </div>
                    @endif
                </div>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:32px;">No.</th>
                        <th style="width:120px;">Wilayah (RW / RT)</th>
                        <th style="width:140px;">Ketua / Pengurus</th>
                        <th style="width:110px;">Penduduk (L / P)</th>
                        <th style="width:55px;">KK</th>
                        <th style="width:60px;">Status</th>
                        <th>Peta &amp; Koordinat GIS</th>
                    </tr>
                </thead>
                <tbody>
                    @php($rowNo = 1)
                    @forelse($card['rws'] as $rwData)
                        @php($rw = $rwData['model'])
                        <tr style="background:#f8fafc;">
                            <td>{{ $rowNo++ }}</td>
                            <td><strong>RW {{ $rw->number }}</strong>@if($rw->name) <div class="muted">{{ $rw->name }}</div>@endif</td>
                            <td>{{ $rwData['head']?->official_name ?? '—' }}</td>
                            <td><strong>{{ number_format($rwData['stats']['residents']) }}</strong> <span class="muted">({{ $rwData['stats']['male'] }}/{{ $rwData['stats']['female'] }})</span></td>
                            <td>{{ number_format($rwData['stats']['families']) }}</td>
                            <td>{{ $rw->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td>
                                @if($rwData['geometry'])
                                    <div class="gis-cell">
                                        @if($rwData['svg']){!! $rwData['svg'] !!}@endif
                                        <div>
                                            <span class="badge badge-gis">Terpetakan v{{ $rwData['geometry']->version }}</span>
                                            <div class="coords">{{ $rwData['geometry']->center_latitude }}, {{ $rwData['geometry']->center_longitude }}</div>
                                        </div>
                                    </div>
                                @else
                                    <span class="muted">Belum dipetakan</span>
                                @endif
                            </td>
                        </tr>
                        @foreach($rwData['rts'] as $rtData)
                            @php($rt = $rtData['model'])
                            <tr>
                                <td>{{ $rowNo++ }}</td>
                                <td style="padding-left:16px;">↳ RT {{ $rt->rt }} <span class="muted">(RW {{ $rw->number }})</span></td>
                                <td>{{ $rtData['head']?->official_name ?? '—' }}</td>
                                <td>{{ number_format($rtData['stats']['residents']) }} <span class="muted">({{ $rtData['stats']['male'] }}/{{ $rtData['stats']['female'] }})</span></td>
                                <td>{{ number_format($rtData['stats']['families']) }}</td>
                                <td>{{ $rt->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                <td>
                                    @if($rtData['geometry'])
                                        <div class="gis-cell">
                                            @if($rtData['svg']){!! $rtData['svg'] !!}@endif
                                            <div>
                                                <span class="badge badge-gis">Terpetakan v{{ $rtData['geometry']->version }}</span>
                                                <div class="coords">{{ $rtData['geometry']->center_latitude }}, {{ $rtData['geometry']->center_longitude }}</div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="muted">Belum dipetakan</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="7" class="muted">Belum ada data RW dan RT pada dusun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @empty
        <div class="overview-box muted">Belum ada data dusun yang tercatat.</div>
    @endforelse

    <div class="section-title">IV. Lingkungan, Blok, Komplek, dan Perumahan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:32px;">No.</th>
                <th style="width:95px;">Jenis</th>
                <th>Nama Area</th>
                <th style="width:130px;">Wilayah Induk</th>
                <th style="width:65px;">Status</th>
                <th style="width:220px;">Peta &amp; Koordinat GIS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($addressAreaRows as $index => $row)
                @php($area = $row['model'])
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ \App\Models\AdministrativeAddressArea::TYPES[$area->type] ?? $area->type }}</td>
                    <td>
                        <strong>{{ $area->name }}</strong>
                        @if($area->description)<div class="muted">{{ $area->description }}</div>@endif
                    </td>
                    <td>{{ $area->neighborhoodUnit ? 'RT '.$area->neighborhoodUnit->rt : ($area->communityUnit ? 'RW '.$area->communityUnit->number : ($area->hamlet?->name ?? 'Desa')) }}</td>
                    <td>{{ $area->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        @if($row['geometry'])
                            <div class="gis-cell">
                                @if($row['svg']){!! $row['svg'] !!}@endif
                                <div>
                                    <span class="badge badge-gis">Terpetakan v{{ $row['geometry']->version }}</span>
                                    <div class="coords">{{ $row['geometry']->center_latitude }}, {{ $row['geometry']->center_longitude }}</div>
                                </div>
                            </div>
                        @else
                            <span class="muted">Belum dipetakan</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Belum ada area alamat (lingkungan, blok, komplek, atau perumahan) yang dicatat.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sign-wrap">
        <div class="sign-box">
            <div>{{ $village->name }}, {{ now()->translatedFormat('d F Y') }}</div>
            <div>Mengetahui,</div>
            <div><strong>Kepala {{ $village->type ?? 'Desa' }} {{ $village->name }}</strong></div>
            <div class="sign-space"></div>
            <div><strong><u>{{ $villageHead?->official_name ?? '........................................' }}</u></strong></div>
            @if($villageHead?->niap || $villageHead?->nip)
                <div class="muted">{{ $villageHead->nip ? 'NIP. '.$villageHead->nip : 'NIAP. '.$villageHead->niap }}</div>
            @endif
        </div>
    </div>
</body>
</html>
