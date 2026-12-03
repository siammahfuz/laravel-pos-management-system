<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Warehouse;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private StockService $stockService,
        private CashRegisterService $cashRegisterService
    ) {
    }

    /**
     * Create a completed sale atomically: validate stock, compute totals, record payments,
     * update customer ledger and cash register, then decrease inventory.
     *
     * @param  array{customer_id?:int|null,warehouse_id:int,sale_date?:string,discount_type?:string,discount_value?:float,shipping_amount?:float,note?:string,client_token?:string}  $data
     * @param  array<int, array{product_id:int,quantity:float,unit_price:float,discount_amount?:float}>  $items
     * @param  array<int, array{payment_method_id:int,amount:float,reference_no?:string,note?:string}>  $payments
     */
    public function create(array $data, array $items, array $payments = [], ?int $userId = null): Sale
    {
        if (empty($items)) {
            throw ValidationException::withMessages(['cart' => 'The cart is empty.']);
        }

        $userId ??= auth()->id();
        $warehouse = Warehouse::findOrFail($data['warehouse_id']);
        $customer = ! empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;

        if (empty($data['client_token']) || strlen((string) $data['client_token']) < 8) {
            throw ValidationException::withMessages(['cart' => 'Invalid transaction token. Please refresh and try again.']);
        }

        if (Sale::where('client_token', $data['client_token'])->exists()) {
            throw ValidationException::withMessages(['cart' => 'This sale has already been submitted.']);
        }

        return DB::transaction(function () use ($data, $items, $payments, $userId, $warehouse, $customer) {
            $grossSubtotal = 0.0;
            $lineDiscountTotal = 0.0;
            $taxTotal = 0.0;
            $costTotal = 0.0;
            $preparedItems = [];

            foreach ($items as $row) {
                $quantity = round((float) $row['quantity'], 2);

                if ($quantity <= 0) {
                    throw ValidationException::withMessages(['cart' => 'Item quantity must be greater than zero.']);
                }

                $product = Product::whereKey($row['product_id'])->lockForUpdate()->first();

                if (! $product) {
                    throw ValidationException::withMessages(['cart' => 'A product in the cart no longer exists.']);
                }

                if ($product->status !== 'active') {
                    throw ValidationException::withMessages(['cart' => "{$product->name} is inactive and cannot be sold."]);
                }

                $unitPrice = round((float) $row['unit_price'], 2);

                if ($unitPrice < 0) {
                    throw ValidationException::withMessages(['cart' => 'Unit price cannot be negative.']);
                }

                $lineSubtotal = round($quantity * $unitPrice, 2);
                $lineDiscount = min(round((float) ($row['discount_amount'] ?? 0), 2), $lineSubtotal);
                $taxable = round($lineSubtotal - $lineDiscount, 2);
                $lineTax = round($taxable * (float) $product->tax_rate / 100, 2);
                $lineTotal = round($taxable + $lineTax, 2);

                $grossSubtotal += $lineSubtotal;
                $lineDiscountTotal += $lineDiscount;
                $taxTotal += $lineTax;
                $costTotal += round($quantity * (float) $product->purchase_price, 2);

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'cost_price' => (float) $product->purchase_price,
                    'discount_amount' => $lineDiscount,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }

            $netSubtotal = round($grossSubtotal - $lineDiscountTotal, 2);
            $discountType = ($data['discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
            $discountValue = max(0, round((float) ($data['discount_value'] ?? 0), 2));
            $cartDiscount = $discountType === 'percent'
                ? round($netSubtotal * min($discountValue, 100) / 100, 2)
                : $discountValue;
            $cartDiscount = min($cartDiscount, $netSubtotal);

            $shipping = max(0, round((float) ($data['shipping_amount'] ?? 0), 2));
            $grandTotal = round($netSubtotal - $cartDiscount + $taxTotal + $shipping, 2);
            $discountTotal = round($lineDiscountTotal + $cartDiscount, 2);
            $profit = round($netSubtotal - $cartDiscount - $costTotal, 2);

            // Apply payments sequentially against the amount due. Overpayment is change.
            $tendered = collect($payments)->sum(fn ($p) => round((float) ($p['amount'] ?? 0), 2));
            $tendered = round($tendered, 2);
            $appliedTotal = min($tendered, $grandTotal);
            $change = round(max(0, $tendered - $grandTotal), 2);
            $due = round(max(0, $grandTotal - $appliedTotal), 2);

            if ($due > 0 && ! $customer) {
                throw ValidationException::withMessages(['cart' => 'Select a customer to sell on credit (due payment).']);
            }

            if ($customer && ! $customer->isActive()) {
                throw ValidationException::withMessages(['customer_id' => 'The selected customer is inactive.']);
            }

            $sale = Sale::create([
                'invoice_no' => DocumentNumber::generate('sale', setting('invoice_prefix', 'INV')),
                'client_token' => $data['client_token'],
                'customer_id' => $customer?->id,
                'warehouse_id' => $warehouse->id,
                'user_id' => $userId,
                'sale_date' => $data['sale_date'] ?? now(),
                'subtotal' => round($grossSubtotal, 2),
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountTotal,
                'tax_amount' => round($taxTotal, 2),
                'shipping_amount' => $shipping,
                'grand_total' => $grandTotal,
                'paid_amount' => $appliedTotal,
                'due_amount' => $due,
                'change_amount' => $change,
                'cost_total' => round($costTotal, 2),
                'profit' => $profit,
                'payment_status' => $due <= 0 ? 'paid' : ($appliedTotal > 0 ? 'partial' : 'unpaid'),
                'status' => 'completed',
                'note' => $data['note'] ?? null,
            ]);

            foreach ($preparedItems as $row) {
                $sale->items()->create([
                    'product_id' => $row['product']->id,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'cost_price' => $row['cost_price'],
                    'discount_amount' => $row['discount_amount'],
                    'tax_amount' => $row['tax_amount'],
                    'subtotal' => $row['subtotal'],
                    'total' => $row['total'],
                    'returned_quantity' => 0,
                ]);

                $this->stockService->decrease(
                    $warehouse->id,
                    $row['product']->id,
                    $row['quantity'],
                    'sale',
                    $sale,
                    $row['cost_price'],
                    "Sold on {$sale->invoice_no}",
                    $userId,
                    $sale->sale_date->toDateTimeString()
                );
            }

            $remaining = $appliedTotal;

            foreach ($payments as $payment) {
                $tenderedLine = round((float) ($payment['amount'] ?? 0), 2);

                if ($tenderedLine <= 0) {
                    continue;
                }

                $apply = min($tenderedLine, $remaining);
                $remaining = round($remaining - $apply, 2);

                if ($apply <= 0) {
                    continue;
                }

                $method = PaymentMethod::findOrFail($payment['payment_method_id']);

                SalePayment::create([
                    'sale_id' => $sale->id,
                    'payment_method_id' => $method->id,
                    'user_id' => $userId,
                    'amount' => $apply,
                    'reference_no' => $payment['reference_no'] ?? null,
                    'note' => $payment['note'] ?? null,
                    'paid_at' => $sale->sale_date,
                ]);

                if ($method->is_cash) {
                    $this->cashRegisterService->record(
                        'sale',
                        'in',
                        $apply,
                        $method,
                        $sale,
                        "Cash received for {$sale->invoice_no}",
                        $userId
                    );
                }
            }

            if ($customer) {
                $customer->total_purchase = round((float) $customer->total_purchase + $grandTotal, 2);
                $customer->total_paid = round((float) $customer->total_paid + $appliedTotal, 2);
                $customer->balance = round((float) $customer->balance + $due, 2);
                $customer->save();

                CustomerTransaction::create([
                    'customer_id' => $customer->id,
                    'user_id' => $userId,
                    'type' => 'sale',
                    'amount' => $grandTotal,
                    'balance_after' => $customer->balance,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'description' => "Invoice {$sale->invoice_no}",
                    'transacted_at' => $sale->sale_date,
                ]);

                if ($appliedTotal > 0) {
                    CustomerTransaction::create([
                        'customer_id' => $customer->id,
                        'user_id' => $userId,
                        'type' => 'payment',
                        'amount' => $appliedTotal,
                        'balance_after' => $customer->balance,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'description' => "Payment received for {$sale->invoice_no}",
                        'transacted_at' => $sale->sale_date,
                    ]);
                }
            }

            return $sale->load(['items.product', 'payments.paymentMethod', 'customer', 'warehouse', 'user']);
        });
    }

    /**
     * Collect an additional payment against an existing credit sale.
     */
    public function recordPayment(Sale $sale, array $data, ?int $userId = null): Sale
    {
        $userId ??= auth()->id();
        $amount = round((float) $data['amount'], 2);
        $due = round((float) $sale->due_amount, 2);

        if ($sale->status !== 'completed') {
            throw ValidationException::withMessages(['amount' => 'Only completed sales can receive payments.']);
        }

        if ($amount <= 0 || $amount > $due) {
            throw ValidationException::withMessages(['amount' => "Payment must be between 0.01 and {$due}."]);
        }

        return DB::transaction(function () use ($sale, $data, $amount, $userId) {
            $method = PaymentMethod::findOrFail($data['payment_method_id']);

            SalePayment::create([
                'sale_id' => $sale->id,
                'payment_method_id' => $method->id,
                'user_id' => $userId,
                'amount' => $amount,
                'reference_no' => $data['reference_no'] ?? null,
                'note' => $data['note'] ?? null,
                'paid_at' => now(),
            ]);

            $sale->paid_amount = round((float) $sale->paid_amount + $amount, 2);
            $sale->due_amount = round((float) $sale->due_amount - $amount, 2);
            $sale->payment_status = $sale->due_amount <= 0 ? 'paid' : 'partial';
            $sale->save();

            if ($sale->customer) {
                $sale->customer->balance = round((float) $sale->customer->balance - $amount, 2);
                $sale->customer->total_paid = round((float) $sale->customer->total_paid + $amount, 2);
                $sale->customer->save();

                CustomerTransaction::create([
                    'customer_id' => $sale->customer_id,
                    'user_id' => $userId,
                    'type' => 'payment',
                    'amount' => $amount,
                    'balance_after' => $sale->customer->balance,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'description' => "Due payment for {$sale->invoice_no}",
                    'transacted_at' => now(),
                ]);
            }

            if ($method->is_cash) {
                $this->cashRegisterService->record(
                    'collection',
                    'in',
                    $amount,
                    $method,
                    $sale,
                    "Invoice payment {$sale->invoice_no}",
                    $userId
                );
            }

            return $sale->refresh();
        });
    }

    /**
     * Cancel a completed sale, restore stock and reverse customer balances.
     * Financial history is preserved via status rather than deletion.
     */
    public function cancel(Sale $sale, ?string $reason = null, ?int $userId = null): Sale
    {
        if ($sale->status !== 'completed') {
            throw ValidationException::withMessages(['sale' => 'Only completed sales can be cancelled.']);
        }

        if ((float) $sale->paid_amount > 0 && $sale->payments()->exists()) {
            // Historical payments remain; cancellation keeps the audit trail.
        }

        $userId ??= auth()->id();

        return DB::transaction(function () use ($sale, $reason, $userId) {
            foreach ($sale->items as $item) {
                if ((float) $item->returned_quantity > 0) {
                    continue;
                }

                $this->stockService->increase(
                    $sale->warehouse_id,
                    $item->product_id,
                    (float) $item->quantity,
                    'sale_cancelled',
                    $sale,
                    (float) $item->cost_price,
                    "Sale {$sale->invoice_no} cancelled",
                    $userId
                );
            }

            if ($sale->customer) {
                $sale->customer->balance = round((float) $sale->customer->balance - (float) $sale->due_amount, 2);
                $sale->customer->total_purchase = round((float) $sale->customer->total_purchase - (float) $sale->grand_total, 2);
                $sale->customer->total_paid = round((float) $sale->customer->total_paid - (float) $sale->paid_amount, 2);
                $sale->customer->save();

                CustomerTransaction::create([
                    'customer_id' => $sale->customer_id,
                    'user_id' => $userId,
                    'type' => 'sale_cancelled',
                    'amount' => (float) $sale->grand_total,
                    'balance_after' => $sale->customer->balance,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'description' => "Sale {$sale->invoice_no} cancelled. Reason: ".($reason ?: 'N/A'),
                    'transacted_at' => now(),
                ]);
            }

            $sale->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'note' => trim(($sale->note ?? '')."\nCancelled: ".($reason ?: 'No reason provided')),
            ]);

            return $sale->refresh();
        });
    }
}
