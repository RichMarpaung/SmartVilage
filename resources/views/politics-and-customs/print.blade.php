<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Politik &amp; Adat Desa {{ $village->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { color: #111; font-family: DejaVu Sans, sans-serif; font-size: 8px; }
        h1 { margin: 4px 0 2px; text-align: center; font-size: 13px; letter-spacing: 0.4px; text-transform: uppercase; }
        h2 { margin: 14px 0 5px; font-size: 9.5px; text-transform: uppercase; color: #064e3b; border-left: 3px solid #059669; padding-left: 6px; }
        .sub { margin: 0 0 10px; text-align: center; font-size: 8.5px; color: #555; }
        .meta-filter { margin: 0 0 8px; text-align: center; font-size: 7.5px; color: #475569; }
        .recap { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .recap td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 8px; text-align: center; }
        .recap .num { font-size: 13px; font-weight: bold; color: #065f46; display: block; }
        .data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .data thead { display: table-header-group; }
        .data tr { page-break-inside: avoid; }
        .data th, .data td { border: 1px solid #334155; padding: 4px 5px; vertical-align: middle; word-wrap: break-word; }
        .data th { background: #ecfdf5; text-align: center; font-size: 7.2px; text-transform: uppercase; color: #064e3b; }
        .center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 7.3px; }
        .muted { color: #64748b; font-size: 7px; }
        .badge-active { color: #065f46; font-weight: bold; }
        .badge-inactive { color: #64748b; }
        .signatures { width: 100%; margin-top: 18px; border: 0; page-break-inside: avoid; }
        .signatures td { width: 50%; border: 0; text-align: center; font-size: 8.5px; line-height: 1.5; }
        .space { height: 42px; }
    </style>
</head>
<body>
    @include('partials.village-book-header')

    @php
        $title = match ($section) {
            'politics' => $selectedParty
                ? 'Laporan Kader & Pengurus '.$selectedParty->name
                : 'Laporan Partai Politik & Kader',
            'customs' => 'Laporan Ketua Adat & Pemangku Adat',
            default => 'Laporan Data Politik & Adat Desa',
        };
    @endphp

    <h1>{{ $title }}</h1>
    <p class="sub">
        Rekapitulasi resmi {{ $village->name }} · Dicetak {{ $printedAt }}
    </p>

    @if ($filters['status'] !== '' || $filters['position'] !== '' || $filters['search'] !== '')
        <p class="meta-filter">
            Filter aktif:
            @if ($filters['search'] !== '') Pencarian "{{ $filters['search'] }}" @endif
            @if ($filters['position'] !== '') · Jabatan: {{ \App\Models\CustomaryLeader::POSITIONS[$filters['position']] ?? $filters['position'] }} @endif
            @if ($filters['status'] !== '') · Status: {{ $filters['status'] === 'ACTIVE' ? 'Aktif' : 'Tidak Aktif' }} @endif
        </p>
    @endif

    <table class="recap">
        <tr>
            @if (in_array($section, ['all', 'politics'], true))
                <td>
                    <span class="num">{{ $summary['parties_total'] }}</span>
                    Partai Politik ({{ $summary['parties_active'] }} Aktif)
                </td>
                <td>
                    <span class="num">{{ $summary['cadres_total'] }}</span>
                    Kader &amp; Pengurus ({{ $summary['cadres_active'] }} Aktif)
                </td>
            @endif
            @if (in_array($section, ['all', 'customs'], true))
                <td>
                    <span class="num">{{ $summary['institutions_total'] }}</span>
                    Lembaga / Suku Adat
                </td>
                <td>
                    <span class="num">{{ $summary['customs_total'] }}</span>
                    Ketua &amp; Pemangku Adat ({{ $summary['customs_active'] }} Aktif)
                </td>
            @endif
        </tr>
    </table>

    @if (in_array($section, ['all', 'politics'], true))
        @if (! $selectedParty)
            <h2>{{ $section === 'all' ? 'A. ' : '' }}Daftar Partai Politik</h2>
            <table class="data">
                <colgroup>
                    <col style="width:4%">
                    <col style="width:22%">
                    <col style="width:16%">
                    <col style="width:18%">
                    <col style="width:23%">
                    <col style="width:8%">
                    <col style="width:9%">
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Partai Politik</th>
                        <th>No. SK / Registrasi</th>
                        <th>Ketua DPC / Ranting</th>
                        <th>Alamat Sekretariat</th>
                        <th>Kader</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($parties as $party)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td>
                                <strong>{{ $party->name }}</strong>
                                @if ($party->abbreviation)
                                    <span class="muted">({{ $party->abbreviation }})</span>
                                @endif
                                @if ($party->notes)
                                    <br><span class="muted">{{ $party->notes }}</span>
                                @endif
                            </td>
                            <td class="mono">{{ $party->registration_number ?: '—' }}</td>
                            <td>{{ $party->chairperson_name ?: '—' }}</td>
                            <td>{{ $party->secretariat_address ?: '—' }}</td>
                            <td class="center"><strong>{{ $party->cadres_count }}</strong> org</td>
                            <td class="center">
                                <span class="{{ $party->status === 'ACTIVE' ? 'badge-active' : 'badge-inactive' }}">
                                    {{ \App\Models\PoliticalParty::STATUSES[$party->status] ?? $party->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="center">Belum ada data partai politik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <h2>{{ $section === 'all' ? 'B. ' : ($selectedParty ? '' : 'B. ') }}Daftar Kader &amp; Pengurus Partai Politik{{ $selectedParty ? ' — '.$selectedParty->name : '' }}</h2>
        <table class="data">
            <colgroup>
                <col style="width:4%">
                <col style="width:17%">
                <col style="width:19%">
                <col style="width:13%">
                <col style="width:12%">
                <col style="width:12%">
                <col style="width:9%">
                <col style="width:6%">
                <col style="width:8%">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Partai Politik</th>
                    <th>Nama Kader</th>
                    <th>NIK (Disamarkan)</th>
                    <th>Jabatan / Peran</th>
                    <th>No. KTA</th>
                    <th>Tgl Bergabung</th>
                    <th>SK</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cadres as $cadre)
                    @php($nik = $cadre->displayNik())
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $cadre->party?->name ?? '—' }}</strong>
                            @if ($cadre->party?->abbreviation)
                                <span class="muted">({{ $cadre->party->abbreviation }})</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $cadre->displayName() }}</strong>
                            @if ($cadre->is_manual_entry)
                                <br><span class="muted">Input manual</span>
                            @endif
                        </td>
                        <td class="mono center">{{ $nik ? \App\Support\SensitiveData::maskIdentifier($nik) : '—' }}</td>
                        <td>{{ \App\Models\PoliticalPartyCadre::ROLES[$cadre->role] ?? $cadre->role }}</td>
                        <td class="mono">{{ $cadre->kta_number ?: '—' }}</td>
                        <td class="center">{{ $cadre->joined_at ? $cadre->joined_at->format('d/m/Y') : '—' }}</td>
                        <td class="center">{{ $cadre->sk_document_path ? 'Ada' : '—' }}</td>
                        <td class="center">
                            <span class="{{ $cadre->status === 'ACTIVE' ? 'badge-active' : 'badge-inactive' }}">
                                {{ \App\Models\PoliticalPartyCadre::STATUSES[$cadre->status] ?? $cadre->status }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="center">Belum ada data kader partai politik.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if (in_array($section, ['all', 'customs'], true))
        <h2>{{ $section === 'all' ? 'C. ' : '' }}Daftar Ketua Adat &amp; Pemangku Adat</h2>
        <table class="data">
            <colgroup>
                <col style="width:4%">
                <col style="width:20%">
                <col style="width:13%">
                <col style="width:15%">
                <col style="width:17%">
                <col style="width:12%">
                <col style="width:11%">
                <col style="width:8%">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Lengkap</th>
                    <th>NIK (Disamarkan)</th>
                    <th>Jabatan Adat</th>
                    <th>Lembaga / Suku Adat</th>
                    <th>No. SK Pengukuhan</th>
                    <th>Masa Bakti</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customLeaders as $leader)
                    @php($nik = $leader->displayNik())
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $leader->displayName() }}</strong>
                            @if ($leader->is_manual_entry)
                                <br><span class="muted">Input manual</span>
                            @endif
                            @if ($leader->notes)
                                <br><span class="muted">{{ $leader->notes }}</span>
                            @endif
                        </td>
                        <td class="mono center">{{ $nik ? \App\Support\SensitiveData::maskIdentifier($nik) : '—' }}</td>
                        <td>{{ $leader->positionLabel() }}</td>
                        <td>{{ $leader->customary_institution }}</td>
                        <td class="mono">{{ $leader->decree_number ?: '—' }}</td>
                        <td class="center">
                            {{ $leader->appointed_at ? $leader->appointed_at->format('d/m/Y') : '—' }}
                            @if ($leader->term_end_at)
                                <br><span class="muted">s/d {{ $leader->term_end_at->format('d/m/Y') }}</span>
                            @endif
                        </td>
                        <td class="center">
                            <span class="{{ $leader->status === 'ACTIVE' ? 'badge-active' : 'badge-inactive' }}">
                                {{ \App\Models\CustomaryLeader::STATUSES[$leader->status] ?? $leader->status }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="center">Belum ada data ketua atau pemangku adat.</td></tr>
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
