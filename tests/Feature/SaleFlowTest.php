<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\SaleReturnService;
use App\Services\SaleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Warehouse $warehouse;
    private PaymentMethod $cash;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->warehouse = Warehouse::default();
        $this->cash = PaymentMethod::where('is_cash', true)->firstOrFail();
        $this->product = $this->makeProduct();

        WarehouseStock::create([
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
        ]);

        $this->actingAs($this->admin);
    }

    private function makeProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Test Widget',
            'sku' => 'SKU-'.uniqid(),
            'purchase_price' => 60,
            'selling_price' => 100,
            'tax_rate' => 5,
            'min_stock' => 2,
            'status' => 'active',
        ], $overrides));
    }

    private function createSale(array $overrides = [], array $items = null, array $payments = null): Sale
    {
        $items ??= [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100, 'discount_amount' => 0]];
        $payments ??= [['payment_method_id' => $this->cash->id, 'amount' => 210]];

        return app(SaleService::class)->create(array_merge([
            'warehouse_id' => $this->warehouse->id,
            'client_token' => 'token-'.uniqid('', true),
            'discount_type' => 'fixed',
            'discount_value' => 0,
        ], $overrides), $items, $payments);
    }

    public function test_sale_computes_totals_reduces_stock_and_records_payment(): void
    {
        $sale = $this->createSale();

        $this->assertSame('completed', $sale->status);
        $this->assertEquals(200, (float) $sale->subtotal);
        $this->assertEquals(10, (float) $sale->tax_amount);
        $this->assertEquals(210, (float) $sale->grand_total);
        $this->assertEquals(210, (float) $sale->paid_amount);
        $this->assertEquals(0, (float) $sale->due_amount);
        $this->assertEquals(80, (float) $sale->profit);
        $this->assertCount(1, $sale->payments);

        $this->assertEquals(8, $this->product->fresh()->stockIn($this->warehouse->id));
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'sale',
            'quantity' => -2,
        ]);
    }

    public function test_duplicate_client_token_is_rejected(): void
    {
        $token = 'fixed-token-12345';
        $this->createSale(['client_token' => $token]);

        $this->expectException(ValidationException::class);
        $this->createSale(['client_token' => $token]);
    }

    public function test_sale_cannot_exceed_available_stock(): void
    {
        $saleCount = Sale::count();

        try {
            $this->createSale([], [
                ['product_id' => $this->product->id, 'quantity' => 11, 'unit_price' => 100],
            ], [
                ['payment_method_id' => $this->cash->id, 'amount' => 5000],
            ]);
            $this->fail('Expected insufficient stock validation exception.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stock', $e->errors(), json_encode($e->errors()));
        }

        $this->assertEquals(10, $this->product->fresh()->stockIn($this->warehouse->id));
        $this->assertSame($saleCount, Sale::count());
    }

    public function test_credit_sale_requires_customer_and_updates_balance(): void
    {
        try {
            $this->createSale([], [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
            ], []);
            $this->fail('Expected validation exception for credit sale without customer.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }

        $customer = Customer::create([
            'name' => 'Credit Customer',
            'customer_type' => 'retail',
            'status' => 'active',
            'balance' => 0,
        ]);

        $sale = $this->createSale(['customer_id' => $customer->id], [
            ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
        ], []);

        $this->assertEquals('unpaid', $sale->payment_status);
        $this->assertEquals(105, (float) $sale->due_amount);
        $this->assertEquals(105, (float) $customer->fresh()->balance);
        $this->assertEquals(105, (float) $customer->fresh()->total_purchase);
    }

    public function test_cancelling_sale_restores_stock_and_customer_balance(): void
    {
        $customer = Customer::create([
            'name' => 'Cancel Customer',
            'customer_type' => 'retail',
            'status' => 'active',
            'balance' => 0,
        ]);

        $sale = $this->createSale(['customer_id' => $customer->id], [
            ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100],
        ], []);

        $this->assertEquals(8, $this->product->fresh()->stockIn($this->warehouse->id));
        $this->assertEquals(210, (float) $customer->fresh()->balance);

        app(SaleService::class)->cancel($sale, 'Customer changed mind');

        $this->assertEquals('cancelled', $sale->fresh()->status);
        $this->assertEquals(10, $this->product->fresh()->stockIn($this->warehouse->id));
        $this->assertEquals(0, (float) $customer->fresh()->balance);
    }

    public function test_returning_items_restores_stock_and_offsets_credit_due(): void
    {
        $customer = Customer::create([
            'name' => 'Return Customer',
            'customer_type' => 'retail',
            'status' => 'active',
            'balance' => 0,
        ]);

        $sale = $this->createSale(['customer_id' => $customer->id], [
            ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100],
        ], []);
        $saleItem = $sale->items()->firstOrFail();

        $return = app(SaleReturnService::class)->create($sale->fresh('items'), [
            'reason' => 'Damaged item',
            'refund_method' => 'cash',
        ], [
            ['sale_item_id' => $saleItem->id, 'quantity' => 1],
        ]);

        $this->assertSame('completed', $return->status);
        $this->assertEquals(9, $this->product->fresh()->stockIn($this->warehouse->id));
        $this->assertEquals(1, (float) $saleItem->fresh()->returned_quantity);
        $this->assertEquals(105, (float) $customer->fresh()->balance);
        $this->assertEquals(105, (float) $sale->fresh()->due_amount);
    }

    public function test_cannot_return_more_than_sold(): void
    {
        $sale = $this->createSale();
        $saleItem = $sale->items()->firstOrFail();

        $this->expectException(ValidationException::class);
        app(SaleReturnService::class)->create($sale->fresh('items'), [], [
            ['sale_item_id' => $saleItem->id, 'quantity' => 3],
        ]);
    }

    public function test_overpayment_is_recorded_as_change(): void
    {
        $sale = $this->createSale([], [
            ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
        ], [
            ['payment_method_id' => $this->cash->id, 'amount' => 200],
        ]);

        $this->assertEquals(105, (float) $sale->grand_total);
        $this->assertEquals(105, (float) $sale->paid_amount);
        $this->assertEquals(95, (float) $sale->change_amount);
    }
}
