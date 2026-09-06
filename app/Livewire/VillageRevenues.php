<?php

namespace App\Livewire;

use App\Actions\ManageVillageRevenue;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenueType;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class VillageRevenues extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $status = '';

    public string $category = '';

    public string $year = '';

    public string $subjectSearch = '';

    public string $selectedSubjectValue = '';

    public string $selectedSubjectLabel = '';

    public ?string $detailUid = null;

    public bool $billFormOpen = false;

    public bool $paymentFormOpen = false;

    public array $bill = [];

    public array $payment = [];

    public $paymentProof;

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.view'), 403);
        $this->year = (string) now()->year;
        $this->resetBillForm();
        $this->resetPaymentForm();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedYear(): void
    {
        $this->resetPage();
    }

    public function updatedSubjectSearch(): void
    {
        if ($this->subjectSearch === $this->selectedSubjectLabel) {
            return;
        }

        $this->bill['subject_id'] = '';
        $this->selectedSubjectValue = '';
        $this->selectedSubjectLabel = '';
    }

    public function showBill(string $uid): void
    {
        $this->findBill($uid);
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function openBillForm(): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.manage'), 403);
        $this->resetBillForm();
        $this->billFormOpen = true;
    }

    public function saveBill(ManageVillageRevenue $manager): void
    {
        $validated = $this->validate([
            'bill.revenue_type_id' => ['required', 'integer'], 'bill.subject_type' => ['required', 'in:RESIDENT,FAMILY'],
            'bill.subject_id' => ['required', 'integer'], 'bill.object_number' => ['nullable', 'string', 'max:100'],
            'bill.tax_year' => ['required', 'integer', 'min:2000', 'max:2100'], 'bill.period' => ['nullable', 'string', 'max:32'],
            'bill.amount_due' => ['required', 'numeric', 'min:1'], 'bill.due_date' => ['required', 'date'],
            'bill.notes' => ['nullable', 'string', 'max:1000'],
        ])['bill'];
        $created = $manager->createBill($this->user(), $validated);
        $this->billFormOpen = false;
        $this->detailUid = $created->uid;
        $this->notice = 'Tagihan '.$created->bill_number.' berhasil dibuat.';
    }

    public function openPaymentForm(): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.payment'), 403);
        $bill = $this->findBill($this->detailUid);
        abort_if(in_array($bill->status, ['PAID', 'CANCELLED'], true), 422);
        $this->resetPaymentForm();
        $this->payment['amount'] = number_format($bill->outstandingAmount(), 0, '.', '');
        $this->paymentFormOpen = true;
    }

    public function savePayment(ManageVillageRevenue $manager): void
    {
        $validated = $this->validate([
            'payment.paid_at' => ['required', 'date'], 'payment.amount' => ['required', 'numeric', 'min:1'],
            'payment.payment_method' => ['required', 'in:CASH,TRANSFER,QRIS,OTHER'],
            'payment.reference_number' => ['nullable', 'string', 'max:100'], 'payment.notes' => ['nullable', 'string', 'max:1000'],
            'paymentProof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $data = $validated['payment'];
        if ($this->paymentProof) {
            $bill = $this->findBill($this->detailUid);
            $data += [
                'proof_disk' => 'local',
                'proof_path' => $this->paymentProof->store('administration/'.$bill->village_id.'/revenues/proofs', 'local'),
                'proof_original_name' => $this->paymentProof->getClientOriginalName(),
            ];
        }
        $created = $manager->recordPayment($this->user(), $this->findBill($this->detailUid), $data);
        $this->paymentFormOpen = false;
        $this->notice = 'Pembayaran '.$created->receipt_number.' berhasil dicatat.';
        $this->resetPaymentForm();
    }

    public function export(AdministrationScope $scope)
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.export'), 403);
        $rows = $this->billQuery($scope)->with(['revenueType', 'payments'])->orderBy('due_date')->get();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nomor Tagihan', 'Jenis', 'Wajib Bayar', 'NIK/KK', 'Nomor Objek', 'Tahun', 'Periode', 'Jatuh Tempo', 'Tagihan', 'Dibayar', 'Sisa', 'Status']);
            foreach ($rows as $row) {
                fputcsv($handle, [$row->bill_number, $row->revenueType->name, $row->subject_name, $row->subject_identifier, $row->object_number, $row->tax_year, $row->period, $row->due_date->format('d/m/Y'), $row->amount_due, $row->paidAmount(), $row->outstandingAmount(), $row->status]);
            }
            fclose($handle);
        }, 'pajak-retribusi-'.$this->year.'.csv', ['Content-Type' => 'text/csv']);
    }

    public function render(AdministrationScope $scope): View
    {
        $query = $this->billQuery($scope);
        $summaryQuery = clone $query;
        $bills = $query->with(['revenueType', 'payments'])->latest()->paginate(12);
        $all = $summaryQuery->with('payments')->get();
        $scopedVillageIds = $scope->apply($this->user(), Village::query(), 'villages.id')->select('villages.id');

        return view('livewire.village-revenues', [
            'bills' => $bills,
            'summary' => ['count' => $all->count(), 'billed' => $all->sum('amount_due'), 'paid' => $all->sum(fn ($item) => $item->paidAmount()), 'outstanding' => $all->sum(fn ($item) => $item->outstandingAmount()), 'overdue' => $all->whereNotIn('status', ['PAID', 'CANCELLED'])->filter(fn ($item) => $item->due_date->isPast())->count()],
            'detail' => $this->detailUid ? $this->findBill($this->detailUid)->load(['revenueType', 'payments.receiver']) : null,
            'types' => VillageRevenueType::query()->where('is_active', true)->where(fn ($query) => $query->whereNull('village_id')->orWhereIn('village_id', clone $scopedVillageIds))->orderBy('category')->orderBy('name')->get(),
            'subjectOptions' => $this->subjectOptions($scope),
            'canManage' => $this->user()->hasPermission('pajak_retribusi.manage'), 'canPay' => $this->user()->hasPermission('pajak_retribusi.payment'), 'canExport' => $this->user()->hasPermission('pajak_retribusi.export'),
        ]);
    }

    private function billQuery(AdministrationScope $scope): Builder
    {
        return $scope->apply($this->user(), VillageRevenueBill::query())
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('bill_number', 'like', '%'.$this->search.'%')->orWhere('subject_name', 'like', '%'.$this->search.'%')->orWhere('subject_identifier', 'like', '%'.$this->search.'%')->orWhere('object_number', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->category, fn (Builder $query) => $query->whereHas('revenueType', fn (Builder $type) => $type->where('category', $this->category)))
            ->when($this->year, fn (Builder $query) => $query->where('tax_year', $this->year));
    }

    private function findBill(?string $uid): VillageRevenueBill
    {
        abort_unless($uid, 404);

        return app(AdministrationScope::class)->apply($this->user(), VillageRevenueBill::query())->where('uid', $uid)->firstOrFail();
    }

    private function subjectOptions(AdministrationScope $scope): array
    {
        if (! $this->billFormOpen) {
            return [];
        }
        $term = trim($this->subjectSearch);
        if (mb_strlen($term) < 2) {
            return [];
        }

        $residents = $scope->apply($this->user(), Resident::query())->where(fn (Builder $n) => $n->where('full_name', 'like', '%'.$term.'%')->orWhere('nik', 'like', '%'.$term.'%'))->orderBy('full_name')->limit(20)->get()->map(fn ($r) => ['value' => 'RESIDENT:'.$r->id, 'label' => $r->full_name, 'description' => 'Penduduk · NIK '.$r->nik])->all();
        $cards = $scope->apply($this->user(), FamilyCard::query())->with('head')->where(fn (Builder $n) => $n->where('number', 'like', '%'.$term.'%')->orWhereHas('head', fn (Builder $h) => $h->where('full_name', 'like', '%'.$term.'%')))->orderBy('number')->limit(20)->get()->map(fn ($c) => ['value' => 'FAMILY:'.$c->id, 'label' => $c->head?->full_name ?: 'Kartu Keluarga', 'description' => 'Keluarga · Nomor KK '.$c->number])->all();

        return [...$residents, ...$cards];
    }

    public function selectSubject(string $value, AdministrationScope $scope): void
    {
        [$type, $id] = explode(':', $value, 2);
        abort_unless(in_array($type, ['RESIDENT', 'FAMILY'], true) && ctype_digit($id), 422);

        if ($type === 'RESIDENT') {
            $subject = $scope->apply($this->user(), Resident::query())->findOrFail((int) $id);
            $label = $subject->full_name;
        } else {
            $subject = $scope->apply($this->user(), FamilyCard::query())->with('head')->findOrFail((int) $id);
            $label = $subject->head?->full_name ?: 'KK '.$subject->number;
        }

        $this->bill['subject_type'] = $type;
        $this->bill['subject_id'] = (int) $id;
        $this->selectedSubjectValue = $value;
        $this->selectedSubjectLabel = $label;
        $this->subjectSearch = $label;
        $this->resetValidation('bill.subject_id');
    }

    private function resetBillForm(): void
    {
        $this->bill = ['revenue_type_id' => '', 'subject_type' => 'FAMILY', 'subject_id' => '', 'object_number' => '', 'tax_year' => now()->year, 'period' => '', 'amount_due' => '', 'due_date' => now()->endOfMonth()->toDateString(), 'notes' => ''];
        $this->subjectSearch = '';
        $this->selectedSubjectValue = '';
        $this->selectedSubjectLabel = '';
    }

    private function resetPaymentForm(): void
    {
        $this->payment = ['paid_at' => now()->toDateString(), 'amount' => '', 'payment_method' => 'CASH', 'reference_number' => '', 'notes' => ''];
        $this->paymentProof = null;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
