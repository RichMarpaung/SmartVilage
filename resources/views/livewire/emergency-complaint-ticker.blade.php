<div wire:poll.15s>
    @if($alerts->isNotEmpty())
        <section x-data="{ paused: false }" class="mb-5 flex items-center gap-3 overflow-hidden rounded-2xl border border-rose-200 bg-rose-50 p-3 text-rose-900" aria-label="Pengaduan darurat aktif">
            <span class="shrink-0 rounded-xl bg-rose-600 px-3 py-2 text-xs font-bold uppercase text-white">Darurat</span>
            <div class="min-w-0 flex-1 overflow-hidden">
                <div class="complaint-ticker-track flex w-max" :style="{ animationPlayState: paused ? 'paused' : 'running' }">
                    @foreach([false, true] as $duplicate)
                        <div class="flex shrink-0 items-center gap-8 pr-8" @if($duplicate) aria-hidden="true" inert @endif>
                            @foreach($alerts as $alert)
                                <a href="{{ route('dashboard', ['page' => auth()->user()->isCitizen() ? 'citizen_complaints_mine' : 'complaint_list']) }}" class="whitespace-nowrap text-sm font-semibold underline decoration-rose-300 underline-offset-4">{{ $alert->ticket_number }} · {{ $alert->category?->name }} · {{ $alert->village?->name }} · {{ $alert->first_response_at ? 'Sedang ditindaklanjuti' : 'Menunggu respons' }}@if($alert->response_due_at && !$alert->first_response_at) · Respons sebelum {{ $alert->response_due_at->format('d/m H:i') }}@endif @if($alert->responseIsOverdue()) · SLA respons terlewati @elseif($alert->resolutionIsOverdue()) · SLA penyelesaian terlewati @endif</a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
            <button type="button" @click="paused = !paused" :aria-pressed="paused" class="shrink-0 rounded-xl px-3 py-2 text-xs font-bold hover:bg-rose-100" x-text="paused ? 'Lanjutkan' : 'Jeda'">Jeda</button>
        </section>
    @endif
</div>
