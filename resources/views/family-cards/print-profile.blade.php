<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Virtual KK {{ $card->number }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111827; line-height: 1.3; margin: 0; }
        .disclaimer { border: 1px solid #f59e0b; background: #fffbeb; color: #78350f; padding: 5px 8px; border-radius: 4px; font-size: 7.5px; margin-bottom: 8px; }
        .kk-frame { border: 1.5px solid #0c4a6e; padding: 10px 12px; background: #f8fafc; }
        .kk-header { text-align: center; border-bottom: 1.5px solid #0c4a6e; padding-bottom: 6px; margin-bottom: 8px; }
        .kk-sub { font-size: 7.5px; font-weight: bold; letter-spacing: 1.2px; color: #075985; text-transform: uppercase; }
        .kk-title { font-size: 16px; font-weight: bold; letter-spacing: 1.5px; margin: 2px 0; color: #0f172a; }
        .kk-no { font-size: 11px; font-weight: bold; letter-spacing: 1px; color: #0c4a6e; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .meta-table td { border: 0; padding: 1.5px 4px; vertical-align: top; font-size: 8px; }
        .meta-label { width: 125px; color: #475569; font-weight: bold; }
        .meta-val { font-weight: bold; text-transform: uppercase; color: #0f172a; }
        table.kk-grid { width: 100%; border-collapse: collapse; margin-bottom: 8px; background: #fff; }
        table.kk-grid th, table.kk-grid td { border: 1px solid #64748b; padding: 3.5px 4px; vertical-align: top; text-align: left; }
        table.kk-grid th { background: #e0f2fe; color: #0c4a6e; font-size: 7px; text-transform: uppercase; font-weight: bold; }
        .center { text-align: center !important; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .upper { text-transform: uppercase; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .sign-table td { border: 0; width: 33.33%; text-align: center; vertical-align: top; font-size: 8px; }
        .sign-space { height: 34px; }
    </style>
</head>
<body>
    <div class="disclaimer">
        <strong>CATATAN PENTING:</strong> Virtual KK ini disusun dari data kependudukan internal desa untuk kemudahan informasi pelayanan dan <strong>BUKAN merupakan dokumen Kartu Keluarga resmi yang diterbitkan oleh Dinas Kependudukan dan Pencatatan Sipil (Dukcapil)</strong>.
    </div>

    <div class="kk-frame">
        <div class="kk-header">
            <div class="kk-sub">Republik Indonesia &middot; Salinan Virtual Internal Desa</div>
            <div class="kk-title">KARTU KELUARGA</div>
            <div class="kk-no">No. {{ $card->number }}</div>
        </div>

        <table class="meta-table">
            <tr>
                <td class="meta-label">Nama Kepala Keluarga</td>
                <td class="meta-val">: {{ $card->head?->full_name ?? '—' }}</td>
                <td class="meta-label">Desa / Kelurahan</td>
                <td class="meta-val">: {{ $card->village?->name ?? '—' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Alamat</td>
                <td class="meta-val">: {{ $card->address ?: '—' }}</td>
                <td class="meta-label">Kecamatan</td>
                <td class="meta-val">: {{ $card->village?->district?->name ?? '—' }}</td>
            </tr>
            <tr>
                <td class="meta-label">RT / RW</td>
                <td class="meta-val">: {{ $card->neighborhoodUnit ? $card->neighborhoodUnit->rt.' / '.$card->neighborhoodUnit->rw : '—' }}</td>
                <td class="meta-label">Kabupaten / Kota</td>
                <td class="meta-val">: {{ $card->village?->district?->regency?->name ?? '—' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Kode Pos</td>
                <td class="meta-val">: {{ $card->postal_code ?: '—' }}</td>
                <td class="meta-label">Provinsi</td>
                <td class="meta-val">: {{ $card->village?->district?->regency?->province?->name ?? '—' }}</td>
            </tr>
        </table>

        <table class="kk-grid">
            <thead>
                <tr>
                    <th class="center" style="width:22px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>NIK</th>
                    <th>Jenis Kelamin</th>
                    <th>Tempat Lahir</th>
                    <th>Tanggal Lahir</th>
                    <th>Agama</th>
                    <th>Pendidikan</th>
                    <th>Jenis Pekerjaan</th>
                    <th class="center" style="width:38px;">Gol. Darah</th>
                </tr>
            </thead>
            <tbody>
                @forelse($card->members as $idx => $member)
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td class="upper"><strong>{{ $member->full_name }}</strong></td>
                        <td class="mono">{{ $member->nik }}</td>
                        <td>{{ $member->gender === 'MALE' ? 'LAKI-LAKI' : ($member->gender === 'FEMALE' ? 'PEREMPUAN' : '—') }}</td>
                        <td class="upper">{{ $member->birth_place ?: '—' }}</td>
                        <td>{{ $member->birth_date?->format('d-m-Y') ?? '—' }}</td>
                        <td class="upper">{{ $member->religion ?: '—' }}</td>
                        <td class="upper">{{ $member->education ?: '—' }}</td>
                        <td class="upper">{{ $member->occupation ?: '—' }}</td>
                        <td class="center upper">{{ $member->blood_type ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="center">Belum ada anggota keluarga tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="kk-grid">
            <thead>
                <tr>
                    <th class="center" style="width:22px;">No</th>
                    <th>Status Perkawinan</th>
                    <th>Tanggal Perkawinan</th>
                    <th>Status Hubungan Dalam Keluarga</th>
                    <th>Kewarganegaraan</th>
                    <th>No. Paspor</th>
                    <th>Nama Ayah</th>
                    <th>Nama Ibu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($card->members as $idx => $member)
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td class="upper">{{ $member->marital_status ?: '—' }}</td>
                        <td>{{ $member->marriage_date?->format('d-m-Y') ?? '—' }}</td>
                        <td class="upper"><strong>{{ $relationshipOptions[$member->family_relationship] ?? str($member->family_relationship)->headline() }}</strong></td>
                        <td class="upper">{{ $member->citizenship ?: 'WNI' }}</td>
                        <td class="mono">{{ $member->passport_number ?: '—' }}</td>
                        <td class="upper">{{ $member->father_name ?: '—' }}</td>
                        <td class="upper">{{ $member->mother_name ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="center">Belum ada anggota keluarga tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="sign-table">
            <tr>
                <td>
                    <div>Dikeluarkan / Dicatat Tanggal</div>
                    <div><strong>{{ $card->issued_date?->format('d-m-Y') ?? now()->format('d-m-Y') }}</strong></div>
                </td>
                <td>
                    <div>Kepala Keluarga</div>
                    <div class="sign-space"></div>
                    <div class="upper"><strong><u>{{ $card->head?->full_name ?? '—' }}</u></strong></div>
                </td>
                <td>
                    <div>Data Internal Pemerintah {{ $card->village?->type ?? 'Desa' }} {{ $card->village?->name ?? '' }}</div>
                    <div class="sign-space"></div>
                    <div><strong>Salinan Virtual KK (Non-Dukcapil)</strong></div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
