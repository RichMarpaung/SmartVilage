<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Anak Tidak Sekolah (ATS) {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { color: #111; font-family: DejaVu Sans, sans-serif; font-size: 7.8px; }
        h1 { margin: 4px 0 2px; text-align: center; font-size: 13px; letter-spacing: 0.4px; text-transform: uppercase; }
        h2 { margin: 12px 0 4px; font-size: 9px; text-transform: uppercase; color: #064e3b; border-left: 3px solid #059669; padding-left: 6px; }
        .sub { margin: 0 0 8px; text-align: center; font-size: 8.2px; color: #555; }
        .meta-filter { margin: 0 0 8px; text-align: center; font-size: 7.3px; color: #475569; }
        .recap { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .recap td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 5px 6px; text-align: center; }
        .recap .num { font-size: 12.5px; font-weight: bold; color: #065f46; display: block; }
        .recap .num-rose { color: #be123c; }
        .recap .num-amber { color: #b45309; }
        .two-col { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .two-col > tbody > tr > td { width: 50%; vertical-align: top; padding: 0; border: 0; }
        .two-col > tbody > tr > td.pad-right { padding-right: 6px; }
        .two-col > tbody > tr > td.pad-left { padding-left: 6px; }
        .data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .data thead { display: table-header-group; }
        .data tr { page-break-inside: avoid; }
        .data th, .data td { border: 1px solid #334155; padding: 3.5px 4.5px; vertical-align: middle; word-wrap: break-word; }
        .data th { background: #ecfdf5; text-align: center; font-size: 7px; text-transform: uppercase; color: #064e3b; }
        .center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 7px; }
        .muted { color: #64748b; font-size: 6.8px; }
        .signatures { width: 100%; margin-top: 16px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 8.5px; line-height: 1.5; }
        .space { height: 40px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')

    @php
        $title = match ($section) {
            'ats_followups' => 'Laporan Tindak Lanjut & Rekapitulasi Anak Tidak Sekolah (ATS)',
            'radar' => 'Laporan Radar Deteksi Usia Sekolah (5–18 Tahun)',
            'ats_records' => 'Laporan Data Anak Tidak Sekolah (ATS)',
            default => 'Laporan Lengkap Anak Tidak Sekolah (ATS)',
        };
        $hasFilters = $selectedHamletName || $filters['category'] !== '' || $filters['education_level'] !== '' || $filters['follow_up_status'] !== '' || $filters['follow_up_plan'] !== '' || $filters['search'] !== '';
    @endphp

    <h1>{{ $title }}</h1>
    <p class="sub">
        Rekapitulasi resmi {{ $village->name }} · Dicetak {{ $printedAt }}
    </p>

    @if ($hasFilters)
        <p class="meta-filter">
            Filter aktif:
            @if ($selectedHamletName) Dusun: {{ $selectedHamletName }} @endif
            @if ($filters['education_level'] !== '') · Jenjang: {{ \App\Models\OutOfSchoolChild::EDUCATION_LEVELS[$filters['education_level']] ?? $filters['education_level'] }} @endif
            @if ($filters['category'] !== '') · Kategori: {{ \App\Models\OutOfSchoolChild::CATEGORIES[$filters['category']] ?? $filters['category'] }} @endif
            @if ($filters['follow_up_status'] !== '') · Status: {{ \App\Models\OutOfSchoolChild::FOLLOW_UP_STATUSES[$filters['follow_up_status']] ?? $filters['follow_up_status'] }} @endif
            @if ($filters['follow_up_plan'] !== '') · Rencana: {{ \App\Models\OutOfSchoolChild::FOLLOW_UP_PLANS[$filters['follow_up_plan']] ?? $filters['follow_up_plan'] }} @endif
            @if ($filters['search'] !== '') · Pencarian "{{ $filters['search'] }}" @endif
        </p>
    @endif

    <table class="recap">
        <tr>
            <td>
                <span class="num">{{ number_format($summary['school_age_total'], 0, ',', '.') }}</span>
                Usia Sekolah (5–18 Thn)
            </td>
            <td>
                <span class="num num-amber">{{ number_format($summary['detected_total'], 0, ',', '.') }}</span>
                Terdeteksi Perlu Konfirmasi
            </td>
            <td>
                <span class="num num-rose">{{ number_format($summary['ats_total'], 0, ',', '.') }}</span>
                Tercatat ATS (BPS / DO / LTM)
            </td>
            <td>
                <span class="num">{{ number_format($summary['never_schooled'], 0, ',', '.') }}</span>
                Belum Pernah Sekolah
            </td>
            <td>
                <span class="num">{{ number_format($summary['dropped_out'], 0, ',', '.') }}</span>
                Putus Sekolah (DO)
            </td>
            <td>
                <span class="num">{{ number_format($summary['not_continuing'], 0, ',', '.') }}</span>
                Lulus Tidak Melanjutkan
            </td>
            <td>
                <span class="num">{{ number_format($summary['followed_up'], 0, ',', '.') }}</span>
                Sudah Ditindaklanjuti
            </td>
        </tr>
    </table>

    @if ($section !== 'radar')
        <table class="two-col">
            <tr>
                <td class="pad-right">
                    <h2>Rekapitulasi per Jenjang Usia</h2>
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Jenjang</th>
                                <th>Usia</th>
                                <th>Total Anak</th>
                                <th>Terdeteksi</th>
                                <th>Tercatat ATS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($summary['by_level'] as $levelStat)
                                <tr>
                                    <td><strong>{{ $levelStat['label'] }}</strong></td>
                                    <td class="center">{{ $levelStat['age_range'] }}</td>
                                    <td class="center">{{ $levelStat['total_age'] }}</td>
                                    <td class="center">{{ $levelStat['radar_mismatch'] }}</td>
                                    <td class="center"><strong>{{ $levelStat['recorded_ats'] }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
                <td class="pad-left">
                    <h2>Rekapitulasi ATS per Dusun</h2>
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Dusun</th>
                                <th>Total</th>
                                <th>BPS</th>
                                <th>DO</th>
                                <th>LTM</th>
                                <th>Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($summary['hamlet_recap'] as $hamlet)
                                <tr>
                                    <td><strong>{{ $hamlet['hamlet'] }}</strong></td>
                                    <td class="center"><strong>{{ $hamlet['total'] }}</strong></td>
                                    <td class="center">{{ $hamlet['never_schooled'] }}</td>
                                    <td class="center">{{ $hamlet['dropped_out'] }}</td>
                                    <td class="center">{{ $hamlet['not_continuing'] }}</td>
                                    <td class="center">{{ $hamlet['followed_up'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="center">Belum ada data ATS tercatat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <h2>Daftar Anak Tidak Sekolah &amp; Tindak Lanjut</h2>
        <table class="data">
            <colgroup>
                <col style="width:3%">
                <col style="width:15%">
                <col style="width:11%">
                <col style="width:5%">
                <col style="width:10%">
                <col style="width:12%">
                <col style="width:7%">
                <col style="width:13%">
                <col style="width:12%">
                <col style="width:12%">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Anak</th>
                    <th>NIK (Disamarkan)</th>
                    <th>Usia</th>
                    <th>Dusun</th>
                    <th>Kategori ATS</th>
                    <th>Jenjang</th>
                    <th>Pendidikan Terakhir &amp; Alasan</th>
                    <th>Status Tindak Lanjut</th>
                    <th>Rencana &amp; Tujuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    @php
                        $resident = $record->resident;
                        $nik = $resident?->nik;
                    @endphp
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $resident?->full_name ?? '—' }}</strong>
                            <br><span class="muted">{{ $resident?->gender === 'FEMALE' ? 'Perempuan' : 'Laki-laki' }}</span>
                        </td>
                        <td class="mono center">{{ $nik ? \App\Support\SensitiveData::maskIdentifier($nik) : '—' }}</td>
                        <td class="center">{{ $resident?->birth_date ? $resident->birth_date->age.' thn' : '—' }}</td>
                        <td>{{ $resident?->hamlet?->name ?? 'Belum diisi' }}</td>
                        <td>{{ \App\Models\OutOfSchoolChild::CATEGORIES[$record->category] ?? $record->category }}</td>
                        <td class="center">{{ $record->education_level }}</td>
                        <td>
                            {{ $record->last_grade ?: '—' }}
                            @if ($record->reason)
                                <br><span class="muted">{{ \App\Models\OutOfSchoolChild::REASONS[$record->reason] ?? $record->reason }}</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ \App\Models\OutOfSchoolChild::FOLLOW_UP_STATUSES[$record->follow_up_status] ?? $record->follow_up_status }}</strong>
                            @if ($record->assessed_at)
                                <br><span class="muted">Data: {{ $record->assessed_at->format('d/m/Y') }}</span>
                            @endif
                        </td>
                        <td>
                            {{ $record->follow_up_plan ? (\App\Models\OutOfSchoolChild::FOLLOW_UP_PLANS[$record->follow_up_plan] ?? $record->follow_up_plan) : '—' }}
                            @if ($record->target_institution_name)
                                <br><span class="muted">Tujuan: {{ $record->target_institution_name }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="center">Belum ada data Anak Tidak Sekolah sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <h2>Daftar Anak Usia Sekolah Terdeteksi Radar</h2>
        <table class="data">
            <colgroup>
                <col style="width:4%">
                <col style="width:18%">
                <col style="width:12%">
                <col style="width:6%">
                <col style="width:12%">
                <col style="width:13%">
                <col style="width:13%">
                <col style="width:22%">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Anak</th>
                    <th>NIK (Disamarkan)</th>
                    <th>Usia</th>
                    <th>Dusun</th>
                    <th>Pendidikan di DDK</th>
                    <th>Jenjang Seharusnya</th>
                    <th>Status &amp; Keterangan Deteksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($radarRows as $row)
                    @php
                        $resident = $row['resident'];
                        $analysis = $row['analysis'];
                        $record = $row['record'];
                    @endphp
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $resident->full_name }}</strong>
                            <br><span class="muted">{{ $resident->gender === 'FEMALE' ? 'Perempuan' : 'Laki-laki' }}</span>
                        </td>
                        <td class="mono center">{{ $resident->nik ? \App\Support\SensitiveData::maskIdentifier($resident->nik) : '—' }}</td>
                        <td class="center">{{ $analysis['age'] }} thn</td>
                        <td>{{ $resident->hamlet?->name ?? 'Belum diisi' }}</td>
                        <td>{{ $analysis['recorded_education_label'] }}</td>
                        <td>{{ $analysis['expected_level_label'] }}</td>
                        <td>
                            <strong>{{ $record ? (\App\Models\OutOfSchoolChild::CATEGORIES[$record->category] ?? $record->category) : 'Belum Dikonfirmasi' }}</strong>
                            <br><span class="muted">{{ $analysis['summary'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="center">Tidak ada anak terdeteksi ketidaksesuaian pendidikan pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <table class="signatures">
        <tr>
            <td>
                MENGETAHUI,<br>
                KEPALA {{ mb_strtoupper($village->type ?: 'DESA') }} {{ mb_strtoupper($village->name) }}
                <div class="space"></div>
                <strong><u>{{ mb_strtoupper($head?->official_name ?? '................................') }}</u></strong>
            </td>
            <td>
                {{ $village->name }}, {{ now()->translatedFormat('d F Y') }}<br>
                SEKRETARIS {{ mb_strtoupper($village->type ?: 'DESA') }} {{ mb_strtoupper($village->name) }}
                <div class="space"></div>
                <strong><u>{{ mb_strtoupper($secretary?->official_name ?? '................................') }}</u></strong>
            </td>
        </tr>
    </table>
</body>
</html>
