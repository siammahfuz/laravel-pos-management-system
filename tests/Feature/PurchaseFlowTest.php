<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\PurchaseReturnService;
use App\Services\PurchaseService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Warehouse $warehouse;
    private PaymentMethod $cash;
    private Supplier $supplier;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->warehouse = Warehouse::default();
        $this->cash = PaymentMethod::where('is_cash', true)->firstOrFail();

        $this->supplier = Supplier::create([
            'name' => 'Acme Supplies',
            'company_name' => 'Acme Ltd',
            'status' => 'active',
            'balance' => 0,
        ]);

        $this->product = Product::create([
            'name' => 'Purchased Item',
            'sku' => 'PUR-'.uniqid(),
            'purchase_price' => 50,
            'selling_price' => 90,
            'status' => 'active',
        ]);

        WarehouseStock::create([
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 0,
        ]);

        $this->actingAs($this->admin);
    }

    private function createPurchase(array $overrides = [], array $items = null): Purchase
    {
        $items ??= [
            ['product_id' => $this->product->id, 'quantity' => 5, 'unit_cost' => 60, 'discount_amount' => 0, 'tax_amount' => 0],
        ];

        return app(PurchaseService::class)->create(array_merge([
            'warehouse_id' => $this->warehouse->id,
            'supplier_id' => $this->supplier->id,
            'client_token' => 'purchase-'.uniqid('', true),
            'paid_amount' => 100,
            'payment_method_id' => $this->cash->id,
        ], $overrides), $items);
    }

    public function test_purchase_receives_stock_and_updates_supplier_ledger(): void
    {
        $purchase = $this->createPurchase();

        $this->assertSame('received', $purchase->status);
        $this->assertEquals(300, (float) $purchase->subtotal);
        $this->assertEquals(300, (float) $purchase->grand_total);
        $this->assertEquals(100, (float) $purchase->paid_amount);
        $this->assertEquals(200, (float) $purchase->due_amount);
        $this->assertSame('partial', $purchase->payment_status);

        $this->assertEquals(5, $this->product->fresh()->stockIn($this->warehouse->id));
        $this->assertEquals(200, (float) $this->supplier->fresh()->balance);
        $this->assertEquals(60, (float) $this->product->fresh()->purchase_price);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'purchase',
            'quantity' => 5,
        ]);
    }

    public function test_duplicate_purchase_token_is_rejected(): void
    {
        $token = 'purchase-token-dupe';
        $this->createPurchase(['client_token' => $token]);

        $this->expectException(ValidationException::class);
        $this->createPurchase(['client_token' => $token]);
    }

    public function test_paid_amount_cannot_exceed_total(): void
    {
        $this->expectException(ValidationException::class);
        $this->createPurchase(['paid_amount' => 500]);
    }

    public function test_purchase_return_reduces_stock_and_supplier_balance(): void
    {
        $purchase = $this->createPurchase();
        $purchaseItem = $purchase->items()->firstOrFail();

        $return = app(PurchaseReturnService::class)->create($purchase->fresh('items'), [
            'reason' => 'Wrong item',
        ], [
            ['purchase_item_id' => $purchaseItem->id, 'quantity' => 2],
        ]);

        $this->assertSame('completed', $return->status);
        $this->assertEquals(3, $this->product->fresh()->stockIn($this->warehouse->id));
        $this->assertEquals(2, (float) $purchaseItem->fresh()->returned_quantity);
        $this->assertEquals(80, (float) $this->supplier->fresh()->balance);
        $this->assertEquals(80, (float) $purchase->fresh()->due_amount);
    }

    public function test_cannot_return_more_than_purchased(): void
    {
        $purchase = $this->createPurchase();
        $purchaseItem = $purchase->items()->firstOrFail();

        $this->expectException(ValidationException::class);
        app(PurchaseReturnService::class)->create($purchase->fresh('items'), [], [
            ['purchase_item_id' => $purchaseItem->id, 'quantity' => 6],
        ]);
    }
}
