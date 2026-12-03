<?php

namespace App\Services;

use App\Models\CustomerTransaction;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleReturnService
{
    public function __construct(
        private StockService $stockService,
        private CashRegisterService $cashRegisterService
    ) {
    }

    /**
     * Process a sales return. Items are keyed by sale_item_id and quantity.
     *
     * @param  array<int, array{sale_item_id:int,quantity:float}>  $items
     */
    public function create(Sale $sale, array $data, array $items, ?int $userId = null): SaleReturn
    {
        $userId ??= auth()->id();

        if ($sale->status === 'cancelled') {
            throw ValidationException::withMessages(['sale' => 'Cancelled sales cannot be returned.']);
        }

        $items = array_values(array_filter($items, fn ($item) => (float) ($item['quantity'] ?? 0) > 0));

        if (empty($items)) {
            throw ValidationException::withMessages(['items' => 'Select at least one item and quantity to return.']);
        }

        return DB::transaction(function () use ($sale, $data, $items, $userId) {
            $refundTotal = 0.0;
            $costRestored = 0.0;
            $prepared = [];

            foreach ($items as $row) {
                $saleItem = SaleItem::where('sale_id', $sale->id)
                    ->whereKey($row['sale_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = round((float) $row['quantity'], 2);
                $returnable = round((float) $saleItem->quantity - (float) $saleItem->returned_quantity, 2);

                if ($quantity <= 0 || $quantity > $returnable) {
                    throw ValidationException::withMessages([
                        'items' => "Invalid return quantity for {$saleItem->product->name}. Returnable: {$returnable}.",
                    ]);
                }

                $unitRefund = round((float) $saleItem->total / max((float) $saleItem->quantity, 0.0001), 2);
                $lineRefund = round($unitRefund * $quantity, 2);
                $refundTotal += $lineRefund;
                $costRestored += round((float) $saleItem->cost_price * $quantity, 2);

                $prepared[] = compact('saleItem', 'quantity', 'unitRefund', 'lineRefund');
            }

            $refundTotal = round($refundTotal, 2);

            $return = SaleReturn::create([
                'return_no' => DocumentNumber::generate('sale-return', 'SRN'),
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'warehouse_id' => $sale->warehouse_id,
                'user_id' => $userId,
                'return_date' => $data['return_date'] ?? now(),
                'subtotal' => $refundTotal,
                'refund_amount' => $refundTotal,
                'refund_method' => $data['refund_method'] ?? 'cash',
                'reason' => $data['reason'] ?? null,
                'status' => 'completed',
            ]);

            foreach ($prepared as $row) {
                $return->items()->create([
                    'sale_item_id' => $row['saleItem']->id,
                    'product_id' => $row['saleItem']->product_id,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unitRefund'],
                    'total' => $row['lineRefund'],
                ]);

                $row['saleItem']->returned_quantity = round((float) $row['saleItem']->returned_quantity + $row['quantity'], 2);
                $row['saleItem']->save();

                $this->stockService->increase(
                    $sale->warehouse_id,
                    $row['saleItem']->product_id,
                    $row['quantity'],
                    'sale_return',
                    $return,
                    (float) $row['saleItem']->cost_price,
                    "Return {$return->return_no}",
                    $userId
                );
            }

            // If the original invoice had outstanding credit, offset it before refunding cash.
            $creditApplied = 0.0;

            if ($sale->customer_id && (float) $sale->due_amount > 0) {
                $creditApplied = min($refundTotal, (float) $sale->due_amount);
                $sale->due_amount = round((float) $sale->due_amount - $creditApplied, 2);
                $sale->payment_status = $sale->due_amount <= 0 ? 'paid' : 'partial';

                $customer = $sale->customer;
                $customer->balance = round((float) $customer->balance - $creditApplied, 2);
                $customer->total_purchase = max(0, round((float) $customer->total_purchase - $refundTotal, 2));
                $customer->save();

                $return->refund_amount = round($refundTotal - $creditApplied, 2);
                $return->save();

                CustomerTransaction::create([
                    'customer_id' => $customer->id,
                    'user_id' => $userId,
                    'type' => 'sale_return',
                    'amount' => $refundTotal,
                    'balance_after' => $customer->balance,
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $return->id,
                    'description' => "Return {$return->return_no} against {$sale->invoice_no}",
                    'transacted_at' => $return->return_date,
                ]);
            }

            $sale->profit = round((float) $sale->profit - ($refundTotal - $costRestored), 2);
            $sale->save();

            // Fully returned sales are flagged for clarity while history is preserved.
            $remaining = $sale->items()->whereColumn('returned_quantity', '<', 'quantity')->exists();

            if (! $remaining) {
                $sale->update(['status' => 'returned']);
            }

            $cashRefund = round($refundTotal - $creditApplied, 2);

            if ($cashRefund > 0) {
                $this->cashRegisterService->record(
                    'sale_refund',
                    'out',
                    $cashRefund,
                    \App\Models\PaymentMethod::where('is_cash', true)->first(),
                    $return,
                    "Refund for return {$return->return_no}",
                    $userId
                );
            }

            return $return->load(['items.product', 'sale', 'customer']);
        });
    }
}
