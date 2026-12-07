<div class="animate-pulse space-y-6">
    <div class="rounded-[1.7rem] border border-white/80 bg-white/80 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="h-4 w-32 rounded-full bg-emerald-100"></div>
        <div class="mt-3 h-8 w-64 rounded-xl bg-stone-200"></div>
        <div class="mt-2 h-4 w-96 max-w-full rounded bg-stone-200"></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @for ($i = 0; $i < 4; $i++)
            <div class="rounded-3xl border border-white/80 bg-white/80 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between">
                    <div class="h-4 w-24 rounded bg-stone-200"></div>
                    <div class="h-10 w-10 rounded-2xl bg-stone-100"></div>
                </div>
                <div class="mt-4 h-8 w-16 rounded-xl bg-stone-200"></div>
            </div>
        @endfor
    </div>
    <div class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/80 p-5 shadow-lg shadow-emerald-950/5">
        <div class="h-6 w-48 rounded bg-stone-200"></div>
        <div class="mt-6 space-y-3">
            <div class="h-12 w-full rounded-2xl bg-stone-100"></div>
            <div class="h-12 w-full rounded-2xl bg-stone-100"></div>
            <div class="h-12 w-full rounded-2xl bg-stone-100"></div>
            <div class="h-12 w-full rounded-2xl bg-stone-100"></div>
        </div>
    </div>
</div>
