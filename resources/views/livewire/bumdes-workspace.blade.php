<div class="space-y-6">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Aksi tidak dapat diproses" />

    @if($requiresVillage)
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <x-filter.bar><div class="w-full sm:max-w-md"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa..." /></div></x-filter.bar>
        </section>
    @endif

    @if(!$villageId)
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-10 text-center shadow-lg"><x-icon name="building" class="mx-auto h-12 w-12 text-emerald-500" /><h2 class="mt-4 text-xl font-bold text-stone-900">Pilih desa terlebih dahulu</h2><p class="mt-2 text-sm text-stone-500">Data BUM Desa mengikuti cakupan wilayah akun Anda.</p></section>
    @elseif(!$bumdes)
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-10 text-center shadow-lg"><span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="building" class="h-8 w-8" /></span><h2 class="mt-4 text-xl font-bold text-stone-900">BUM Desa belum didaftarkan</h2><p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-stone-500">Buat profil dan legalitas terlebih dahulu. Sistem akan menyiapkan Kas Utama serta menghubungkannya dengan data lembaga desa.</p>@if($canManage)<x-button wire:click="openProfile" class="mt-5"><x-icon name="file-plus" class="h-4 w-4" /> Buat Profil BUM Desa</x-button>@endif</section>
    @else
        @if($section === 'bumdes_dashboard')
            {{-- Header Ringkasan Keuangan & Usaha BUMDes --}}
            <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 p-5 text-white shadow-lg shadow-emerald-950/15 sm:p-6">
                <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-emerald-100 backdrop-blur">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_8px_2px] shadow-emerald-400/60"></span>
                            BUM Desa · {{ $bumdes->legal_status ?: 'Badan Hukum Desa' }}
                        </span>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $bumdes->name }}</h2>
                        <p class="mt-1 text-xs text-emerald-100/80 sm:text-sm">Pantau pergerakan kas, omzet penjualan, piutang operasional, dan ketersediaan stok produk.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                            <p class="text-xs font-medium text-emerald-200">Unit Usaha Aktif</p>
                            <p class="text-xl font-bold">{{ $stats['units'] }} Unit</p>
                        </div>
                        @if($stats['low_stock'] > 0)
                            <div class="rounded-2xl border border-amber-400/30 bg-amber-500/20 px-4 py-2.5 text-amber-200 backdrop-blur">
                                <p class="text-xs font-medium">Perhatian Stok</p>
                                <p class="text-xl font-bold text-amber-300">{{ $stats['low_stock'] }} Barang Menipis</p>
                            </div>
                        @endif
                        <a href="{{ $village ? route('bumdes.showcase', ['desa' => $village->uid]) : route('bumdes.showcase') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-2xl bg-amber-400 px-4 py-3 text-xs font-extrabold text-emerald-950 shadow-md transition hover:bg-amber-300">
                            <x-icon name="globe" class="h-4 w-4" />
                            <span>Lihat Etalase BUMDes &rarr;</span>
                        </a>
                    </div>
                </div>
            </section>

            {{-- Kartu Metrik Keuangan Utama --}}
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Total Pendapatan</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="chart" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">Rp {{ number_format($stats['revenue'], 2, ',', '.') }}</p>
                    <p class="mt-1 text-xs font-medium text-stone-500">Akumulasi penjualan & penerimaan jasa</p>
                </article>

                <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Laba Berjalan</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-teal-50 text-teal-600 ring-1 ring-teal-100"><x-icon name="spark" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-2xl font-extrabold {{ $stats['profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }} tabular-nums">Rp {{ number_format($stats['profit'], 2, ',', '.') }}</p>
                    <p class="mt-1 text-xs font-medium text-stone-500">Laba bersih setelah HPP & biaya operasional</p>
                </article>

                <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Saldo Kas & Bank</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100"><x-icon name="file" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">Rp {{ number_format($stats['cash'], 2, ',', '.') }}</p>
                    <p class="mt-1 text-xs font-medium text-stone-500">Likuiditas kas operasional siap pakai</p>
                </article>

                <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Posisi Piutang Usaha</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"><x-icon name="clock" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-2xl font-extrabold text-amber-700 tabular-nums">Rp {{ number_format($stats['receivable'], 2, ',', '.') }}</p>
                    <p class="mt-1 text-xs font-medium text-stone-500">Tagihan berjalan ke pelanggan / mitra</p>
                </article>
            </section>

            {{-- Ringkasan Kewajiban & Inventori --}}
            <section class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                        <div>
                            <h3 class="font-bold text-stone-900">Kewajiban & Hutang Usaha</h3>
                            <p class="text-xs text-stone-500">Kewajiban pembayaran ke pemasok barang/jasa</p>
                        </div>
                        <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700 ring-1 ring-rose-200">Rp {{ number_format($stats['payable'], 2, ',', '.') }}</span>
                    </div>
                    <div class="mt-4 flex items-center justify-between text-xs text-stone-500">
                        <span>Status perputaran modal:</span>
                        <span class="font-semibold text-stone-700">{{ $stats['payable'] > 0 ? 'Terdapat tagihan jatuh tempo yang perlu diproses' : 'Semua kewajiban pemasok telah diselesaikan' }}</span>
                    </div>
                </div>

                <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                        <div>
                            <h3 class="font-bold text-stone-900">Kesehatan Stok Produk</h3>
                            <p class="text-xs text-stone-500">Pemantauan persediaan barang dagang</p>
                        </div>
                        <span class="rounded-full {{ $stats['low_stock'] > 0 ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' }} px-3 py-1 text-xs font-bold">
                            {{ $stats['low_stock'] > 0 ? $stats['low_stock'].' Produk Menipis' : 'Stok Aman' }}
                        </span>
                    </div>
                    <div class="mt-4 flex items-center justify-between text-xs text-stone-500">
                        <span>Peringatan inventori:</span>
                        <span class="font-semibold text-stone-700">{{ $stats['low_stock'] > 0 ? 'Lakukan pengadaan ulang untuk produk yang berada di bawah stok minimum' : 'Seluruh barang berada di atas batas minimum stok' }}</span>
                    </div>
                </div>
            </section>
        @else
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach([
                    ['Unit Aktif',$stats['units'],'building'],
                    ['Pendapatan','Rp '.number_format($stats['revenue'],2,',','.'),'chart'],
                    ['Laba Berjalan','Rp '.number_format($stats['profit'],2,',','.'),'spark'],
                    ['Saldo Kas/Bank','Rp '.number_format($stats['cash'],2,',','.'),'file'],
                ] as [$label,$value,$icon])
                    <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5"><div class="flex items-center justify-between gap-4"><div><p class="text-sm font-semibold text-stone-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold tabular-nums text-stone-900">{{ $value }}</p></div><span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon :name="$icon" class="h-6 w-6" /></span></div></article>
                @endforeach
            </section>
        @endif

        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6"><div><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">BUM Desa</span><h2 class="mt-2 text-2xl font-bold text-stone-900">{{ $sectionTitle }}</h2><p class="mt-1 text-sm text-stone-500">{{ $bumdes->name }} · data usaha dan keuangan terpisah dari kas Pemerintah Desa.</p></div><div class="flex flex-wrap gap-2">
                @if($section === 'bumdes_profile' && $canManage)<x-button variant="secondary" wire:click="openProfile"><x-icon name="pencil" class="h-4 w-4" /> Profil</x-button><x-button wire:click="openCreate('unit')"><x-icon name="file-plus" class="h-4 w-4" /> Unit Usaha</x-button>
                @elseif($section === 'bumdes_parties' && $canManage)<x-button wire:click="openCreate('party')"><x-icon name="file-plus" class="h-4 w-4" /> Pelanggan/Supplier</x-button>
                @elseif($section === 'bumdes_products' && $canManage)<x-button wire:click="openCreate('product')"><x-icon name="file-plus" class="h-4 w-4" /> Produk/Jasa</x-button>
                @elseif($section === 'bumdes_inventory' && $canOperate)<x-button wire:click="openCreate('stock')"><x-icon name="refresh" class="h-4 w-4" /> Penyesuaian Stok</x-button>
                @elseif(in_array($section,['bumdes_sales','bumdes_purchases']) && $canOperate)<x-button wire:click="openCreate('transaction')"><x-icon name="file-plus" class="h-4 w-4" /> {{ $section === 'bumdes_sales' ? 'Penjualan' : 'Pembelian' }}</x-button>
                @elseif($section === 'bumdes_cash' && $canFinance)<x-button variant="secondary" wire:click="openCreate('cash')">Tambah Kas/Bank</x-button><x-button wire:click="openCreate('transaction')">Catat Transaksi</x-button>
                @elseif($section === 'bumdes_assets' && $canManage)<x-button wire:click="openCreate('asset')"><x-icon name="file-plus" class="h-4 w-4" /> Aset</x-button>@endif
            </div></div>

            @if($section === 'bumdes_cash' && !empty($cashAccountsSummary))
                <div class="grid gap-3 border-t border-stone-100 bg-stone-50/40 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($cashAccountsSummary as $acc)
                        <div class="rounded-2xl border border-stone-200/70 bg-white p-4 shadow-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-stone-400">{{ $acc['type'] === 'BANK' ? ($acc['bank_name'] ?: 'Rekening Bank') : 'Kas Tunai' }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $acc['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $acc['is_active'] ? 'Aktif' : 'Nonaktif' }}</span>
                            </div>
                            <p class="mt-1 text-sm font-bold text-stone-900">{{ $acc['name'] }}</p>
                            @if($acc['account_number'])<p class="text-xs text-stone-400">No. Rek: {{ $acc['account_number'] }}</p>@endif
                            <p class="mt-2 text-lg font-extrabold tabular-nums {{ $acc['balance'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">Rp {{ number_format($acc['balance'], 2, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(!in_array($section,['bumdes_dashboard','bumdes_reports']))
                <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" /></x-filter.bar>
                <x-filter.bar><x-filter.search wire:model.live.debounce.400ms="search" placeholder="Cari data BUM Desa..." label="Pencarian" loading-target="search" /></x-filter.bar>
            @endif

            @if($section === 'bumdes_reports')
                <div class="grid gap-4 border-t border-stone-100 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach([['Pendapatan',$stats['revenue']],['Beban Operasional',$stats['expense']],['Laba Berjalan',$stats['profit']],['Piutang',$stats['receivable']],['Hutang',$stats['payable']],['Saldo Kas/Bank',$stats['cash']]] as [$label,$value])<article class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4"><p class="text-xs font-bold uppercase tracking-wider text-stone-400">{{ $label }}</p><p class="mt-2 text-xl font-bold text-stone-900">Rp {{ number_format($value,2,',','.') }}</p></article>@endforeach
                </div>
                <div class="flex flex-wrap items-end justify-between gap-4 border-t border-stone-100 px-5 py-4">
                    <p class="text-sm text-stone-500">Laporan dihitung hanya dari transaksi yang telah diposting. Pendapatan dan beban HPP berasal dari jurnal otomatis.</p>
                    @if(auth()->user()->hasPermission('bumdes.export'))
                        <form method="GET" action="{{ route('bumdes.report.print') }}" target="_blank" class="flex flex-wrap items-end gap-2">
                            <input type="hidden" name="village_id" value="{{ $villageId }}">
                            <label class="w-32">
                                <span class="mb-1 block text-xs font-bold uppercase tracking-wider text-stone-500">Tahun</span>
                                <x-select name="year" wire:model="reportYear">
                                    @foreach(range((int) now()->year, max(2023, (int) now()->year - 4)) as $yr)
                                        <option value="{{ $yr }}">{{ $yr }}</option>
                                    @endforeach
                                </x-select>
                            </label>
                            <x-button type="submit"><x-icon name="download" class="h-4 w-4" /> Cetak PDF</x-button>
                            <x-button type="submit" variant="secondary" formaction="{{ route('bumdes.report.download') }}">Unduh CSV</x-button>
                        </form>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto border-t border-stone-100"><table class="min-w-full"><thead><tr class="bg-stone-50/70 text-left">
                    @foreach(match($section){'bumdes_profile'=>['Kode','Unit Usaha','Jenis','Pengelola'],'bumdes_parties'=>['Nama','Jenis','Kontak','Sumber'],'bumdes_products','bumdes_inventory'=>['Kode','Produk/Jasa','Unit Usaha','Harga/Stok'],'bumdes_assets'=>['Kode','Aset','Kepemilikan','Nilai/Kondisi'],'bumdes_audit'=>['Waktu','Aktivitas','Pelaksana','Keterangan'],default=>['Nomor','Tanggal','Uraian','Nilai/Status']} as $heading)<th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">{{ $heading }}</th>@endforeach
                    <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[.12em] text-stone-500">Aksi</th></tr></thead><tbody>
                    @forelse($table['rows'] as $row)<tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                        @if($section === 'bumdes_profile')<td class="px-5 py-3 text-sm font-bold">{{ $row->code }}</td><td class="px-5 py-3 text-sm"><strong>{{ $row->name }}</strong></td><td class="px-5 py-3 text-sm">{{ str($row->business_type)->replace('_',' ')->title() }}</td><td class="px-5 py-3 text-sm">{{ $row->manager?->full_name ?? '—' }}</td>
                        @elseif($section === 'bumdes_parties')<td class="px-5 py-3 text-sm font-bold">{{ $row->name }}</td><td class="px-5 py-3 text-sm">{{ ['CUSTOMER'=>'Pelanggan','SUPPLIER'=>'Supplier','PARTNER'=>'Mitra'][$row->type] }}</td><td class="px-5 py-3 text-sm">{{ $row->phone ?: ($row->email ?: '—') }}</td><td class="px-5 py-3 text-sm">{{ $row->reference_type ? class_basename($row->reference_type) : 'Manual' }}</td>
                        @elseif(in_array($section,['bumdes_products','bumdes_inventory']))<td class="px-5 py-3 text-sm font-bold">{{ $row->code }}</td><td class="px-5 py-3 text-sm"><strong>{{ $row->name }}</strong><p class="text-xs text-stone-400">{{ $row->type === 'GOODS' ? 'Barang' : 'Jasa' }}</p></td><td class="px-5 py-3 text-sm">{{ $row->businessUnit?->name }}</td><td class="px-5 py-3 text-sm">@if($section === 'bumdes_inventory')<strong class="{{ $row->current_stock <= $row->minimum_stock ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format($row->current_stock,3,',','.') }} {{ $row->unit }}</strong><p class="text-xs text-stone-400">Minimum {{ number_format($row->minimum_stock,3,',','.') }}</p>@else Rp {{ number_format($row->selling_price,2,',','.') }}@endif</td>
                        @elseif($section === 'bumdes_assets')<td class="px-5 py-3 text-sm font-bold">{{ $row->code }}</td><td class="px-5 py-3 text-sm"><strong>{{ $row->name }}</strong><p class="text-xs text-stone-400">{{ $row->location ?: 'Lokasi belum diisi' }}</p></td><td class="px-5 py-3 text-sm">{{ $row->ownership === 'BUMDES' ? 'Milik BUM Desa' : 'Aset Desa Digunakan' }}</td><td class="px-5 py-3 text-sm">Rp {{ number_format($row->acquisition_value,2,',','.') }}<p class="text-xs text-stone-400">{{ str($row->condition)->replace('_',' ')->title() }}</p></td>
                        @elseif($section === 'bumdes_audit')<td class="px-5 py-3 text-sm whitespace-nowrap">{{ $row->occurred_at?->format('d/m/Y H:i') }}</td><td class="px-5 py-3 text-sm font-bold">{{ str($row->action)->replace('_',' ')->title() }}</td><td class="px-5 py-3 text-sm">{{ $row->actor?->name ?? 'Sistem' }}</td><td class="px-5 py-3 text-sm">{{ $row->description }}</td>
                        @else<td class="px-5 py-3 text-sm font-bold">{{ $row->number }}</td><td class="px-5 py-3 text-sm whitespace-nowrap">{{ $row->transaction_date?->format('d/m/Y') }}</td><td class="px-5 py-3 text-sm"><strong>{{ $row->description }}</strong><p class="text-xs text-stone-400">{{ $row->party?->name ?? $row->cashAccount?->name }}</p></td><td class="px-5 py-3 text-sm"><strong>Rp {{ number_format($row->total_amount,2,',','.') }}</strong><p class="text-xs font-bold {{ $row->status === 'DRAFT' ? 'text-amber-700' : 'text-emerald-700' }}">{{ $row->status }}</p></td>@endif
                        <td class="px-5 py-3 text-right whitespace-nowrap">@if($section === 'bumdes_profile' && $canManage)<x-button size="sm" variant="soft" wire:click="openEdit('unit','{{ $row->uid }}')">Ubah</x-button>@elseif($section === 'bumdes_parties' && $canManage)<x-button size="sm" variant="soft" wire:click="openEdit('party','{{ $row->uid }}')">Ubah</x-button>@elseif($section === 'bumdes_products' && $canManage)<x-button size="sm" variant="soft" wire:click="openEdit('product','{{ $row->uid }}')">Ubah</x-button>@elseif($section === 'bumdes_assets' && $canManage)<x-button size="sm" variant="soft" wire:click="openEdit('asset','{{ $row->uid }}')">Ubah</x-button>@elseif($section === 'bumdes_inventory')<x-button size="sm" variant="soft" wire:click="showStockCard('{{ $row->uid }}')">Kartu Stok</x-button> @if($canOperate)<x-button size="sm" wire:click="openStockAdjust('{{ $row->uid }}')">Sesuaikan</x-button>@endif @elseif($section !== 'bumdes_audit')<x-button size="sm" variant="soft" wire:click="showDetail('{{ $row->uid }}')">Detail</x-button>@if($row->status === 'DRAFT' && $canFinance)<x-button size="sm" wire:click="post('{{ $row->uid }}')">Posting</x-button>@elseif(in_array($row->status,['POSTED','PARTIAL']) && in_array($row->type,['SALE','PURCHASE']) && $canFinance)<x-button size="sm" wire:click="openPayment('{{ $row->uid }}')">Bayar</x-button>@endif@if(in_array($row->status,['POSTED','PAID']) && $canFinance)<x-button size="sm" variant="danger" wire:click="openReversal('{{ $row->uid }}')">Koreksi</x-button>@endif@endif</td>
                    </tr>@empty<tr><td colspan="5" class="px-6 py-14 text-center"><span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="folder" class="h-7 w-7" /></span><h3 class="mt-4 font-bold text-stone-800">Belum ada data</h3><p class="mt-1 text-sm text-stone-500">Tambahkan data pertama untuk memulai operasional BUM Desa.</p></td></tr>@endforelse
                    </tbody></table></div>
                @if($table['total'] > 0)<div class="flex items-center justify-between gap-4 border-t border-stone-100 px-5 py-4"><p class="text-sm font-semibold text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page'] <= 1">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button></div></div>@endif
            @endif
        </section>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-4xl"><form wire:submit="save" class="flex max-h-[88vh] flex-col"><div class="flex items-center justify-between border-b border-stone-100 px-5 py-4"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">BUM Desa</p><h3 class="mt-1 text-xl font-bold">{{ $editingUid ? 'Ubah' : 'Tambah' }} {{ ['profile'=>'Profil BUM Desa','unit'=>'Unit Usaha','party'=>'Pelanggan/Supplier','product'=>'Produk/Jasa','cash'=>'Kas/Bank','stock'=>'Penyesuaian Stok','transaction'=>'Transaksi','payment'=>'Pembayaran','asset'=>'Aset','reversal'=>'Koreksi Transaksi'][$formType] ?? 'Data' }}</h3></div><button type="button" wire:click="closeForm" class="rounded-xl p-2 text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button></div><div class="overflow-y-auto p-5"><div class="grid gap-4 sm:grid-cols-2">
            @if($formType === 'profile')
                <label><span class="mb-2 block text-sm font-bold">Nama BUM Desa</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Nomor Registrasi</span><x-input wire:model="form.registration_number" /></label><label><span class="mb-2 block text-sm font-bold">Nomor Perdes Pembentukan</span><x-input wire:model="form.legal_basis_number" /></label><label><span class="mb-2 block text-sm font-bold">Tanggal Pembentukan</span><x-input type="date" wire:model="form.established_at" /></label><label><span class="mb-2 block text-sm font-bold">Telepon</span><x-input wire:model="form.phone" /></label><label><span class="mb-2 block text-sm font-bold">Email</span><x-input type="email" wire:model="form.email" /></label><label><span class="mb-2 block text-sm font-bold">Status</span><x-select wire:model="form.status"><option value="ACTIVE">Aktif</option><option value="INACTIVE">Tidak aktif</option></x-select></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Alamat</span><x-textarea wire:model="form.address" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Catatan</span><x-textarea wire:model="form.notes" /></label>
            @elseif($formType === 'unit')
                <label><span class="mb-2 block text-sm font-bold">Kode Unit</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold">Nama Unit Usaha</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Jenis Usaha</span><x-select wire:model="form.business_type"><option value="PERDAGANGAN">Perdagangan</option><option value="PERTANIAN">Pertanian</option><option value="PETERNAKAN">Peternakan</option><option value="PERIKANAN">Perikanan</option><option value="AIR_BERSIH">Air Bersih</option><option value="SAMPAH">Pengelolaan Sampah</option><option value="PENYEWAAN">Penyewaan</option><option value="JASA">Jasa Lainnya</option></x-select></label><div><x-searchable-select label="Pengelola dari Data Penduduk" search-model="residentSearch" select-action="selectManager" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['manager_resident_id'] ?? null" option-icon="user" /></div><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Catatan</span><x-textarea wire:model="form.notes" /></label>
            @elseif($formType === 'party')
                <label><span class="mb-2 block text-sm font-bold">Jenis Relasi</span><x-select wire:model.live="form.type"><option value="CUSTOMER">Pelanggan</option><option value="SUPPLIER">Supplier</option><option value="PARTNER">Mitra</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Sumber Data</span><x-select wire:model.live="form.reference_type"><option value="MANUAL">Manual</option><option value="RESIDENT">Data Penduduk</option><option value="INSTITUTION">Data Instansi</option></x-select></label>@if(($form['reference_type'] ?? '') === 'RESIDENT')<x-searchable-select label="Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['reference_id'] ?? null" option-icon="user" />@elseif(($form['reference_type'] ?? '') === 'INSTITUTION')<x-searchable-select label="Instansi" search-model="institutionSearch" select-action="selectInstitution" :options="$institutionOptions" :search-value="$institutionSearch" :selected-value="$form['reference_id'] ?? null" option-icon="building" />@else<label><span class="mb-2 block text-sm font-bold">Nama</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Alasan Data Manual</span><x-input wire:model="form.manual_reason" /></label>@endif<label><span class="mb-2 block text-sm font-bold">Telepon</span><x-input wire:model="form.phone" /></label><label><span class="mb-2 block text-sm font-bold">Email</span><x-input wire:model="form.email" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Alamat</span><x-textarea wire:model="form.address" /></label>
            @elseif($formType === 'product')
                <label><span class="mb-2 block text-sm font-bold">Unit Usaha</span><x-select wire:model="form.bumdes_unit_id"><option value="">Pilih unit</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Kode Produk</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold">Nama</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Jenis</span><x-select wire:model.live="form.type"><option value="GOODS">Barang</option><option value="SERVICE">Jasa</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Kategori</span><x-input wire:model="form.category" /></label><label><span class="mb-2 block text-sm font-bold">Satuan</span><x-input wire:model="form.unit" /></label><label><span class="mb-2 block text-sm font-bold">Harga Beli</span><x-input type="number" min="0" wire:model="form.purchase_price" /></label><label><span class="mb-2 block text-sm font-bold">Harga Jual</span><x-input type="number" min="0" wire:model="form.selling_price" /></label>@if(($form['type'] ?? '') === 'GOODS')<label><span class="mb-2 block text-sm font-bold">Stok Minimum</span><x-input type="number" min="0" step="0.001" wire:model="form.minimum_stock" /></label>@endif
            @elseif($formType === 'cash')
                <label><span class="mb-2 block text-sm font-bold">Nama Kas/Rekening</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Jenis</span><x-select wire:model.live="form.type"><option value="CASH">Kas Tunai</option><option value="BANK">Bank</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Unit Usaha (opsional)</span><x-select wire:model="form.bumdes_unit_id"><option value="">Kas pusat</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</x-select></label>@if(($form['type'] ?? '') === 'BANK')<label><span class="mb-2 block text-sm font-bold">Nama Bank</span><x-input wire:model="form.bank_name" /></label><label><span class="mb-2 block text-sm font-bold">Nomor Rekening</span><x-input wire:model="form.account_number" /></label>@endif
            @elseif($formType === 'stock')
                <label><span class="mb-2 block text-sm font-bold">Produk</span><x-select wire:model="form.bumdes_product_id"><option value="">Pilih produk</option>@foreach($products->where('type','GOODS') as $product)<option value="{{ $product->id }}">{{ $product->name }} · stok {{ $product->current_stock }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Arah Penyesuaian</span><x-select wire:model="form.direction"><option value="IN">Tambah stok</option><option value="OUT">Kurangi stok</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Jumlah</span><x-input type="number" min="0.001" step="0.001" wire:model="form.quantity" /></label><label><span class="mb-2 block text-sm font-bold">Tanggal</span><x-input type="date" wire:model="form.movement_date" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Alasan Penyesuaian</span><x-textarea wire:model="form.notes" /></label>
            @elseif($formType === 'asset')
                <label><span class="mb-2 block text-sm font-bold">Kode Aset</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold">Nama Aset</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Unit Pengguna</span><x-select wire:model="form.bumdes_unit_id"><option value="">Pusat</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Kepemilikan</span><x-select wire:model.live="form.ownership"><option value="BUMDES">Milik BUM Desa</option><option value="VILLAGE_USE">Aset Desa yang Digunakan</option></x-select></label>@if(($form['ownership'] ?? '') === 'VILLAGE_USE')<div><x-searchable-select label="Register Aset Desa" search-model="assetSearch" select-action="selectVillageAsset" :options="$villageAssetOptions" :search-value="$assetSearch" :selected-value="$form['village_asset_id'] ?? null" option-icon="folder" /></div>@endif<label><span class="mb-2 block text-sm font-bold">Tanggal Perolehan</span><x-input type="date" wire:model="form.acquired_at" /></label><label><span class="mb-2 block text-sm font-bold">Nilai Perolehan</span><x-input type="number" min="0" wire:model="form.acquisition_value" /></label><label><span class="mb-2 block text-sm font-bold">Lokasi</span><x-input wire:model="form.location" /></label><label><span class="mb-2 block text-sm font-bold">Kondisi</span><x-select wire:model="form.condition"><option value="GOOD">Baik</option><option value="MINOR_DAMAGE">Rusak Ringan</option><option value="MAJOR_DAMAGE">Rusak Berat</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Penanggung Jawab</span><x-input wire:model="form.person_in_charge" /></label>
            @elseif($formType === 'transaction')
                @if($section === 'bumdes_cash')<label><span class="mb-2 block text-sm font-bold">Jenis Transaksi</span><x-select wire:model.live="form.type"><option value="RECEIPT">Penerimaan Lain</option><option value="EXPENSE">Pengeluaran Operasional</option><option value="CAPITAL">Penyertaan Modal Desa</option><option value="PADES">Kontribusi PADes</option></x-select></label>@endif<label><span class="mb-2 block text-sm font-bold">Tanggal</span><x-input type="date" wire:model="form.transaction_date" /></label><label><span class="mb-2 block text-sm font-bold">Unit Usaha</span><x-select wire:model="form.bumdes_unit_id"><option value="">Pilih unit</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</x-select></label>@if(in_array(($form['type'] ?? ''),['SALE','PURCHASE']))<label><span class="mb-2 block text-sm font-bold">{{ $form['type'] === 'SALE' ? 'Pelanggan' : 'Supplier' }}</span><x-select wire:model="form.bumdes_party_id"><option value="">Pilih relasi</option>@foreach($parties->where('type',$form['type'] === 'SALE' ? 'CUSTOMER' : 'SUPPLIER') as $party)<option value="{{ $party->id }}">{{ $party->name }}</option>@endforeach</x-select></label>@endif<label><span class="mb-2 block text-sm font-bold">Kas/Bank</span><x-select wire:model="form.bumdes_cash_account_id"><option value="">Belum dibayar</option>@foreach($cashAccounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Dibayar Sekarang</span><x-input type="number" min="0" wire:model="form.paid_amount" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Uraian</span><x-textarea wire:model="form.description" /></label>@if(in_array(($form['type'] ?? ''),['CAPITAL','PADES']))<label><span class="mb-2 block text-sm font-bold">Referensi Keuangan Desa</span><x-input wire:model="form.village_reference_number" /></label>@endif@if(in_array(($form['type'] ?? ''),['SALE','PURCHASE']))<div class="sm:col-span-2 space-y-3 rounded-2xl border border-stone-100 bg-stone-50/60 p-4" x-data="{
                    subtotal(index) {
                        const line = $wire.transactionLines[index] || {};
                        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 }).format((Number(line.quantity) || 0) * (Number(line.unit_price) || 0));
                    }
                }">
                    <div class="flex items-center justify-between gap-3"><h4 class="font-bold">Rincian Produk/Jasa</h4><x-button size="sm" variant="secondary" wire:click="addTransactionLine">Tambah Baris</x-button></div>
                    <p class="text-xs text-stone-500">Pilih produk atau jasa, lalu isi jumlah dan harga per satuan. Subtotal adalah jumlah dikalikan harga satuan.</p>
                    @foreach($transactionLines as $index=>$line)
                        <div wire:key="bumdes-transaction-line-{{ $index }}" class="grid items-end gap-3 rounded-2xl border border-stone-100 bg-white p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_7rem_9rem_9rem_auto]">
                            <label><span class="mb-2 block text-xs font-bold text-stone-700">Produk/Jasa</span><x-select wire:model.live="transactionLines.{{ $index }}.bumdes_product_id"><option value="">Pilih produk/jasa</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} · {{ $product->unit }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-xs font-bold text-stone-700">Jumlah</span><x-input type="number" min="0.001" step="0.001" wire:model="transactionLines.{{ $index }}.quantity" /></label>
                            <label><span class="mb-2 block text-xs font-bold text-stone-700">Harga Satuan (Rp)</span><x-input type="number" min="0" step="0.01" wire:model="transactionLines.{{ $index }}.unit_price" /></label>
                            <div><span class="mb-2 block text-xs font-bold text-stone-700">Subtotal</span><p role="status" class="flex min-h-12 items-center rounded-2xl bg-stone-50 px-3 text-sm font-bold text-stone-800" x-text="subtotal({{ $index }})"></p></div>
                            <x-button size="sm" variant="danger" wire:click="removeTransactionLine({{ $index }})" aria-label="Hapus rincian {{ $index + 1 }}">Hapus</x-button>
                        </div>
                    @endforeach
                </div>@else<label><span class="mb-2 block text-sm font-bold">Nilai Transaksi</span><x-input type="number" min="0" wire:model="form.amount" /></label>@endif
            @elseif($formType === 'payment')
                <label><span class="mb-2 block text-sm font-bold">Kas/Bank</span><x-select wire:model="form.bumdes_cash_account_id"><option value="">Pilih kas/bank</option>@foreach($cashAccounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Tanggal Pembayaran</span><x-input type="date" wire:model="form.transaction_date" /></label><label><span class="mb-2 block text-sm font-bold">Nilai Pembayaran</span><x-input type="number" min="0" wire:model="form.amount" /></label>
            @elseif($formType === 'reversal')
                <div class="sm:col-span-2 rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-800">Koreksi tidak menghapus transaksi. Sistem membuat jurnal lawan dan mengembalikan perubahan stok.</div><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Alasan Koreksi</span><x-textarea wire:model="form.reason" /></label>
            @endif
            </div>@if($errors->any())<div class="mt-5 rounded-2xl bg-rose-50 p-4 text-sm font-semibold text-rose-700"><ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif</div><div class="flex justify-end gap-2 border-t border-stone-100 px-5 py-4"><x-button type="button" variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit">Simpan</x-button></div></form></x-modal>
    @endif

    @if($detail)
        <x-modal><div class="p-5"><div class="flex justify-between"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Detail Transaksi</p><h3 class="mt-1 text-xl font-bold">{{ $detail->number }}</h3></div><button wire:click="$set('detailUid',null)" aria-label="Tutup detail transaksi" class="p-2"><x-icon name="close" /></button></div><dl class="mt-5 grid gap-3 sm:grid-cols-2"><div><dt class="text-xs font-bold text-stone-400">Tanggal</dt><dd class="font-semibold">{{ $detail->transaction_date?->format('d/m/Y') }}</dd></div><div><dt class="text-xs font-bold text-stone-400">Status</dt><dd class="font-semibold">{{ $detail->status }}</dd></div><div class="sm:col-span-2"><dt class="text-xs font-bold text-stone-400">Uraian</dt><dd class="font-semibold">{{ $detail->description }}</dd></div></dl><div class="mt-5 overflow-hidden rounded-2xl border border-stone-100"><table class="min-w-full text-sm"><thead class="bg-stone-50"><tr><th class="p-3 text-left">Akun</th><th class="p-3 text-right">Debit</th><th class="p-3 text-right">Kredit</th></tr></thead><tbody>@forelse($detail->journalLines as $line)<tr class="border-t"><td class="p-3">{{ $line->account_code }} · {{ $line->account_name }}</td><td class="p-3 text-right">{{ number_format($line->debit,2,',','.') }}</td><td class="p-3 text-right">{{ number_format($line->credit,2,',','.') }}</td></tr>@empty<tr><td colspan="3" class="p-4 text-center text-stone-400">Jurnal terbentuk setelah transaksi diposting.</td></tr>@endforelse</tbody></table></div></div></x-modal>
    @endif

    @if($stockCardProduct)
        <x-modal maxWidth="max-w-3xl">
            <div class="p-5">
                <div class="flex items-start justify-between gap-4 border-b border-stone-100 pb-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Kartu Stok Produk</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $stockCardProduct->name }}</h3>
                        <p class="text-xs text-stone-500">{{ $stockCardProduct->code }} · {{ $stockCardProduct->businessUnit?->name ?? 'Unit Usaha' }} · Stok saat ini: <strong class="text-emerald-700">{{ number_format($stockCardProduct->current_stock, 3, ',', '.') }} {{ $stockCardProduct->unit }}</strong></p>
                    </div>
                    <button type="button" wire:click="closeStockCard" class="rounded-xl p-2 text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button>
                </div>
                <div class="mt-4 max-h-[55vh] overflow-y-auto rounded-2xl border border-stone-100">
                    <table class="min-w-full text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="p-3">Tanggal</th>
                                <th class="p-3">Jenis Mutasi</th>
                                <th class="p-3 text-right">Jumlah</th>
                                <th class="p-3 text-right">Saldo Akhir</th>
                                <th class="p-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stockCardProduct->stockMovements as $mv)
                                <tr class="border-t border-stone-100">
                                    <td class="p-3 whitespace-nowrap">{{ $mv->movement_date?->format('d/m/Y') ?? $mv->created_at?->format('d/m/Y') }}</td>
                                    <td class="p-3 font-semibold">{{ $mv->type }}</td>
                                    <td class="p-3 text-right tabular-nums">{{ number_format($mv->quantity, 3, ',', '.') }}</td>
                                    <td class="p-3 text-right font-bold tabular-nums text-emerald-700">{{ number_format($mv->balance_after, 3, ',', '.') }}</td>
                                    <td class="p-3 text-stone-500">{{ $mv->notes ?: ($mv->transaction?->number ?? '—') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="p-6 text-center text-stone-400">Belum ada riwayat mutasi stok.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </x-modal>
    @endif
</div>
