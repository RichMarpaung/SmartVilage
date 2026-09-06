@php
    $money = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $statusLabels = ['UNPAID'=>'Belum dibayar','PARTIAL'=>'Dibayar sebagian','PAID'=>'Lunas','CANCELLED'=>'Dibatalkan'];
    $statusStyles = ['UNPAID'=>'bg-amber-50 text-amber-700 ring-amber-200','PARTIAL'=>'bg-sky-50 text-sky-700 ring-sky-200','PAID'=>'bg-emerald-50 text-emerald-700 ring-emerald-200','CANCELLED'=>'bg-stone-100 text-stone-500 ring-stone-200'];
@endphp
<div class="space-y-5">
    @if($notice)<div class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800"><span>{{ $notice }}</span><button wire:click="$set('notice', null)" class="text-xl">×</button></div>@endif

    <section class="overflow-hidden rounded-[2rem] border border-white bg-white/95 shadow-xl shadow-emerald-950/5">
        <div class="bg-gradient-to-r from-emerald-700 to-teal-600 p-6 text-white sm:p-8">
            <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-100">Pendapatan Desa</p><h2 class="mt-1 text-3xl font-bold">Pajak & Retribusi</h2><p class="mt-2 max-w-2xl text-sm text-emerald-50">Pantau tagihan, pembayaran, dan tunggakan warga dalam satu alur yang mudah ditelusuri.</p></div><div class="flex flex-wrap gap-2">@if($canExport)<button wire:click="export" class="rounded-xl bg-white/15 px-4 py-2.5 text-sm font-bold ring-1 ring-white/30 hover:bg-white/25">Unduh CSV</button>@endif @if($canManage)<button wire:click="openBillForm" class="rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-700 shadow-lg">+ Buat Tagihan</button>@endif</div></div>
        </div>
        <div class="grid gap-px bg-stone-100 sm:grid-cols-2 xl:grid-cols-5">
            @foreach([['Tagihan',$summary['count'],'dokumen'],['Nilai tagihan',$money($summary['billed']),'total'],['Sudah diterima',$money($summary['paid']),'terbayar'],['Sisa tagihan',$money($summary['outstanding']),'belum diterima'],['Lewat jatuh tempo',$summary['overdue'],'tagihan']] as $card)
                <div class="bg-white p-5"><p class="text-xs font-bold uppercase tracking-wide text-stone-400">{{ $card[0] }}</p><p class="mt-1 text-xl font-bold text-stone-800">{{ $card[1] }}</p><p class="text-xs text-stone-400">{{ $card[2] }}</p></div>
            @endforeach
        </div>
    </section>

    <section class="rounded-[1.7rem] border border-white bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4"><x-input wire:model.live.debounce.300ms="search" placeholder="Cari nomor, nama, NIK/KK, NOP..." /><x-select wire:model.live="status"><option value="">Semua status</option>@foreach($statusLabels as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select><x-select wire:model.live="category"><option value="">Pajak & retribusi</option><option value="TAX">Pajak</option><option value="LEVY">Retribusi</option></x-select><x-input type="number" min="2000" max="2100" wire:model.live.debounce.300ms="year" placeholder="Tahun" /></div>
            <div class="mt-5 overflow-x-auto rounded-2xl ring-1 ring-stone-100"><table class="min-w-full text-left text-sm"><thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-400"><tr><th class="px-4 py-3">Tagihan</th><th class="px-4 py-3">Wajib bayar</th><th class="px-4 py-3">Jatuh tempo</th><th class="px-4 py-3 text-right">Tagihan / sisa</th><th class="px-4 py-3">Status</th></tr></thead><tbody class="divide-y divide-stone-100">@forelse($bills as $item)<tr wire:click="showBill('{{ $item->uid }}')" class="cursor-pointer hover:bg-emerald-50/50"><td class="px-4 py-4"><p class="font-bold text-emerald-700">{{ $item->bill_number }}</p><p class="mt-1 text-xs text-stone-500">{{ $item->revenueType->name }}{{ $item->period ? ' · '.$item->period : '' }}</p></td><td class="px-4 py-4"><p class="font-semibold text-stone-700">{{ $item->subject_name }}</p><p class="text-xs text-stone-400">{{ $item->subject_identifier ?: 'Tanpa NIK/KK' }}{{ $item->object_number ? ' · '.$item->object_number : '' }}</p></td><td class="px-4 py-4"><p class="text-stone-700">{{ $item->due_date->translatedFormat('d M Y') }}</p>@if($item->due_date->isPast() && !in_array($item->status,['PAID','CANCELLED']))<p class="text-xs font-bold text-rose-600">Terlambat {{ $item->due_date->diffInDays(now()) }} hari</p>@endif</td><td class="px-4 py-4 text-right"><p class="font-semibold">{{ $money($item->amount_due) }}</p><p class="text-xs text-stone-400">Sisa {{ $money($item->outstandingAmount()) }}</p></td><td class="px-4 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $statusStyles[$item->status] ?? $statusStyles['UNPAID'] }}">{{ $statusLabels[$item->status] ?? $item->status }}</span></td></tr>@empty<tr><td colspan="5" class="px-6 py-14 text-center"><p class="font-bold text-stone-600">Belum ada tagihan pada filter ini</p><p class="mt-1 text-sm text-stone-400">Ubah filter atau buat tagihan baru.</p></td></tr>@endforelse</tbody></table></div>
            <div class="mt-4">{{ $bills->links() }}</div>
    </section>

    @if($detail)
        <x-modal maxWidth="max-w-4xl">
            <div class="max-h-[90vh] overflow-y-auto">
                <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-stone-100 bg-white p-5 sm:px-6">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-emerald-600">{{ $detail->bill_number }}</p><h3 class="mt-1 text-xl font-bold">{{ $detail->subject_name }}</h3><p class="text-sm text-stone-500">{{ $detail->revenueType->name }} · {{ $detail->tax_year }}</p></div>
                    <x-button variant="ghost" size="sm" wire:click="closeDetail" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>
                <div class="space-y-5 p-5 sm:p-6">
                    <div class="grid gap-3 sm:grid-cols-3"><div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold text-stone-400">TOTAL TAGIHAN</p><p class="mt-1 text-lg font-bold">{{ $money($detail->amount_due) }}</p></div><div class="rounded-2xl bg-emerald-50 p-4"><p class="text-xs font-bold text-emerald-600">SUDAH DIBAYAR</p><p class="mt-1 text-lg font-bold text-emerald-800">{{ $money($detail->paidAmount()) }}</p></div><div class="rounded-2xl bg-amber-50 p-4"><p class="text-xs font-bold text-amber-600">SISA</p><p class="mt-1 text-lg font-bold text-amber-800">{{ $money($detail->outstandingAmount()) }}</p></div></div>
                    <dl class="grid gap-4 rounded-2xl border border-stone-100 p-4 sm:grid-cols-2"><div><dt class="text-xs font-bold text-stone-400">NIK / NOMOR KK</dt><dd class="mt-1 font-semibold">{{ $detail->subject_identifier ?: '—' }}</dd></div><div><dt class="text-xs font-bold text-stone-400">NOMOR OBJEK</dt><dd class="mt-1 font-semibold">{{ $detail->object_number ?: '—' }}</dd></div><div><dt class="text-xs font-bold text-stone-400">PERIODE</dt><dd class="mt-1 font-semibold">{{ $detail->period ?: $detail->tax_year }}</dd></div><div><dt class="text-xs font-bold text-stone-400">JATUH TEMPO</dt><dd class="mt-1 font-semibold">{{ $detail->due_date->translatedFormat('d F Y') }}</dd></div></dl>
                    <div>
                        <div class="flex items-center justify-between gap-3"><h4 class="font-bold">Riwayat Pembayaran</h4>@if($canPay && !in_array($detail->status,['PAID','CANCELLED']))<x-button size="sm" wire:click="openPaymentForm">Catat Pembayaran</x-button>@endif</div>
                        <div class="mt-3 space-y-2">@forelse($detail->payments->sortByDesc('paid_at') as $item)<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-stone-50 p-3"><div><p class="font-bold text-stone-700">{{ $item->receipt_number }}</p><p class="text-xs text-stone-400">{{ $item->paid_at->translatedFormat('d M Y') }} · {{ ['CASH'=>'Tunai','TRANSFER'=>'Transfer','QRIS'=>'QRIS','OTHER'=>'Lainnya'][$item->payment_method] ?? $item->payment_method }} · {{ $item->receiver?->name }}</p></div><div class="text-right"><p class="font-bold text-emerald-700">{{ $money($item->amount) }}</p>@if($item->proof_path)<a href="{{ route('village-revenue-payment.proof',$item->uid) }}" target="_blank" class="text-xs font-bold text-sky-600">Lihat bukti</a>@endif</div></div>@empty<p class="rounded-xl bg-stone-50 p-5 text-center text-sm text-stone-400">Belum ada pembayaran.</p>@endforelse</div>
                    </div>
                </div>
            </div>
        </x-modal>
    @endif

    @if($billFormOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="saveBill" class="max-h-[90vh] overflow-y-auto">
                <header class="flex items-center justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div><h3 class="text-xl font-bold">Buat Tagihan</h3><p class="text-sm text-stone-500">Pilih wajib bayar, jenis pungutan, dan nominalnya.</p></div><x-button variant="ghost" size="sm" wire:click="$set('billFormOpen',false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6"><div class="sm:col-span-2"><x-searchable-select label="Wajib Bayar" search-model="subjectSearch" select-action="selectSubject" :options="$subjectOptions" :search-value="$subjectSearch" :selected-value="$selectedSubjectValue" placeholder="Ketik nama, NIK, atau nomor KK..." option-icon="users" empty-text="Penduduk atau kartu keluarga tidak ditemukan dalam cakupan Anda." />@error('bill.subject_id')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div><label class="sm:col-span-2 text-sm font-bold">Jenis Pajak / Retribusi<x-select wire:model="bill.revenue_type_id" class="mt-1"><option value="">Pilih jenis</option>@foreach($types as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</x-select></label><label class="text-sm font-bold">Nomor Objek / NOP<x-input wire:model="bill.object_number" class="mt-1" /></label><label class="text-sm font-bold">Periode<x-input wire:model="bill.period" class="mt-1" placeholder="Contoh: Agustus" /></label><label class="text-sm font-bold">Tahun<x-input type="number" wire:model="bill.tax_year" class="mt-1" /></label><label class="text-sm font-bold">Jatuh Tempo<x-input type="date" wire:model="bill.due_date" class="mt-1" /></label><label class="text-sm font-bold">Nominal Tagihan<x-input type="number" min="1" wire:model="bill.amount_due" class="mt-1" /></label><label class="text-sm font-bold">Catatan<x-input wire:model="bill.notes" class="mt-1" /></label></div>
                <footer class="flex justify-end gap-3 border-t border-stone-100 p-5 sm:px-6"><x-button variant="secondary" wire:click="$set('billFormOpen',false)">Batal</x-button><x-button type="submit">Simpan Tagihan</x-button></footer>
            </form>
        </x-modal>
    @endif

    @if($paymentFormOpen)
        <x-modal>
            <form wire:submit="savePayment">
                <header class="flex items-center justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div><h3 class="text-xl font-bold">Catat Pembayaran</h3><p class="text-sm text-stone-500">Nominal tidak boleh melebihi sisa tagihan.</p></div><x-button variant="ghost" size="sm" wire:click="$set('paymentFormOpen',false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6"><label class="text-sm font-bold">Tanggal Bayar<x-input type="date" wire:model="payment.paid_at" class="mt-1" /></label><label class="text-sm font-bold">Nominal<x-input type="number" min="1" wire:model="payment.amount" class="mt-1" /></label><label class="text-sm font-bold">Cara Bayar<x-select wire:model="payment.payment_method" class="mt-1"><option value="CASH">Tunai</option><option value="TRANSFER">Transfer</option><option value="QRIS">QRIS</option><option value="OTHER">Lainnya</option></x-select></label><label class="text-sm font-bold">Nomor Referensi<x-input wire:model="payment.reference_number" class="mt-1" /></label><label class="sm:col-span-2 text-sm font-bold">Bukti Bayar (opsional)<input type="file" wire:model="paymentProof" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full rounded-xl border border-stone-200 p-3 text-sm" /></label><label class="sm:col-span-2 text-sm font-bold">Catatan<x-input wire:model="payment.notes" class="mt-1" /></label>@error('payment.amount')<p class="sm:col-span-2 text-sm text-rose-600">{{ $message }}</p>@enderror</div>
                <footer class="flex justify-end gap-3 border-t border-stone-100 p-5 sm:px-6"><x-button variant="secondary" wire:click="$set('paymentFormOpen',false)">Batal</x-button><x-button type="submit">Simpan Pembayaran</x-button></footer>
            </form>
        </x-modal>
    @endif

</div>
