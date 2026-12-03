<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\WarehouseStock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Increase stock for a product in a warehouse and log the movement.
     */
    public function increase(
        int $warehouseId,
        int $productId,
        float $quantity,
        string $type,
        ?Model $reference = null,
        ?float $unitCost = null,
        ?string $note = null,
        ?int $userId = null,
        ?string $movedAt = null
    ): WarehouseStock {
        $this->assertQuantity($quantity);

        $stock = $this->lockStock($warehouseId, $productId);
        $stock->quantity = (float) $stock->quantity + $quantity;
        $stock->save();

        $this->logMovement($warehouseId, $productId, $quantity, $type, $reference, $unitCost, $stock, $note, $userId, $movedAt);

        return $stock;
    }

    /**
     * Decrease stock, refusing to go negative.
     */
    public function decrease(
        int $warehouseId,
        int $productId,
        float $quantity,
        string $type,
        ?Model $reference = null,
        ?float $unitCost = null,
        ?string $note = null,
        ?int $userId = null,
        ?string $movedAt = null
    ): WarehouseStock {
        $this->assertQuantity($quantity);

        $stock = $this->lockStock($warehouseId, $productId);

        if ((float) $stock->quantity < $quantity) {
            $product = Product::find($productId);
            throw ValidationException::withMessages([
                'stock' => "Insufficient stock for {$product?->name}. Available: {$stock->quantity}, requested: {$quantity}.",
            ]);
        }

        $stock->quantity = (float) $stock->quantity - $quantity;
        $stock->save();

        $this->logMovement($warehouseId, $productId, -$quantity, $type, $reference, $unitCost, $stock, $note, $userId, $movedAt);

        return $stock;
    }

    /**
     * Set stock to an absolute value and log the difference as an adjustment.
     */
    public function adjust(
        int $warehouseId,
        int $productId,
        float $newQuantity,
        ?string $note = null,
        ?int $userId = null
    ): WarehouseStock {
        if ($newQuantity < 0) {
            throw ValidationException::withMessages(['quantity' => 'Stock quantity cannot be negative.']);
        }

        $stock = $this->lockStock($warehouseId, $productId);
        $difference = round($newQuantity - (float) $stock->quantity, 2);

        if (abs($difference) < 0.0001) {
            return $stock;
        }

        $stock->quantity = $newQuantity;
        $stock->save();

        $this->logMovement(
            $warehouseId,
            $productId,
            $difference,
            'adjustment',
            null,
            null,
            $stock,
            $note ?? 'Manual stock adjustment',
            $userId
        );

        return $stock;
    }

    public function available(int $warehouseId, int $productId): float
    {
        return (float) WarehouseStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->value('quantity');
    }

    private function lockStock(int $warehouseId, int $productId): WarehouseStock
    {
        $stock = WarehouseStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            try {
                $stock = WarehouseStock::create([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'quantity' => 0,
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                $stock = WarehouseStock::where('warehouse_id', $warehouseId)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->firstOrFail();
            }
        }

        return $stock;
    }

    private function logMovement(
        int $warehouseId,
        int $productId,
        float $quantity,
        string $type,
        ?Model $reference,
        ?float $unitCost,
        WarehouseStock $stock,
        ?string $note,
        ?int $userId,
        ?string $movedAt
    ): void {
        StockMovement::create([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'user_id' => $userId ?? auth()->id(),
            'type' => $type,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'balance_after' => $stock->quantity,
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'moved_at' => $movedAt ?? now(),
        ]);
    }

    private function assertQuantity(float $quantity): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
        }
    }
}
