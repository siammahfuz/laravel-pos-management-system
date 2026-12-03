<?php

namespace App\Services;

use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\SupplierTransaction;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnService
{
    public function __construct(
        private StockService $stockService,
        private CashRegisterService $cashRegisterService
    ) {
    }

    /**
     * Return purchased goods to the supplier.
     *
     * @param  array<int, array{purchase_item_id:int,quantity:float}>  $items
     */
    public function create(Purchase $purchase, array $data, array $items, ?int $userId = null): PurchaseReturn
    {
        $userId ??= auth()->id();
        $items = array_values(array_filter($items, fn ($item) => (float) ($item['quantity'] ?? 0) > 0));

        if (empty($items)) {
            throw ValidationException::withMessages(['items' => 'Select at least one item and quantity to return.']);
        }

        return DB::transaction(function () use ($purchase, $data, $items, $userId) {
            $total = 0.0;
            $prepared = [];

            foreach ($items as $row) {
                $purchaseItem = PurchaseItem::where('purchase_id', $purchase->id)
                    ->whereKey($row['purchase_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = round((float) $row['quantity'], 2);
                $returnable = round((float) $purchaseItem->quantity - (float) $purchaseItem->returned_quantity, 2);

                if ($quantity <= 0 || $quantity > $returnable) {
                    throw ValidationException::withMessages([
                        'items' => "Invalid return quantity for {$purchaseItem->product->name}. Returnable: {$returnable}.",
                    ]);
                }

                $unitRefund = round((float) $purchaseItem->total / max((float) $purchaseItem->quantity, 0.0001), 2);
                $lineRefund = round($unitRefund * $quantity, 2);
                $total += $lineRefund;

                $prepared[] = compact('purchaseItem', 'quantity', 'unitRefund', 'lineRefund');
            }

            $total = round($total, 2);
            $return = PurchaseReturn::create([
                'return_no' => DocumentNumber::generate('purchase-return', 'PRN'),
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'warehouse_id' => $purchase->warehouse_id,
                'user_id' => $userId,
                'return_date' => $data['return_date'] ?? now(),
                'total' => $total,
                'refund_amount' => $total,
                'reason' => $data['reason'] ?? null,
                'status' => 'completed',
            ]);

            foreach ($prepared as $row) {
                $return->items()->create([
                    'purchase_item_id' => $row['purchaseItem']->id,
                    'product_id' => $row['purchaseItem']->product_id,
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unitRefund'],
                    'total' => $row['lineRefund'],
                ]);

                $row['purchaseItem']->returned_quantity = round((float) $row['purchaseItem']->returned_quantity + $row['quantity'], 2);
                $row['purchaseItem']->save();

                $this->stockService->decrease(
                    $purchase->warehouse_id,
                    $row['purchaseItem']->product_id,
                    $row['quantity'],
                    'purchase_return',
                    $return,
                    (float) $row['purchaseItem']->unit_cost,
                    "Purchase return {$return->return_no}",
                    $userId
                );
            }

            // Offset outstanding payable first; any excess is refunded by the supplier.
            $creditApplied = 0.0;

            if ((float) $purchase->due_amount > 0) {
                $creditApplied = min($total, (float) $purchase->due_amount);
                $purchase->due_amount = round((float) $purchase->due_amount - $creditApplied, 2);
                $purchase->payment_status = $purchase->due_amount <= 0 ? 'paid' : 'partial';
                $purchase->save();
            }

            $supplier = $purchase->supplier;
            $supplier->balance = round((float) $supplier->balance - $total, 2);
            $supplier->total_purchase = max(0, round((float) $supplier->total_purchase - $total, 2));
            $supplier->save();

            SupplierTransaction::create([
                'supplier_id' => $supplier->id,
                'user_id' => $userId,
                'type' => 'purchase_return',
                'amount' => $total,
                'balance_after' => $supplier->balance,
                'reference_type' => PurchaseReturn::class,
                'reference_id' => $return->id,
                'description' => "Purchase return {$return->return_no} against {$purchase->reference_no}",
                'transacted_at' => $return->return_date,
            ]);

            $refund = round($total - $creditApplied, 2);

            if ($refund > 0) {
                $return->refund_amount = $refund;
                $return->save();

                $this->cashRegisterService->record(
                    'purchase_refund',
                    'in',
                    $refund,
                    PaymentMethod::where('is_cash', true)->first(),
                    $return,
                    "Supplier refund {$return->return_no}",
                    $userId
                );
            }

            return $return->load(['items.product', 'purchase', 'supplier']);
        });
    }
}
