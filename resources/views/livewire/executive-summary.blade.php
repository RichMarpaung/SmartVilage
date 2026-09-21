<section class="mb-6 rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-stone-900">Ringkasan Eksekutif</h2>
            <p class="mt-1 text-sm text-stone-500">{{ $selectionLabel }} · Statistik sesuai hak akses Anda.</p>
            <p class="mt-1 text-xs text-stone-400">Dihitung pada {{ $updatedAt }}</p>
        </div>
        @if($canSelectVillage)
            <div class="w-full space-y-2 sm:w-80">
                <x-searchable-select label="Desa untuk ringkasan" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari nama desa..." />
                @if($villageId)<x-button variant="secondary" wire:click="clearVillage">Seluruh cakupan akun</x-button>@endif
            </div>
        @endif
    </div>
    <div wire:loading.delay class="mt-3 text-sm text-emerald-700">Memperbarui ringkasan...</div>
    <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4" wire:loading.class="opacity-50">
        @forelse($sections as $key => $section)
            <article wire:key="executive-{{ $key }}" class="flex flex-col rounded-2xl border border-stone-100 bg-stone-50/60 p-4">
                <h3 class="font-bold text-stone-900">{{ $section['title'] }}</h3>
                <p class="mt-1 text-xs text-stone-500">{{ $section['period'] }}</p>
                <dl class="my-4 space-y-3">
                    @foreach($section['metrics'] as $label => $value)
                        <div><dt class="text-xs font-semibold text-stone-500">{{ $label }}</dt><dd class="mt-1 break-words text-xl font-bold tabular-nums text-stone-900">{{ is_int($value) ? number_format($value, 0, ',', '.') : $value }}</dd></div>
                    @endforeach
                </dl>
                @isset($section['note'])<p class="mb-4 text-xs text-stone-500">{{ $section['note'] }}</p>@endisset
                <a href="{{ route('dashboard', ['page' => $section['page']]) }}" class="mt-auto text-sm font-bold text-emerald-700 hover:underline">Lihat detail <span class="sr-only">{{ $section['title'] }}</span> →</a>
            </article>
        @empty
            <p class="text-sm text-stone-500 md:col-span-2 xl:col-span-4">Belum ada ringkasan yang tersedia untuk hak akses akun Anda.</p>
        @endforelse
    </div>
    <p class="mt-4 text-xs text-stone-500">Lihat detail membuka modul sumber dengan cakupan dan filter modul tersebut.</p>
</section>
