<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Aset {{ $asset->inventory_number }}</title>
    <style>
        @page { margin: 4mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #111827; margin: 0; font-size: 7.5pt; }
        .card { border: 1.5px solid #065f46; border-radius: 6px; padding: 6px 8px; }
        .hdr { border-bottom: 1px solid #d1d5db; padding-bottom: 3px; margin-bottom: 5px; font-size: 7pt; font-weight: bold; color: #065f46; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        .qr { width: 58px; text-align: center; vertical-align: middle; }
        .qr img { width: 54px; height: 54px; }
        .info { padding-left: 8px; vertical-align: top; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 7.5pt; font-weight: bold; color: #065f46; }
        .name { font-size: 9pt; font-weight: bold; margin: 2px 0; }
        .meta { font-size: 7pt; color: #4b5563; line-height: 1.35; }
    </style>
</head>
<body>
    <div class="card">
        <div class="hdr">Inventaris Milik Pemerintah Desa {{ $asset->village?->name }}</div>
        <table>
            <tr>
                <td class="qr">
                    <img src="{{ $qrSvgDataUri }}" alt="QR {{ $asset->inventory_number }}">
                </td>
                <td class="info">
                    <div class="code">{{ $asset->inventory_number }}</div>
                    <div class="name">{{ $asset->name }}</div>
                    <div class="meta">
                        Kategori: {{ $asset->category?->code }} &middot; {{ $asset->category?->name }}<br>
                        Lokasi: {{ $asset->location?->name ?? '—' }}<br>
                        Perolehan: {{ $asset->acquired_at?->format('d/m/Y') ?? '—' }} &middot; {{ $asset->ownershipStatusLabel() }}
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
