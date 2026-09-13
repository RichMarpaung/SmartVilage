<?php

namespace App\Actions;

use App\Models\Bumdes;
use App\Models\BumdesCashAccount;
use App\Models\BumdesParty;
use App\Models\BumdesProduct;
use App\Models\BumdesStockMovement;
use App\Models\BumdesTransaction;
use App\Models\User;
use App\Support\BumdesScope;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ManageBumdesTransaction
{
    private const TYPES = ['SALE', 'PURCHASE', 'RECEIPT', 'EXPENSE', 'CAPITAL', 'PADES'];

    public function __construct(private BumdesScope $scope, private RecordUserActivity $activity) {}

    /** @param array<string, mixed> $data @param array<int, array<string, mixed>> $lines */
    public function create(User $actor, Bumdes $bumdes, array $data, array $lines = []): BumdesTransaction
    {
        $type = strtoupper((string) ($data['type'] ?? ''));
        $this->authorize($actor, $bumdes, in_array($type, ['SALE', 'PURCHASE'], true) ? 'bumdes.operate' : 'bumdes.finance');
        if (! in_array($type, self::TYPES, true)) {
            throw ValidationException::withMessages(['type' => 'Jenis transaksi BUM Desa tidak valid.']);
        }

        return DB::transaction(function () use ($actor, $bumdes, $data, $lines, $type): BumdesTransaction {
            $unitId = $this->relatedId($bumdes, 'bumdes_units', $data['bumdes_unit_id'] ?? null, ! in_array($type, ['CAPITAL', 'PADES'], true), 'Unit usaha');
            $partyId = $this->relatedId($bumdes, 'bumdes_parties', $data['bumdes_party_id'] ?? null, in_array($type, ['SALE', 'PURCHASE'], true), 'Pelanggan/supplier');
            if ($partyId) {
                $expectedPartyType = $type === 'SALE' ? 'CUSTOMER' : ($type === 'PURCHASE' ? 'SUPPLIER' : null);
                if ($expectedPartyType && BumdesParty::query()->whereKey($partyId)->value('type') !== $expectedPartyType) {
                    throw ValidationException::withMessages(['bumdes_party_id' => $type === 'SALE' ? 'Pilih pelanggan yang valid.' : 'Pilih supplier yang valid.']);
                }
            }
            $cashId = $this->cashId($bumdes, $data['bumdes_cash_account_id'] ?? null, (float) ($data['paid_amount'] ?? 0) > 0 || ! in_array($type, ['SALE', 'PURCHASE'], true));
            $normalizedLines = $this->lines($bumdes, $type, $lines, $data);
            if ($unitId && collect($normalizedLines)->pluck('bumdes_product_id')->filter()->contains(fn (int $productId) => (int) BumdesProduct::query()->whereKey($productId)->value('bumdes_unit_id') !== $unitId)) {
                throw ValidationException::withMessages(['lines' => 'Produk harus berasal dari unit usaha yang dipilih.']);
            }
            $total = array_sum(array_column($normalizedLines, 'subtotal'));
            $paid = in_array($type, ['SALE', 'PURCHASE'], true)
                ? $this->money($data['paid_amount'] ?? 0, 'Nilai pembayaran')
                : $total;
            if ($paid > $total) {
                throw ValidationException::withMessages(['paid_amount' => 'Pembayaran tidak boleh melebihi nilai transaksi.']);
            }
            $date = $data['transaction_date'] ?? null;
            if (! is_string($date) || ! CarbonImmutable::canBeCreatedFromFormat($date, 'Y-m-d') || CarbonImmutable::createFromFormat('Y-m-d', $date)?->format('Y-m-d') !== $date) {
                throw ValidationException::withMessages(['transaction_date' => 'Tanggal transaksi wajib diisi.']);
            }

            $transaction = BumdesTransaction::query()->create([
                'bumdes_id' => $bumdes->id, 'bumdes_unit_id' => $unitId, 'bumdes_party_id' => $partyId,
                'bumdes_cash_account_id' => $cashId, 'number' => $this->nextNumber($bumdes, $type, (int) substr($date, 0, 4)),
                'type' => $type, 'transaction_date' => $date, 'due_date' => ($data['due_date'] ?? null) ?: null,
                'status' => 'DRAFT', 'description' => trim((string) ($data['description'] ?? '')) ?: $this->typeLabel($type),
                'total_amount' => $this->decimal($total), 'paid_amount' => $this->decimal($paid),
                'village_integration_type' => in_array($type, ['CAPITAL', 'PADES'], true) ? $type : null,
                'village_reference_number' => $data['village_reference_number'] ?? null,
                'created_by' => $actor->id, 'notes' => $data['notes'] ?? null,
            ]);
            $transaction->lines()->createMany($normalizedLines);
            $this->activity->handle($actor, 'BUMDES_TRANSACTION_CREATED', "Transaksi {$transaction->number} dibuat sebagai draf.", $transaction, null, ['type' => $type, 'total' => $transaction->total_amount], (int) $bumdes->village_id);

            return $transaction->load(['lines.product', 'party', 'cashAccount']);
        });
    }

    public function post(User $actor, BumdesTransaction $transaction): BumdesTransaction
    {
        $transaction->loadMissing(['bumdes', 'lines.product']);
        $this->authorize($actor, $transaction->bumdes, 'bumdes.finance');
        if ($transaction->status !== 'DRAFT' || $transaction->reversal_of_id) {
            throw ValidationException::withMessages(['transaction' => 'Hanya transaksi draf yang dapat diposting.']);
        }

        return DB::transaction(function () use ($actor, $transaction): BumdesTransaction {
            foreach ($transaction->lines as $line) {
                if (! $line->product || $line->product->type !== 'GOODS' || ! in_array($transaction->type, ['SALE', 'PURCHASE'], true)) {
                    continue;
                }
                $product = BumdesProduct::query()->lockForUpdate()->findOrFail($line->product->id);
                $delta = (float) $line->quantity * ($transaction->type === 'SALE' ? -1 : 1);
                $balance = round((float) $product->current_stock + $delta, 3);
                if ($balance < 0) {
                    throw ValidationException::withMessages(['stock' => "Stok {$product->name} tidak mencukupi."]);
                }
                if ($transaction->type === 'PURCHASE') {
                    $product->purchase_price = $line->unit_price;
                }
                $product->current_stock = $balance;
                $product->save();
                BumdesStockMovement::query()->create([
                    'bumdes_id' => $transaction->bumdes_id, 'bumdes_product_id' => $product->id,
                    'bumdes_transaction_id' => $transaction->id, 'type' => $transaction->type === 'SALE' ? 'SALE' : 'PURCHASE',
                    'quantity' => abs($delta), 'balance_after' => $balance, 'movement_date' => $transaction->transaction_date,
                    'notes' => $transaction->number, 'created_by' => $actor->id,
                ]);
            }
            $this->journal($transaction);
            $transaction->update(['status' => $transaction->paid_amount >= $transaction->total_amount ? 'PAID' : 'POSTED', 'posted_by' => $actor->id, 'posted_at' => now()]);
            $this->activity->handle($actor, 'BUMDES_TRANSACTION_POSTED', "Transaksi {$transaction->number} diposting.", $transaction, ['status' => 'DRAFT'], ['status' => $transaction->status], (int) $transaction->bumdes->village_id);

            return $transaction->fresh(['lines.product', 'journalLines']);
        });
    }

    public function recordPayment(User $actor, BumdesTransaction $source, BumdesCashAccount $cash, mixed $amount, string $date): BumdesTransaction
    {
        $source->loadMissing('bumdes');
        $this->authorize($actor, $source->bumdes, 'bumdes.finance');
        if (! in_array($source->type, ['SALE', 'PURCHASE'], true) || ! in_array($source->status, ['POSTED', 'PARTIAL'], true)) {
            throw ValidationException::withMessages(['transaction' => 'Transaksi tidak memiliki saldo yang dapat dibayar.']);
        }
        if ((int) $cash->bumdes_id !== (int) $source->bumdes_id || ! $cash->is_active) {
            throw ValidationException::withMessages(['cash_account' => 'Kas/bank tidak valid.']);
        }
        $value = $this->money($amount, 'Nilai pembayaran');
        if ($value <= 0 || $value > $source->outstandingAmount()) {
            throw ValidationException::withMessages(['amount' => 'Nilai pembayaran melebihi saldo transaksi.']);
        }

        return DB::transaction(function () use ($actor, $source, $cash, $value, $date): BumdesTransaction {
            $type = $source->type === 'SALE' ? 'RECEIPT' : 'EXPENSE';
            $payment = BumdesTransaction::query()->create([
                'bumdes_id' => $source->bumdes_id, 'bumdes_unit_id' => $source->bumdes_unit_id, 'bumdes_party_id' => $source->bumdes_party_id,
                'bumdes_cash_account_id' => $cash->id, 'number' => $this->nextNumber($source->bumdes, $type, (int) substr($date, 0, 4)),
                'type' => $type, 'transaction_date' => $date, 'status' => 'PAID', 'description' => 'Pembayaran '.$source->number,
                'total_amount' => $this->decimal($value), 'paid_amount' => $this->decimal($value), 'settlement_of_id' => $source->id,
                'created_by' => $actor->id, 'posted_by' => $actor->id, 'posted_at' => now(),
            ]);
            $payment->lines()->create(['description' => $payment->description, 'quantity' => 1, 'unit_price' => $this->decimal($value), 'subtotal' => $this->decimal($value), 'cost_amount' => 0]);
            $codes = $source->type === 'SALE'
                ? [['1.1', 'Kas dan Bank', $value, 0], ['1.2', 'Piutang Usaha', 0, $value]]
                : [['2.1', 'Hutang Usaha', $value, 0], ['1.1', 'Kas dan Bank', 0, $value]];
            $this->writeJournal($payment, $codes);
            $newPaid = round((float) $source->paid_amount + $value, 2);
            $source->update(['paid_amount' => $this->decimal($newPaid), 'status' => $newPaid >= (float) $source->total_amount ? 'PAID' : 'PARTIAL']);
            $this->activity->handle($actor, 'BUMDES_PAYMENT_RECORDED', "Pembayaran {$payment->number} untuk {$source->number} dicatat.", $payment, null, ['amount' => $value], (int) $source->bumdes->village_id);

            return $payment->load('journalLines');
        });
    }

    public function reverse(User $actor, BumdesTransaction $source, string $reason): BumdesTransaction
    {
        $source->loadMissing(['bumdes', 'lines.product', 'journalLines']);
        $this->authorize($actor, $source->bumdes, 'bumdes.finance');
        if (! in_array($source->status, ['POSTED', 'PAID'], true) || $source->reversal_of_id || $source->reversal()->exists()) {
            throw ValidationException::withMessages(['transaction' => 'Transaksi tidak dapat dikoreksi pada status saat ini.']);
        }
        if ($source->settlements()->exists()) {
            throw ValidationException::withMessages(['transaction' => 'Koreksi pembayaran cicilan terlebih dahulu sebelum mengoreksi transaksi induk.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan koreksi wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $source, $reason): BumdesTransaction {
            foreach ($source->lines as $line) {
                if (! $line->product || $line->product->type !== 'GOODS' || ! in_array($source->type, ['SALE', 'PURCHASE'], true)) {
                    continue;
                }
                $product = BumdesProduct::query()->lockForUpdate()->findOrFail($line->product->id);
                $delta = (float) $line->quantity * ($source->type === 'SALE' ? 1 : -1);
                $balance = round((float) $product->current_stock + $delta, 3);
                if ($balance < 0) {
                    throw ValidationException::withMessages(['stock' => 'Koreksi pembelian akan membuat stok negatif.']);
                }
                $product->update(['current_stock' => $balance]);
                BumdesStockMovement::query()->create(['bumdes_id' => $source->bumdes_id, 'bumdes_product_id' => $product->id, 'bumdes_transaction_id' => $source->id, 'type' => 'REVERSAL_'.$source->type, 'quantity' => abs($delta), 'balance_after' => $balance, 'movement_date' => now()->toDateString(), 'notes' => trim($reason), 'created_by' => $actor->id]);
            }
            $reversal = BumdesTransaction::query()->create([
                'bumdes_id' => $source->bumdes_id, 'bumdes_unit_id' => $source->bumdes_unit_id, 'bumdes_party_id' => $source->bumdes_party_id,
                'bumdes_cash_account_id' => $source->bumdes_cash_account_id, 'number' => $this->nextNumber($source->bumdes, $source->type, (int) now()->year),
                'type' => $source->type, 'transaction_date' => now()->toDateString(), 'status' => 'REVERSAL', 'description' => 'Koreksi '.$source->number.': '.trim($reason),
                'total_amount' => $source->total_amount, 'paid_amount' => $source->paid_amount, 'reversal_of_id' => $source->id,
                'created_by' => $actor->id, 'posted_by' => $actor->id, 'posted_at' => now(), 'notes' => trim($reason),
            ]);
            foreach ($source->lines as $line) {
                $reversal->lines()->create($line->only(['bumdes_product_id', 'description', 'quantity', 'unit_price', 'subtotal', 'cost_amount']));
            }
            foreach ($source->journalLines as $line) {
                $reversal->journalLines()->create(['account_code' => $line->account_code, 'account_name' => $line->account_name, 'debit' => $line->credit, 'credit' => $line->debit]);
            }
            $source->update(['status' => 'REVERSED']);
            $this->activity->handle($actor, 'BUMDES_TRANSACTION_REVERSED', "Transaksi {$source->number} dikoreksi dengan {$reversal->number}.", $source, ['status' => 'POSTED'], ['status' => 'REVERSED', 'reason' => trim($reason)], (int) $source->bumdes->village_id);

            return $reversal->load('journalLines');
        });
    }

    /** @param array<int, array<string, mixed>> $lines @return array<int, array<string, mixed>> */
    private function lines(Bumdes $bumdes, string $type, array $lines, array $data): array
    {
        if (! in_array($type, ['SALE', 'PURCHASE'], true)) {
            $amount = $this->money($data['amount'] ?? null, 'Nilai transaksi');
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nilai transaksi harus lebih dari nol.']);
            }

            return [['description' => trim((string) ($data['description'] ?? '')) ?: $this->typeLabel($type), 'quantity' => 1, 'unit_price' => $this->decimal($amount), 'subtotal' => $this->decimal($amount), 'cost_amount' => 0]];
        }
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => 'Minimal satu produk atau jasa harus dipilih.']);
        }
        $result = [];
        foreach ($lines as $index => $line) {
            $product = BumdesProduct::query()->whereKey($line['bumdes_product_id'] ?? null)->where('bumdes_id', $bumdes->id)->where('is_active', true)->first();
            if (! $product) {
                throw ValidationException::withMessages(["lines.$index.product" => 'Produk tidak valid.']);
            }
            $quantity = round((float) ($line['quantity'] ?? 0), 3);
            $price = $this->money($line['unit_price'] ?? null, 'Harga');
            if ($quantity <= 0 || $price < 0) {
                throw ValidationException::withMessages(["lines.$index.quantity" => 'Jumlah dan harga tidak valid.']);
            }
            $result[] = ['bumdes_product_id' => $product->id, 'description' => $product->name, 'quantity' => $quantity, 'unit_price' => $this->decimal($price), 'subtotal' => $this->decimal(round($quantity * $price, 2)), 'cost_amount' => $this->decimal(round($quantity * (float) $product->purchase_price, 2))];
        }

        return $result;
    }

    private function journal(BumdesTransaction $transaction): void
    {
        $total = (float) $transaction->total_amount;
        $paid = (float) $transaction->paid_amount;
        $due = round($total - $paid, 2);
        $cashDebit = fn () => $paid > 0 ? [['1.1', 'Kas dan Bank', $paid, 0]] : [];
        $cashCredit = fn () => $paid > 0 ? [['1.1', 'Kas dan Bank', 0, $paid]] : [];
        $lines = match ($transaction->type) {
            'SALE' => [...$cashDebit(), ...($due > 0 ? [['1.2', 'Piutang Usaha', $due, 0]] : []), ['4.1', 'Pendapatan Usaha', 0, $total]],
            'PURCHASE' => [['1.3', 'Persediaan', $total, 0], ...$cashCredit(), ...($due > 0 ? [['2.1', 'Hutang Usaha', 0, $due]] : [])],
            'RECEIPT' => [['1.1', 'Kas dan Bank', $total, 0], ['4.9', 'Pendapatan Lainnya', 0, $total]],
            'EXPENSE' => [['5.1', 'Beban Operasional', $total, 0], ['1.1', 'Kas dan Bank', 0, $total]],
            'CAPITAL' => [['1.1', 'Kas dan Bank', $total, 0], ['3.1', 'Modal Desa', 0, $total]],
            'PADES' => [['3.2', 'Saldo Laba', $total, 0], ['1.1', 'Kas dan Bank', 0, $total]],
        };
        if ($transaction->type === 'SALE' && ($cost = (float) $transaction->lines->sum('cost_amount')) > 0) {
            $lines[] = ['5.2', 'Harga Pokok Penjualan', $cost, 0];
            $lines[] = ['1.3', 'Persediaan', 0, $cost];
        }
        $this->writeJournal($transaction, $lines);
    }

    /** @param array<int, array{0:string,1:string,2:float|int,3:float|int}> $lines */
    private function writeJournal(BumdesTransaction $transaction, array $lines): void
    {
        $debit = round(array_sum(array_column($lines, 2)), 2);
        $credit = round(array_sum(array_column($lines, 3)), 2);
        if ($debit !== $credit) {
            throw ValidationException::withMessages(['journal' => 'Jurnal transaksi tidak seimbang.']);
        }
        foreach ($lines as [$code, $name, $dr, $cr]) {
            $transaction->journalLines()->create(['account_code' => $code, 'account_name' => $name, 'debit' => $this->decimal((float) $dr), 'credit' => $this->decimal((float) $cr)]);
        }
    }

    private function relatedId(Bumdes $bumdes, string $table, mixed $id, bool $required, string $label): ?int
    {
        if (! $id && ! $required) {
            return null;
        }
        $found = DB::table($table)->where('id', $id)->where('bumdes_id', $bumdes->id)->value('id');
        if (! $found) {
            throw ValidationException::withMessages([$table => "$label tidak valid untuk BUM Desa ini."]);
        }

        return (int) $found;
    }

    private function cashId(Bumdes $bumdes, mixed $id, bool $required): ?int
    {
        if (! $id && ! $required) {
            return null;
        }
        $cash = BumdesCashAccount::query()->whereKey($id)->where('bumdes_id', $bumdes->id)->where('is_active', true)->first();
        if (! $cash) {
            throw ValidationException::withMessages(['cash_account' => 'Kas/bank tidak valid untuk BUM Desa ini.']);
        }

        return (int) $cash->id;
    }

    private function nextNumber(Bumdes $bumdes, string $type, int $year): string
    {
        $sequence = DB::table('bumdes_sequences')->where(['bumdes_id' => $bumdes->id, 'type' => $type, 'year' => $year])->lockForUpdate()->first();
        if (! $sequence) {
            DB::table('bumdes_sequences')->insert(['bumdes_id' => $bumdes->id, 'type' => $type, 'year' => $year, 'current_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $sequence = DB::table('bumdes_sequences')->where(['bumdes_id' => $bumdes->id, 'type' => $type, 'year' => $year])->lockForUpdate()->first();
        }
        $next = (int) $sequence->current_number + 1;
        DB::table('bumdes_sequences')->where('id', $sequence->id)->update(['current_number' => $next, 'updated_at' => now()]);

        $villageCode = (string) $bumdes->village()->value('code');

        return sprintf('BUM/%s/%s/%d/%06d', substr($type, 0, 3), $villageCode, $year, $next);
    }

    private function money(mixed $value, string $label): float
    {
        try {
            return Money::toCents($value) / 100;
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => "$label tidak valid."]);
        }
    }

    private function decimal(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    private function typeLabel(string $type): string
    {
        return ['SALE' => 'Penjualan', 'PURCHASE' => 'Pembelian', 'RECEIPT' => 'Penerimaan lain', 'EXPENSE' => 'Pengeluaran operasional', 'CAPITAL' => 'Penyertaan modal desa', 'PADES' => 'Kontribusi PADes'][$type];
    }

    private function authorize(User $actor, Bumdes $bumdes, string $permission): void
    {
        abort_unless($actor->hasPermission($permission) && $this->scope->allows($actor, $bumdes), 403);
    }
}
