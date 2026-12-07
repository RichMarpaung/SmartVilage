<div wire:poll.180s.visible>
    @if($alerts->isNotEmpty())
        <aside x-data="{ paused: false, minimized: false }"
               class="fixed bottom-3.5 left-4 right-4 z-40 transition-all duration-300 lg:left-80 lg:right-8"
               aria-label="Pengaduan darurat aktif">
            {{-- Floating Ticker Bar --}}
            <div x-show="!minimized"
                 x-transition:enter="transition duration-200 ease-out"
                 x-transition:enter-start="opacity-0 translate-y-3"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition duration-150 ease-in"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-3"
                 class="flex items-center gap-3 overflow-hidden rounded-2xl border border-rose-300/80 bg-rose-50/95 p-3 text-rose-900 shadow-2xl shadow-rose-950/25 ring-1 ring-rose-400/30 backdrop-blur-md">
                <span class="flex shrink-0 items-center gap-1.5 rounded-xl bg-rose-600 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm shadow-rose-600/30">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-200 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-white"></span>
                    </span>
                    <span>Darurat</span>
                </span>
                <div class="min-w-0 flex-1 overflow-hidden">
                    <div class="complaint-ticker-track flex w-max" :style="{ animationPlayState: paused ? 'paused' : 'running' }">
                        @foreach([false, true] as $duplicate)
                            <div class="flex shrink-0 items-center gap-8 pr-8" @if($duplicate) aria-hidden="true" inert @endif>
                                @foreach($alerts as $alert)
                                    <a href="{{ route('dashboard', ['page' => 'complaint_list']) }}" class="whitespace-nowrap text-sm font-semibold underline decoration-rose-300 underline-offset-4 transition hover:text-rose-950">{{ $alert->ticket_number }} · {{ $alert->category?->name }} · {{ $alert->village?->name }} · {{ $alert->first_response_at ? 'Sedang ditindaklanjuti' : 'Menunggu respons' }}@if($alert->response_due_at && !$alert->first_response_at) · Respons sebelum {{ $alert->response_due_at->format('d/m H:i') }}@endif @if($alert->responseIsOverdue()) · SLA respons terlewati @elseif($alert->resolutionIsOverdue()) · SLA penyelesaian terlewati @endif</a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    <button type="button" @click="paused = !paused" :aria-pressed="paused" class="rounded-xl px-2.5 py-1.5 text-xs font-bold text-rose-800 transition hover:bg-rose-100 cursor-pointer" x-text="paused ? 'Lanjutkan' : 'Jeda'">Jeda</button>
                    <button type="button" @click="minimized = true" title="Kecilkan running text" class="grid h-7 w-7 place-items-center rounded-xl text-rose-600 transition hover:bg-rose-100 cursor-pointer" aria-label="Kecilkan running text">
                        <x-icon name="close" class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>

            {{-- Minimized Floating Pill --}}
            <div x-cloak x-show="minimized"
                 x-transition:enter="transition duration-200 ease-out"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 class="flex justify-end">
                <button type="button" @click="minimized = false" class="group flex items-center gap-2 rounded-full border border-rose-300 bg-rose-600 px-3.5 py-2 text-xs font-bold text-white shadow-xl shadow-rose-950/25 transition hover:bg-rose-700 cursor-pointer">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-200 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-white"></span>
                    </span>
                    <span>{{ $alerts->count() }} Pengaduan Darurat</span>
                    <x-icon name="chevron-right" class="h-3 w-3 -rotate-90 transition group-hover:-translate-y-0.5" />
                </button>
            </div>
        </aside>
    @endif
</div>