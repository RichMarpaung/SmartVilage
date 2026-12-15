<?php

namespace Tests\Feature;

use App\Actions\ManageVillageBudget;
use App\Actions\ManageVillageFinanceTransaction;
use App\Livewire\Dashboard;
use App\Livewire\VillageFinance;
use App\Models\FinanceAccountCode;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashAccount;
use App\Models\VillageFinanceTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class VillageFinanceMvpTest extends TestCase
{
    use RefreshDatabase;

    private User $treasurer;

    private User $head;

    private Village $village;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->village = Village::query()->firstOrFail();
        $this->treasurer = User::query()->create([
            'name' => 'Kaur Keuangan Uji', 'email' => 'kaur-keuangan-uji@example.test', 'username' => 'kaur_keuangan_uji',
            'password' => 'Password123!', 'scope_type' => 'village', 'scope_id' => $this->village->id, 'is_active' => true,
        ]);
        $this->treasurer->roles()->attach(Role::query()->where('code', 'kaur_keuangan')->value('id'));
        $this->head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $this->head->update(['scope_type' => 'village', 'scope_id' => $this->village->id]);
    }

    public function test_simple_menu_and_budget_workflow_are_available(): void
    {
        $this->activate($this->treasurer, 'kaur_keuangan');
        Livewire::test(Dashboard::class)
            ->assertSee('APBDes & Ringkasan')->assertSee('Penerimaan')->assertSee('Pengeluaran')->assertSee('Laporan')->assertSee('Buku Desa')
            ->call('showPage', 'village_books')->assertSee('Buku Kas Umum')
            ->call('showPage', 'finance_budget')->assertSet('activePage', 'finance_budget');

        $budget = app(ManageVillageBudget::class)->create($this->treasurer, $this->village->id, 2026, 'APBDes uji');
        $manager = app(ManageVillageBudget::class);
        $manager->saveLine($this->treasurer, $budget, FinanceAccountCode::where('type', 'RECEIPT')->value('id'), '150000000', 'Pendapatan');
        $manager->saveLine($this->treasurer, $budget, FinanceAccountCode::where('type', 'EXPENSE')->value('id'), '100000000', 'Belanja');
        $manager->submit($this->treasurer, $budget->fresh());

        $this->activate($this->head, 'kepala_desa');
        $manager->approve($this->head, $budget->fresh());
        $this->assertDatabaseHas('village_budgets', ['id' => $budget->id, 'status' => 'APPROVED', 'approved_by' => $this->head->id]);
        $this->assertDatabaseHas('finance_workflow_events', ['subject_id' => $budget->id, 'event' => 'APPROVED']);
    }

    public function test_receipts_and_expenses_share_one_transaction_source_and_feed_reports(): void
    {
        [$budget, $receiptLine, $expenseLine] = $this->approvedBudget();
        $cashId = $budget->village->getKey() ? $budget->village->id : 0;
        $cashId = VillageCashAccount::where('village_id', $cashId)->where('type', 'CASH')->value('id');
        $transactions = app(ManageVillageFinanceTransaction::class);
        $receipt = $transactions->create($this->treasurer, 'RECEIPT', $this->payload($receiptLine->id, $cashId, '25000000', 'Penerimaan transfer'));
        $transactions->post($this->treasurer, $receipt);
        $expense = $transactions->create($this->treasurer, 'EXPENSE', $this->payload($expenseLine->id, $cashId, '10000000', 'Belanja alat tulis'));
        $transactions->submitExpense($this->treasurer, $expense);
        $this->activate($this->head, 'kepala_desa');
        $transactions->approveExpense($this->head, $expense->fresh());
        $this->activate($this->treasurer, 'kaur_keuangan');
        $transactions->post($this->treasurer, $expense->fresh());

        $this->assertDatabaseCount('village_finance_transactions', 2);
        $this->assertSame(['EXPENSE', 'RECEIPT'], VillageFinanceTransaction::query()->pluck('transaction_type')->sort()->values()->all());
        Livewire::test(VillageFinance::class, ['section' => 'finance_cash_book'])->assertSee('Rp 15.000.000,00');
        $this->assertPdfResponse($this->get(route('village-finance.print', ['report' => 'bku', 'village_id' => $this->village->id, 'year' => 2026])));
    }

    public function test_expense_cannot_exceed_budget_and_cross_village_is_rejected(): void
    {
        [$budget, , $expenseLine] = $this->approvedBudget();
        $cashId = VillageCashAccount::where('village_id', $this->village->id)->value('id');
        $transaction = app(ManageVillageFinanceTransaction::class)->create($this->treasurer, 'EXPENSE', $this->payload($expenseLine->id, $cashId, '100000001', 'Melebihi anggaran'));

        try {
            app(ManageVillageFinanceTransaction::class)->submitExpense($this->treasurer, $transaction);
            $this->fail('Pengeluaran melebihi anggaran seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $outside = Village::query()->whereKeyNot($this->village->id)->firstOrFail();
        $this->expectException(HttpException::class);
        app(ManageVillageBudget::class)->create($this->treasurer, $outside->id, 2026);
    }

    public function test_posted_transaction_is_corrected_by_reversal_without_deletion(): void
    {
        [$budget, $receiptLine] = $this->approvedBudget();
        $cashId = VillageCashAccount::where('village_id', $this->village->id)->value('id');
        $manager = app(ManageVillageFinanceTransaction::class);
        $receipt = $manager->create($this->treasurer, 'RECEIPT', $this->payload($receiptLine->id, $cashId, '5000000', 'Penerimaan salah'));
        $manager->post($this->treasurer, $receipt);
        $reversal = $manager->reverse($this->treasurer, $receipt->fresh(), 'Nominal salah');

        $this->assertSame('REVERSED', $receipt->fresh()->status);
        $this->assertSame($receipt->id, $reversal->reversal_of_id);
        $this->assertDatabaseCount('village_finance_transactions', 2);
        Livewire::test(VillageFinance::class, ['section' => 'finance_cash_book'])->assertSee('Rp 0,00');
    }

    private function approvedBudget(): array
    {
        $this->activate($this->treasurer, 'kaur_keuangan');
        $manager = app(ManageVillageBudget::class);
        $budget = $manager->create($this->treasurer, $this->village->id, 2026);
        $receiptLine = $manager->saveLine($this->treasurer, $budget, FinanceAccountCode::where('type', 'RECEIPT')->value('id'), '150000000');
        $expenseLine = $manager->saveLine($this->treasurer, $budget, FinanceAccountCode::where('type', 'EXPENSE')->value('id'), '100000000');
        $manager->submit($this->treasurer, $budget->fresh());
        $this->activate($this->head, 'kepala_desa');
        $manager->approve($this->head, $budget->fresh());
        $this->activate($this->treasurer, 'kaur_keuangan');

        return [$budget->fresh('village'), $receiptLine, $expenseLine];
    }

    public function test_tax_book_spj_upload_verification_and_csv_export_work(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        [$budget, $receiptLine, $expenseLine] = $this->approvedBudget();
        $cash = \App\Models\VillageCashAccount::where('village_id', $this->village->id)->firstOrFail();
        $transactions = app(ManageVillageFinanceTransaction::class);

        $receipt = $transactions->create($this->treasurer, 'RECEIPT', $this->payload($receiptLine->id, $cash->id, '50000000', 'Dana Desa'));
        $transactions->post($this->treasurer, $receipt);

        $spjPath = \Illuminate\Http\UploadedFile::fake()->create('kwitansi.pdf', 120, 'application/pdf')->store("finance-spj/{$this->village->id}", 'local');
        $expense = $transactions->create($this->treasurer, 'EXPENSE', $this->payload($expenseLine->id, $cash->id, '5000000', 'Pengadaan ATK Desa') + [
            'tax_type' => 'PPN',
            'tax_amount' => 550000,
            'tax_billing_code' => '123456789012345',
            'tax_ntpn' => 'NTPN-2026-001',
            'tax_paid_at' => '2026-09-10',
            'spj_document_path' => $spjPath,
        ]);
        $transactions->submitExpense($this->treasurer, $expense->fresh());

        $this->activate($this->head, 'kepala_desa');
        $transactions->approveExpense($this->head, $expense->fresh());
        $transactions->verifySpj($this->head, $expense->fresh());
        $this->assertNotNull($expense->fresh()->spj_verified_at);

        $this->activate($this->treasurer, 'kaur_keuangan');
        $transactions->post($this->treasurer, $expense->fresh());

        $this->get(route('village-finance.spj.show', $expense->uid))->assertOk();
        $this->assertPdfResponse($this->get(route('village-finance.print', ['report' => 'tax_book', 'village_id' => $this->village->id, 'year' => 2026])), 'tax_book');
        $csv = $this->get(route('village-finance.download', ['report' => 'tax_book', 'village_id' => $this->village->id, 'year' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('NTPN-2026-001', $csv->streamedContent());
    }

    private function payload(int $lineId, int $cashId, string $amount, string $description): array
    {
        return ['village_id' => $this->village->id, 'budget_line_id' => $lineId, 'cash_account_id' => $cashId, 'transaction_date' => '2026-09-09', 'amount' => $amount, 'party_type' => 'MANUAL', 'party_name' => 'Pihak Uji', 'manual_payee_reason' => 'Belum ada dalam referensi', 'description' => $description];
    }

    private function activate(User $user, string $role): void
    {
        $this->actingAs($user);
        $user->useActiveRole($role);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $role, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);
    }
}
