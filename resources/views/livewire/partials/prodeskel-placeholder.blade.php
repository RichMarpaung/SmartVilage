@php
    $section = \App\Support\ProdeskelSections::find($activePage);
@endphp

@if ($section)
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[0.65rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                    {{ $section['prodeskel_ref'] }}
                </span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">
                    {{ $section['label'] }}
                </h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">
                    {{ $section['description'] }}
                </p>
            </div>
            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-50 px-3.5 py-1.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200/80">
                <x-icon name="clock" class="h-4 w-4" />
                Menunggu Pengisian Modul
            </span>
        </div>

        <div class="p-6 sm:p-10">
            <div class="mx-auto max-w-2xl rounded-3xl border border-dashed border-emerald-200 bg-emerald-50/40 p-6 text-center sm:p-8">
                <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-white text-emerald-600 shadow-sm ring-1 ring-emerald-100">
                    <x-icon :name="$section['icon']" class="h-7 w-7" />
                </div>
                <h3 class="mt-4 text-lg font-bold text-stone-900">
                    Menu {{ $section['label'] }} Masih Kosong
                </h3>
                <p class="mt-2 text-sm leading-6 text-stone-600">
                    Bagian ini sudah diklasifikasikan di sidebar sesuai format <strong>Profil Desa dan Kelurahan (Prodeskel)</strong>. Formulir input data dan rekapitulasi akan ditambahkan pada tahap berikutnya.
                </p>

                @if (! empty($section['planned_items']))
                    <div class="mt-6 rounded-2xl border border-white bg-white/90 p-4 text-left shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-[0.12em] text-emerald-700">
                            Cakupan Data Prodeskel pada Bagian Ini
                        </p>
                        <ul class="mt-3 space-y-2 text-sm text-stone-700">
                            @foreach ($section['planned_items'] as $plannedItem)
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                                    <span>{{ $plannedItem }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
