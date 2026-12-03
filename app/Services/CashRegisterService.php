<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\CashTransaction;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashRegisterService
{
    public function open(Warehouse $warehouse, float $openingBalance, ?User $user = null, ?string $note = null): CashRegister
    {
        $user ??= auth()->user();

        if (! $user) {
            throw ValidationException::withMessages(['opening_balance' => 'A user is required to open a cash register.']);
        }

        if ($openingBalance < 0) {
            throw ValidationException::withMessages(['opening_balance' => 'Opening balance cannot be negative.']);
        }

        $existing = CashRegister::where('user_id', $user->id)->where('status', 'open')->first();

        if ($existing) {
            throw ValidationException::withMessages(['opening_balance' => 'You already have an open cash register. Close it first.']);
        }

        return DB::transaction(function () use ($warehouse, $openingBalance, $user, $note) {
            $register = CashRegister::create([
                'user_id' => $user->id,
                'warehouse_id' => $warehouse->id,
                'opened_at' => now(),
                'opening_balance' => $openingBalance,
                'expected_balance' => $openingBalance,
                'status' => 'open',
                'note' => $note,
            ]);

            CashTransaction::create([
                'cash_register_id' => $register->id,
                'user_id' => $user->id,
                'type' => 'opening',
                'direction' => 'in',
                'amount' => $openingBalance,
                'description' => 'Cash register opened',
                'transacted_at' => now(),
            ]);

            return $register;
        });
    }

    public function close(CashRegister $register, float $closingBalance, ?string $note = null): CashRegister
    {
        if ($register->status !== 'open') {
            throw ValidationException::withMessages(['closing_balance' => 'This cash register is already closed.']);
        }

        return DB::transaction(function () use ($register, $closingBalance, $note) {
            $sums = CashTransaction::where('cash_register_id', $register->id)
                ->selectRaw("SUM(CASE WHEN type = 'sale' THEN amount ELSE 0 END) as cash_sales")
                ->selectRaw("SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expenses")
                ->selectRaw("SUM(CASE WHEN type = 'collection' THEN amount ELSE 0 END) as collections")
                ->selectRaw("SUM(CASE WHEN type = 'supplier_payment' THEN amount ELSE 0 END) as supplier_payments")
                ->selectRaw("SUM(CASE WHEN type = 'cash_in' THEN amount ELSE 0 END) as cash_in")
                ->selectRaw("SUM(CASE WHEN type = 'cash_out' THEN amount ELSE 0 END) as cash_out")
                ->selectRaw("SUM(CASE WHEN type = 'sale_refund' THEN amount ELSE 0 END) as sale_refunds")
                ->selectRaw("SUM(CASE WHEN type = 'purchase_refund' THEN amount ELSE 0 END) as purchase_refunds")
                ->first();

            $expected = round(
                (float) $register->opening_balance
                + (float) $sums->cash_sales
                + (float) $sums->collections
                + (float) $sums->cash_in
                + (float) $sums->purchase_refunds
                - (float) $sums->expenses
                - (float) $sums->supplier_payments
                - (float) $sums->cash_out
                - (float) $sums->sale_refunds,
                2
            );

            $register->update([
                'closed_at' => now(),
                'closing_balance' => $closingBalance,
                'expected_balance' => $expected,
                'difference' => round($closingBalance - $expected, 2),
                'total_cash_sales' => $sums->cash_sales ?? 0,
                'total_expenses' => $sums->expenses ?? 0,
                'total_collections' => $sums->collections ?? 0,
                'total_supplier_payments' => $sums->supplier_payments ?? 0,
                'status' => 'closed',
                'note' => $note ?? $register->note,
            ]);

            return $register->refresh();
        });
    }

    /**
     * Record a cash movement against the current user's open register (if any).
     */
    public function record(
        string $type,
        string $direction,
        float $amount,
        ?PaymentMethod $method = null,
        ?object $reference = null,
        ?string $description = null,
        ?int $userId = null
    ): ?CashTransaction {
        if ($amount <= 0) {
            return null;
        }

        if ($method && ! $method->is_cash && $direction === 'in') {
            return null;
        }

        $userId ??= auth()->id();
        $register = CashRegister::where('user_id', $userId)->where('status', 'open')->first();

        if (! $register) {
            return null;
        }

        return CashTransaction::create([
            'cash_register_id' => $register->id,
            'user_id' => $userId,
            'payment_method_id' => $method?->id,
            'type' => $type,
            'direction' => $direction,
            'amount' => $amount,
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->getKey(),
            'description' => $description,
            'transacted_at' => now(),
        ]);
    }

    public function manualMovement(CashRegister $register, string $direction, float $amount, string $description): CashTransaction
    {
        if ($register->status !== 'open') {
            throw ValidationException::withMessages(['amount' => 'Cash register is closed.']);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
        }

        return CashTransaction::create([
            'cash_register_id' => $register->id,
            'user_id' => auth()->id(),
            'type' => $direction === 'in' ? 'cash_in' : 'cash_out',
            'direction' => $direction,
            'amount' => $amount,
            'description' => $description,
            'transacted_at' => now(),
        ]);
    }
}
