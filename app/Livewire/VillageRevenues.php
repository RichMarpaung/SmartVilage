<?php

namespace App\Livewire;

use App\Actions\ManageVillageRevenue;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenuePayment;
use App\Models\VillageRevenueType;
use App\Models\VillageRevenueTypeSetting;
use App\Support\AdministrationScope;
use App\Support\SensitiveData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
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

    #[Locked]
    public ?string $detailUid = null;

    public bool $billFormOpen = false;

    public bool $paymentFormOpen = false;

    public array $bill = [];

    public array $payment = [];

    public $paymentProof;

    public ?string $notice = null;

    #[Locked]
    public ?string $voidPaymentUid = null;

    public string $voidReason = '';

    public bool $embedded = false;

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

    public function payBill(string $uid): void
    {
        $this->showBill($uid);
        $this->openPaymentForm();
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function closeVoidPayment(): void
    {
        $this->voidPaymentUid = null;
        $this->voidReason = '';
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
            $data['proof'] = $this->paymentProof;
        }
        $created = $manager->recordPayment($this->user(), $this->findBill($this->detailUid), $data);
        $this->paymentFormOpen = false;
        $this->notice = 'Pembayaran '.$created->receipt_number.' berhasil dicatat.';
        $this->resetPaymentForm();
    }

    public function verifyPayment(string $uid, ManageVillageRevenue $manager): void
    {
        $payment = $this->findPayment($uid);
        $manager->verifyPayment($this->user(), $payment);
        $this->notice = 'Pembayaran '.$payment->receipt_number.' berhasil diverifikasi.';
    }

    public function openVoidPayment(string $uid): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.void_payment'), 403);
        $this->voidPaymentUid = $this->findPayment($uid)->uid;
        $this->voidReason = '';
    }

    public function saveVoidPayment(ManageVillageRevenue $manager): void
    {
        abort_unless($this->voidPaymentUid, 404);
        $payment = $this->findPayment($this->voidPaymentUid);
        $manager->voidPayment($this->user(), $payment, $this->voidReason);
        $this->voidPaymentUid = null;
        $this->voidReason = '';
        $this->notice = 'Pembayaran '.$payment->receipt_number.' berhasil dibatalkan.';
    }

    public function export(AdministrationScope $scope)
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.export'), 403);
        $rows = $this->billQuery($scope)->with(['revenueType', 'payments'])->orderBy('due_date')->get();
        $canViewIdentity = $this->user()->hasPermission('pajak_retribusi.view_identity');

        return response()->streamDownload(function () use ($rows, $canViewIdentity): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nomor Tagihan', 'Jenis', 'Wajib Bayar', 'NIK/KK', 'Nomor Objek', 'Tahun', 'Periode', 'Jatuh Tempo', 'Tagihan', 'Dibayar', 'Sisa', 'Status']);
            foreach ($rows as $row) {
                fputcsv($handle, array_map($this->csvValue(...), [$row->bill_number, $row->revenueType->name, $canViewIdentity ? $row->subject_name : $this->maskedSubjectName($row->subject_name), $canViewIdentity ? $row->subject_identifier : SensitiveData::maskIdentifier($row->subject_identifier), $row->object_number, $row->tax_year, $row->period, $row->due_date->format('d/m/Y'), $row->amount_due, $row->paidAmount(), $row->outstandingAmount(), $row->status]));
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
        $this->ensureRegionalTaxTypesConfigured((clone $scopedVillageIds)->pluck('villages.id')->all());

        return view('livewire.village-revenues', [
            'bills' => $bills,
            'summary' => ['count' => $all->count(), 'billed' => $all->sum('amount_due'), 'paid' => $all->sum(fn ($item) => $item->paidAmount()), 'outstanding' => $all->sum(fn ($item) => $item->outstandingAmount()), 'overdue' => $all->whereNotIn('status', ['PAID', 'CANCELLED'])->filter(fn ($item) => $item->due_date->isPast())->count()],
            'detail' => $this->detailUid ? $this->findBill($this->detailUid)->load(['revenueType', 'payments.receiver', 'payments.currentEvidence']) : null,
            'types' => VillageRevenueType::query()
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('village_id')->orWhereIn('village_id', clone $scopedVillageIds))
                ->whereHas('settings', fn ($query) => $query->whereIn('village_id', clone $scopedVillageIds)->where('is_enabled', true)->where('review_status', 'APPROVED'))
                ->orderByRaw("CASE WHEN code = 'PBB_DESA' THEN 0 WHEN category = 'TAX' THEN 1 ELSE 2 END")
                ->orderBy('name')
                ->get(),
            'subjectOptions' => $this->subjectOptions($scope),
            'canManage' => $this->user()->hasPermission('pajak_retribusi.manage'), 'canPay' => $this->user()->hasPermission('pajak_retribusi.payment'), 'canExport' => $this->user()->hasPermission('pajak_retribusi.export'),
            'canDownload' => $this->user()->hasPermission('pajak_retribusi.download'),
            'canVerify' => $this->user()->hasPermission('pajak_retribusi.verify'),
            'canVoid' => $this->user()->hasPermission('pajak_retribusi.void_payment'),
            'canViewIdentity' => $this->user()->hasPermission('pajak_retribusi.view_identity'),
            'maskIdentifier' => SensitiveData::maskIdentifier(...),
            'subjectName' => fn (string $name): string => $this->user()->hasPermission('pajak_retribusi.view_identity') ? $name : $this->maskedSubjectName($name),
        ]);
    }

    private function billQuery(AdministrationScope $scope): Builder
    {
        $canViewIdentity = $this->user()->hasPermission('pajak_retribusi.view_identity');

        return $scope->apply($this->user(), VillageRevenueBill::query())
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('bill_number', 'like', '%'.$this->search.'%')->orWhere('subject_name', 'like', '%'.$this->search.'%')->when($canViewIdentity, fn (Builder $identity) => $identity->orWhere('subject_identifier', 'like', '%'.$this->search.'%'))->orWhere('object_number', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->category, fn (Builder $query) => $query->whereHas('revenueType', fn (Builder $type) => $type->where('category', $this->category)))
            ->when($this->year, fn (Builder $query) => $query->where('tax_year', $this->year));
    }

    private function findBill(?string $uid): VillageRevenueBill
    {
        abort_unless($uid, 404);

        return app(AdministrationScope::class)->apply($this->user(), VillageRevenueBill::query())->where('uid', $uid)->firstOrFail();
    }

    private function findPayment(string $uid): VillageRevenuePayment
    {
        return VillageRevenuePayment::query()->where('uid', $uid)->whereHas('bill', fn (Builder $query) => app(AdministrationScope::class)->apply($this->user(), $query))->firstOrFail();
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

        $canViewIdentity = $this->user()->hasPermission('pajak_retribusi.view_identity');
        $residents = $scope->apply($this->user(), Resident::query())->where(fn (Builder $n) => $n->where('full_name', 'like', '%'.$term.'%')->when($canViewIdentity, fn (Builder $identity) => $identity->orWhere('nik', 'like', '%'.$term.'%')))->orderBy('full_name')->limit(20)->get()->map(fn ($r) => ['value' => 'RESIDENT:'.$r->id, 'label' => $r->full_name, 'description' => 'Penduduk · NIK '.($canViewIdentity ? $r->nik : SensitiveData::maskIdentifier($r->nik))])->all();
        $cards = $scope->apply($this->user(), FamilyCard::query())->with('head')->where(fn (Builder $n) => $n->whereHas('head', fn (Builder $h) => $h->where('full_name', 'like', '%'.$term.'%'))->when($canViewIdentity, fn (Builder $identity) => $identity->orWhere('number', 'like', '%'.$term.'%')))->orderBy('number')->limit(20)->get()->map(fn ($c) => ['value' => 'FAMILY:'.$c->id, 'label' => $c->head?->full_name ?: 'Kartu Keluarga', 'description' => 'Keluarga · Nomor KK '.($canViewIdentity ? $c->number : SensitiveData::maskIdentifier($c->number))])->all();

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

    private function csvValue(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[=+\-@]/', ltrim($value))) {
            return "'".$value;
        }

        return $value;
    }

    private function maskedSubjectName(string $name): string
    {
        return preg_replace_callback('/\b\d{16}\b/u', fn (array $match) => SensitiveData::maskIdentifier($match[0]), $name) ?? $name;
    }

    /** @param array<int, int> $villageIds */
    private function ensureRegionalTaxTypesConfigured(array $villageIds): void
    {
        if ($villageIds === [] || count($villageIds) > 25) {
            return;
        }

        $regionalTypes = VillageRevenueType::query()
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->where('authority_type', 'REGIONAL_TAX_REFERENCE')
                    ->orWhere('code', 'PBB_DESA');
            })
            ->whereNull('village_id')
            ->get();

        foreach ($villageIds as $villageId) {
            foreach ($regionalTypes as $type) {
                $isPbbDesa = $type->code === 'PBB_DESA';
                $setting = VillageRevenueTypeSetting::query()->firstOrCreate(
                    ['village_id' => $villageId, 'revenue_type_id' => $type->id],
                    [
                        'legal_basis_source' => 'MANUAL_REFERENCE',
                        'legal_basis_reference' => $isPbbDesa ? 'Pungutan PBB Desa' : 'Referensi internal pajak daerah',
                        'manual_reference_reason' => $isPbbDesa ? 'Pencatatan dan penerimaan PBB Desa.' : 'Pemantauan internal; bukan dasar pemungutan oleh desa.',
                        'is_enabled' => true,
                        'is_payable_in_village' => $isPbbDesa,
                        'review_status' => 'APPROVED',
                    ],
                );
                if ($isPbbDesa && (! $setting->is_enabled || ! $setting->is_payable_in_village || $setting->review_status !== 'APPROVED')) {
                    $setting->update([
                        'is_enabled' => true,
                        'is_payable_in_village' => true,
                        'review_status' => 'APPROVED',
                    ]);
                }
            }
        }
    }
}
