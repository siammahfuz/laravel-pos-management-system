<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_endpoint_creates_sale_and_reduces_stock(): void
    {
        $this->seed(DatabaseSeeder::class);

        $cashier = User::where('email', 'cashier@pos.test')->firstOrFail();
        $warehouse = Warehouse::default();
        $cash = PaymentMethod::where('is_cash', true)->firstOrFail();

        $product = Product::create([
            'name' => 'POS Item',
            'sku' => 'POS-'.uniqid(),
            'barcode' => '1234567890123',
            'purchase_price' => 40,
            'selling_price' => 75,
            'tax_rate' => 0,
            'status' => 'active',
        ]);

        WarehouseStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($cashier)->postJson(route('pos.checkout'), [
            'client_token' => 'pos-checkout-token-1',
            'warehouse_id' => $warehouse->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 75, 'discount_amount' => 0],
            ],
            'payments' => [
                ['payment_method_id' => $cash->id, 'amount' => 150],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('grand_total', 150);

        $this->assertSame(1, Sale::count());
        $this->assertEquals(3, $product->fresh()->stockIn($warehouse->id));
        $this->assertDatabaseHas('sales', ['status' => 'completed', 'payment_status' => 'paid']);
    }

    public function test_checkout_rejects_unknown_product(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cashier = User::where('email', 'cashier@pos.test')->firstOrFail();
        $warehouse = Warehouse::default();
        $cash = PaymentMethod::where('is_cash', true)->firstOrFail();

        $response = $this->actingAs($cashier)->postJson(route('pos.checkout'), [
            'client_token' => 'pos-checkout-token-2',
            'warehouse_id' => $warehouse->id,
            'items' => [
                ['product_id' => 999999, 'quantity' => 1, 'unit_price' => 10],
            ],
            'payments' => [
                ['payment_method_id' => $cash->id, 'amount' => 10],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertSame(0, Sale::count());
    }

    public function test_guest_cannot_checkout(): void
    {
        $response = $this->postJson(route('pos.checkout'), []);
        $response->assertStatus(401);
    }
}
