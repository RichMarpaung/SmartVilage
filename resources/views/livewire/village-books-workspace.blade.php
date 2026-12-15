<div class="space-y-6" x-data="{ categoryFilter: 'all', searchBook: '' }">
    @if($activeBook && $activeMeta)
        {{-- BAR NAVIGASI SAAT MEMBUKA SALAH SATU BUKU --}}
        <section class="overflow-hidden rounded-[1.7rem] border border-emerald-100 bg-white/95 p-4 sm:px-6 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        wire:click="closeBook"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-xs font-bold text-stone-700 transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-800"
                    >
                        <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                        <span>Semua Buku Desa</span>
                    </button>
                    <span class="hidden text-stone-300 sm:inline">|</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $activeMeta['tone'] }}">
                            {{ $activeMeta['category'] }}
                        </span>
                        <h2 class="text-base font-bold text-stone-900">{{ $activeMeta['name'] }}</h2>
                    </div>
                </div>

                {{-- Pindah Cepat ke Buku Lain --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($books as $book)
                        <button
                            type="button"
                            wire:click="openBook('{{ $book['key'] }}')"
                            class="cursor-pointer rounded-xl px-2.5 py-1.5 text-xs font-semibold transition {{ $book['key'] === $activeBook ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'bg-stone-100 text-stone-600 hover:bg-emerald-50 hover:text-emerald-800' }}"
                        >
                            {{ str_replace('Buku ', '', $book['name']) }}
                        </button>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- KONTEN MODUL BUKU ASLI --}}
        <div wire:key="village-book-content-{{ $activeBook }}">
            @if($activeBook === 'administration_regulations')
                <livewire:village-regulations :key="'book-regulations'" />
            @elseif($activeBook === 'administration_head_decisions')
                <livewire:village-head-decisions :key="'book-head-decisions'" />
            @elseif($activeBook === 'administration_general_books')
                <livewire:general-administration-books :key="'book-general-admin'" />
            @elseif($activeBook === 'population_administration_books')
                <livewire:population-administration-books :key="'book-population-admin'" />
            @elseif($activeBook === 'administration_village_lands')
                <livewire:village-lands :key="'book-village-lands'" />
            @elseif($activeBook === 'finance_village_land')
                <livewire:village-cash-lands :key="'book-village-cash-lands'" />
            @elseif($activeBook === 'finance_cash_book')
                <livewire:village-finance section="finance_cash_book" :key="'book-finance-cash'" />
            @elseif($activeBook === 'finance_inventory')
                <livewire:village-inventories :key="'book-village-inventories'" />
            @elseif(\App\Support\VillageRegisterCatalog::findGroup($activeBook) !== null)
                <livewire:village-register-books :group-key="$activeBook" :key="'book-register-'.$activeBook" />
            @endif
        </div>
    @else
        {{-- KATALOG TERPADU SEMUA BUKU DESA --}}
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                        Buku Administrasi Desa
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-stone-900">Buku Desa</h2>
                    <p class="mt-1 max-w-2xl text-sm text-stone-500">
                        Pusat seluruh buku administrasi pemerintahan desa dalam satu menu terpadu: hukum &amp; umum, kependudukan, pertanahan, serta keuangan &amp; kekayaan desa.
                    </p>
                </div>
                <div class="flex items-center gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-2.5 text-right">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Tersedia</p>
                        <p class="text-lg font-bold text-emerald-950 tabular-nums">{{ count($books) }} Modul · {{ $totalSubBooks }} Buku</p>
                    </div>
                </div>
            </div>

            {{-- Filter Kategori & Pencarian Cepat (Client-Side Alpine.js) --}}
            <div class="border-t border-stone-100 bg-stone-50/50 p-4 sm:px-6 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach([
                        'all' => 'Semua Buku',
                        'umum_hukum' => 'Hukum & Umum',
                        'kependudukan' => 'Kependudukan',
                        'pertanahan' => 'Pertanahan',
                        'keuangan_aset' => 'Keuangan & Aset',
                    ] as $catKey => $catLabel)
                        <button
                            type="button"
                            @click="categoryFilter = '{{ $catKey }}'"
                            class="cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition"
                            :class="categoryFilter === '{{ $catKey }}' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white border border-stone-200 text-stone-600 hover:bg-stone-100'"
                        >
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="relative w-full sm:w-72">
                    <input
                        type="text"
                        x-model="searchBook"
                        placeholder="Cari nama buku... (cth: agenda, kas, tanah)"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-1.5 pl-8 text-xs text-stone-800 placeholder-stone-400 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                    >
                    <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-stone-400">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                    </span>
                </div>
            </div>

            {{-- Tabel Daftar Buku Desa --}}
            <div class="overflow-x-auto border-t border-stone-100">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="w-12 px-5 py-3.5 text-center">No</th>
                            <th class="w-40 px-5 py-3.5">Kategori</th>
                            <th class="w-72 px-5 py-3.5">Nama Buku &amp; Cakupan</th>
                            <th class="px-5 py-3.5">Keterangan &amp; Peruntukan</th>
                            <th class="w-36 px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-stone-700">
                        @foreach($books as $book)
                            <tr
                                class="odd:bg-white even:bg-stone-50/35 hover:bg-emerald-50/40 transition"
                                x-show="(categoryFilter === 'all' || categoryFilter === '{{ $book['category_key'] }}') && ('{{ strtolower($book['name'].' '.$book['subtitle'].' '.$book['description'].' '.$book['category']) }}'.includes(searchBook.toLowerCase()))"
                            >
                                <td class="px-5 py-4 text-center font-bold text-stone-400 tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset {{ $book['tone'] }}">
                                        {{ $book['category'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-start gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                                            <x-icon :name="$book['icon']" class="h-4 w-4" />
                                        </span>
                                        <div>
                                            <p class="font-bold text-stone-900">{{ $book['name'] }}</p>
                                            <p class="mt-0.5 text-xs text-stone-500">{{ $book['subtitle'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-xs leading-relaxed text-stone-600">
                                    {{ $book['description'] }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <x-button size="sm" variant="primary" wire:click="openBook('{{ $book['key'] }}')">
                                        Buka Buku →
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 bg-stone-50/50 px-5 py-3.5 sm:px-6 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                <p>Menampilkan <strong>{{ count($books) }} modul buku</strong> ({{ $totalSubBooks }} buku register desa) sesuai hak akses akun Anda.</p>
                <p>Setiap buku mendukung filter, detail, dan ekspor / cetak format resmi desa.</p>
            </div>
        </section>
    @endif
</div>
