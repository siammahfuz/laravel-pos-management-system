<?php

namespace App\Services;

use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Models\Warehouse;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private StockService $stockService,
        private CashRegisterService $cashRegisterService
    ) {
    }

    /**
     * Receive a purchase: update stock, supplier ledger and payment records atomically.
     *
     * @param  array<int, array{product_id:int,quantity:float,unit_cost:float,discount_amount?:float,tax_amount?:float}>  $items
     */
    public function create(array $data, array $items, ?int $userId = null): Purchase
    {
        if (empty($items)) {
            throw ValidationException::withMessages(['items' => 'Add at least one product to the purchase.']);
        }

        $userId ??= auth()->id();
        $warehouse = Warehouse::findOrFail($data['warehouse_id']);
        $supplier = Supplier::findOrFail($data['supplier_id']);

        if ($supplier->status !== 'active') {
            throw ValidationException::withMessages(['supplier_id' => 'The selected supplier is inactive.']);
        }

        if (empty($data['client_token']) || strlen((string) $data['client_token']) < 8) {
            throw ValidationException::withMessages(['items' => 'Invalid transaction token. Please refresh and try again.']);
        }

        if (Purchase::where('client_token', $data['client_token'])->exists()) {
            throw ValidationException::withMessages(['items' => 'This purchase has already been submitted.']);
        }

        return DB::transaction(function () use ($data, $items, $userId, $warehouse, $supplier) {
            $gross = 0.0;
            $itemDiscounts = 0.0;
            $taxTotal = 0.0;
            $prepared = [];

            foreach ($items as $row) {
                $quantity = round((float) $row['quantity'], 2);
                $unitCost = round((float) $row['unit_cost'], 2);

                if ($quantity <= 0) {
                    throw ValidationException::withMessages(['items' => 'Purchase quantity must be greater than zero.']);
                }

                if ($unitCost < 0) {
                    throw ValidationException::withMessages(['items' => 'Unit cost cannot be negative.']);
                }

                $product = Product::whereKey($row['product_id'])->lockForUpdate()->firstOrFail();
                $lineSubtotal = round($quantity * $unitCost, 2);
                $lineDiscount = min(round((float) ($row['discount_amount'] ?? 0), 2), $lineSubtotal);
                $lineTax = max(0, round((float) ($row['tax_amount'] ?? 0), 2));
                $lineTotal = round($lineSubtotal - $lineDiscount + $lineTax, 2);

                $gross += $lineSubtotal;
                $itemDiscounts += $lineDiscount;
                $taxTotal += $lineTax;

                $prepared[] = compact('product', 'quantity', 'unitCost', 'lineDiscount', 'lineTax', 'lineSubtotal', 'lineTotal');
            }

            $net = round($gross - $itemDiscounts, 2);
            $cartDiscount = min(max(0, round((float) ($data['discount_amount'] ?? 0), 2)), $net);
            $shipping = max(0, round((float) ($data['shipping_amount'] ?? 0), 2));
            $grandTotal = round($net - $cartDiscount + $taxTotal + $shipping, 2);

            $paid = max(0, round((float) ($data['paid_amount'] ?? 0), 2));

            if ($paid > $grandTotal) {
                throw ValidationException::withMessages(['paid_amount' => 'Paid amount cannot exceed the purchase total.']);
            }

            $due = round($grandTotal - $paid, 2);

            $purchase = Purchase::create([
                'reference_no' => DocumentNumber::generate('purchase', setting('purchase_prefix', 'PUR')),
                'client_token' => $data['client_token'],
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'user_id' => $userId,
                'purchase_date' => $data['purchase_date'] ?? now(),
                'subtotal' => round($gross, 2),
                'discount_amount' => round($itemDiscounts + $cartDiscount, 2),
                'tax_amount' => round($taxTotal, 2),
                'shipping_amount' => $shipping,
                'grand_total' => $grandTotal,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_status' => $due <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                'status' => 'received',
                'note' => $data['note'] ?? null,
            ]);

            foreach ($prepared as $row) {
                $purchase->items()->create([
                    'product_id' => $row['product']->id,
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unitCost'],
                    'discount_amount' => $row['lineDiscount'],
                    'tax_amount' => $row['lineTax'],
                    'total' => $row['lineTotal'],
                    'returned_quantity' => 0,
                ]);

                $this->stockService->increase(
                    $warehouse->id,
                    $row['product']->id,
                    $row['quantity'],
                    'purchase',
                    $purchase,
                    $row['unitCost'],
                    "Received on {$purchase->reference_no}",
                    $userId,
                    $purchase->purchase_date->toDateTimeString()
                );

                // Keep the current cost in sync with the latest purchase price.
                $row['product']->update(['purchase_price' => $row['unitCost']]);
            }

            if ($paid > 0) {
                $method = PaymentMethod::findOrFail($data['payment_method_id']);

                PurchasePayment::create([
                    'purchase_id' => $purchase->id,
                    'payment_method_id' => $method->id,
                    'user_id' => $userId,
                    'amount' => $paid,
                    'reference_no' => $data['reference_no'] ?? null,
                    'note' => 'Initial payment',
                    'paid_at' => $purchase->purchase_date,
                ]);

                if ($method->is_cash) {
                    $this->cashRegisterService->record(
                        'purchase',
                        'out',
                        $paid,
                        $method,
                        $purchase,
                        "Purchase payment {$purchase->reference_no}",
                        $userId
                    );
                }
            }

            $supplier->total_purchase = round((float) $supplier->total_purchase + $grandTotal, 2);
            $supplier->total_paid = round((float) $supplier->total_paid + $paid, 2);
            $supplier->balance = round((float) $supplier->balance + $due, 2);
            $supplier->save();

            SupplierTransaction::create([
                'supplier_id' => $supplier->id,
                'user_id' => $userId,
                'type' => 'purchase',
                'amount' => $grandTotal,
                'balance_after' => $supplier->balance,
                'reference_type' => Purchase::class,
                'reference_id' => $purchase->id,
                'description' => "Purchase {$purchase->reference_no}",
                'transacted_at' => $purchase->purchase_date,
            ]);

            return $purchase->load(['items.product', 'supplier', 'warehouse', 'payments.paymentMethod']);
        });
    }

    public function recordPayment(Purchase $purchase, array $data, ?int $userId = null): Purchase
    {
        $userId ??= auth()->id();
        $amount = round((float) $data['amount'], 2);
        $due = round((float) $purchase->due_amount, 2);

        if ($amount <= 0 || $amount > $due) {
            throw ValidationException::withMessages(['amount' => "Payment must be between 0.01 and {$due}."]);
        }

        return DB::transaction(function () use ($purchase, $data, $amount, $userId) {
            $method = PaymentMethod::findOrFail($data['payment_method_id']);

            PurchasePayment::create([
                'purchase_id' => $purchase->id,
                'payment_method_id' => $method->id,
                'user_id' => $userId,
                'amount' => $amount,
                'reference_no' => $data['reference_no'] ?? null,
                'note' => $data['note'] ?? null,
                'paid_at' => now(),
            ]);

            $purchase->paid_amount = round((float) $purchase->paid_amount + $amount, 2);
            $purchase->due_amount = round((float) $purchase->due_amount - $amount, 2);
            $purchase->payment_status = $purchase->due_amount <= 0 ? 'paid' : 'partial';
            $purchase->save();

            $supplier = $purchase->supplier;
            $supplier->balance = round((float) $supplier->balance - $amount, 2);
            $supplier->total_paid = round((float) $supplier->total_paid + $amount, 2);
            $supplier->save();

            SupplierTransaction::create([
                'supplier_id' => $supplier->id,
                'user_id' => $userId,
                'type' => 'payment',
                'amount' => $amount,
                'balance_after' => $supplier->balance,
                'reference_type' => Purchase::class,
                'reference_id' => $purchase->id,
                'description' => "Payment for {$purchase->reference_no}",
                'transacted_at' => now(),
            ]);

            if ($method->is_cash) {
                $this->cashRegisterService->record(
                    'supplier_payment',
                    'out',
                    $amount,
                    $method,
                    $purchase,
                    "Supplier payment {$purchase->reference_no}",
                    $userId
                );
            }

            return $purchase->refresh();
        });
    }
}
