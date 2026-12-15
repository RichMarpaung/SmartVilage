<div class="mt-5 grid gap-3 sm:grid-cols-2">
    @forelse($familyMembers as $member)
        <article class="flex items-center gap-3 rounded-2xl border {{ $member->id === $resident->id ? 'border-emerald-200 bg-emerald-50/60' : 'border-stone-100 bg-white' }} p-4">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $member->gender === 'MALE' ? 'bg-sky-50 text-sky-600' : 'bg-violet-50 text-violet-600' }} font-bold">
                {{ str($member->full_name)->substr(0,1) }}
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <p class="truncate font-bold text-stone-800">{{ $member->full_name }}</p>
                    @if($member->id === $resident->id)
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[0.6rem] font-bold text-emerald-700">Profil Ini</span>
                    @endif
                </div>
                <p class="mt-0.5 text-xs text-stone-400">
                    {{ $relationshipLabels[$member->family_relationship] ?? str($member->family_relationship)->headline() }} · {{ $genderLabels[$member->gender] ?? '-' }} · {{ $member->birth_date ? $member->birth_date->age.' thn' : 'usia belum diisi' }}
                    @if($member->monthly_income)
                        <span class="font-semibold text-emerald-700"> · Rp {{ number_format($member->monthly_income, 0, ',', '.') }}</span>
                    @endif
                </p>
                <p class="mt-0.5 truncate font-mono text-[0.68rem] text-stone-400">{{ $member->nik }}</p>
            </div>
            @if(($mode ?? 'citizen') === 'operator' && $member->id !== $resident->id)
                <button type="button" wire:click="openDetail('{{ $member->uid }}')" class="shrink-0 cursor-pointer rounded-xl bg-stone-50 px-2.5 py-1.5 text-xs font-bold text-stone-600 ring-1 ring-stone-200 transition hover:bg-emerald-50 hover:text-emerald-700 hover:ring-emerald-200">
                    Lihat
                </button>
            @endif
        </article>
    @empty
        <p class="col-span-2 py-4 text-center text-sm text-stone-400">Data anggota keluarga tidak ditemukan.</p>
    @endforelse
</div>
