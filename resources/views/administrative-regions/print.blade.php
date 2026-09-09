<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Wilayah Administrasi {{ $village->name }}</title><style>@page{size:A4 portrait;margin:16mm}body{font-family:Arial,sans-serif;color:#111;font-size:11px}h1{text-align:center;font-size:18px;margin:0 0 4px}p.meta{text-align:center;margin:0 0 20px;color:#444}table{width:100%;border-collapse:collapse;margin-bottom:20px}th,td{border:1px solid #555;padding:6px;text-align:left;vertical-align:top}th{background:#eee}h2{font-size:14px;margin:18px 0 7px}.no-print{margin-bottom:16px}@media print{.no-print{display:none}}</style></head><body>
<button class="no-print" onclick="window.print()">Cetak</button>
<h1>WILAYAH ADMINISTRASI DESA {{ strtoupper($village->name) }}</h1>
<p class="meta">Kecamatan {{ $village->district?->name }}, Kabupaten {{ $village->district?->regency?->name }}, Provinsi {{ $village->district?->regency?->province?->name }}</p>
<h2>Hierarki Dusun, RW, dan RT</h2>
<table><thead><tr><th>No.</th><th>Dusun</th><th>RW</th><th>RT</th><th>Status</th></tr></thead><tbody>
@php($number = 1)
@forelse($village->hamlets as $hamlet)
    @if($hamlet->communityUnits->isEmpty())<tr><td>{{ $number++ }}</td><td>{{ $hamlet->name }}</td><td>—</td><td>—</td><td>{{ $hamlet->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>@endif
    @foreach($hamlet->communityUnits as $rw)
        @if($rw->neighborhoodUnits->isEmpty())<tr><td>{{ $number++ }}</td><td>{{ $hamlet->name }}</td><td>RW {{ $rw->number }}</td><td>—</td><td>{{ $rw->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>@endif
        @foreach($rw->neighborhoodUnits as $rt)<tr><td>{{ $number++ }}</td><td>{{ $hamlet->name }}</td><td>RW {{ $rw->number }}</td><td>RT {{ $rt->rt }}</td><td>{{ $rt->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>@endforeach
    @endforeach
@empty<tr><td colspan="5">Belum ada data wilayah.</td></tr>@endforelse
</tbody></table>
<h2>Lingkungan, Blok, Komplek, dan Perumahan</h2>
<table><thead><tr><th>No.</th><th>Jenis</th><th>Nama</th><th>Induk</th><th>Status</th></tr></thead><tbody>
@forelse($village->administrativeAddressAreas as $index => $area)<tr><td>{{ $index + 1 }}</td><td>{{ \App\Models\AdministrativeAddressArea::TYPES[$area->type] ?? $area->type }}</td><td>{{ $area->name }}</td><td>{{ $area->neighborhoodUnit ? 'RT '.$area->neighborhoodUnit->rt : ($area->communityUnit ? 'RW '.$area->communityUnit->number : ($area->hamlet?->name ?? 'Desa')) }}</td><td>{{ $area->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>@empty<tr><td colspan="5">Belum ada area alamat.</td></tr>@endforelse
</tbody></table></body></html>
