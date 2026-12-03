<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Keep the automated test database lean and deterministic.
        if (app()->environment('testing')) {
            return;
        }

        $warehouse = Warehouse::default();
        $admin = User::where('email', 'admin@pos.test')->first();

        if (! $warehouse) {
            return;
        }

        $categories = Category::pluck('id', 'name');
        $brands = Brand::pluck('id', 'name');
        $units = Unit::pluck('id', 'short_name');
        $types = ProductType::pluck('id', 'name');

        Supplier::firstOrCreate(
            ['name' => 'Global Traders Ltd'],
            [
                'company_name' => 'Global Traders Ltd',
                'phone' => '+880 1711-223344',
                'email' => 'sales@globaltraders.test',
                'address' => '45 Karwan Bazar, Dhaka',
                'opening_balance' => 0,
                'balance' => 0,
                'status' => 'active',
            ]
        );

        foreach ([
            ['name' => 'Rahim Uddin', 'phone' => '+880 1811-556677', 'email' => 'rahim@example.test'],
            ['name' => 'Fatima Akter', 'phone' => '+880 1911-778899', 'email' => 'fatima@example.test'],
            ['name' => 'Walk-in Customer', 'phone' => null, 'email' => null],
        ] as $customer) {
            Customer::firstOrCreate(
                ['name' => $customer['name']],
                $customer + [
                    'customer_type' => $customer['name'] === 'Walk-in Customer' ? 'walk_in' : 'retail',
                    'opening_balance' => 0,
                    'balance' => 0,
                    'status' => 'active',
                ]
            );
        }

        $products = [
            ['Basmati Rice 5kg', 'GRC-001', '8901001000017', 'Grocery', 'Local', 'pack', 'Goods', 620, 750, 40],
            ['Sunflower Oil 1L', 'GRC-002', '8901001000024', 'Grocery', 'Local', 'pcs', 'Goods', 165, 195, 60],
            ['Laundry Detergent 2kg', 'GRC-003', '8901001000031', 'Grocery', 'Imported', 'pcs', 'Goods', 340, 430, 30],
            ['Fresh Milk 1L', 'BEV-001', '8901001000048', 'Beverages', 'Local', 'L', 'Goods', 75, 90, 50],
            ['Instant Coffee 200g', 'BEV-002', '8901001000055', 'Beverages', 'Imported', 'pcs', 'Goods', 420, 520, 25],
            ['Green Tea 25 Bags', 'BEV-003', '8901001000062', 'Beverages', 'Imported', 'box', 'Goods', 140, 190, 40],
            ['Wireless Mouse', 'ELE-001', '8901001000079', 'Electronics', 'Imported', 'pcs', 'Goods', 850, 1200, 15],
            ['USB-C Cable 1m', 'ELE-002', '8901001000086', 'Electronics', 'Imported', 'pcs', 'Goods', 180, 280, 35],
            ['Cotton T-Shirt', 'FSH-001', '8901001000093', 'Fashion', 'Local', 'pcs', 'Goods', 320, 550, 30],
            ['Denim Jeans', 'FSH-002', '8901001000109', 'Fashion', 'Imported', 'pcs', 'Goods', 900, 1450, 20],
            ['Hand Sanitizer 250ml', 'PHR-001', '8901001000116', 'Pharmacy', 'Local', 'pcs', 'Goods', 110, 150, 45],
            ['Paracetamol 500mg (20)', 'PHR-002', '8901001000123', 'Pharmacy', 'Local', 'pack', 'Goods', 25, 40, 80],
            ['Notebook A5', 'GEN-001', '8901001000130', 'General', 'Local', 'pcs', 'Goods', 60, 95, 70],
            ['Ballpoint Pen (Blue)', 'GEN-002', '8901001000147', 'General', 'Local', 'pcs', 'Goods', 8, 15, 150],
        ];

        foreach ($products as [$name, $sku, $barcode, $category, $brand, $unit, $type, $purchase, $selling, $stock]) {
            $product = Product::firstOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'barcode' => $barcode,
                    'category_id' => $categories[$category] ?? null,
                    'brand_id' => $brands[$brand] ?? null,
                    'unit_id' => $units[$unit] ?? null,
                    'product_type_id' => $types[$type] ?? null,
                    'purchase_price' => $purchase,
                    'selling_price' => $selling,
                    'wholesale_price' => round($selling * 0.9, 2),
                    'tax_rate' => 0,
                    'min_stock' => 5,
                    'status' => 'active',
                ]
            );

            if ($product->wasRecentlyCreated) {
                app(StockService::class)->increase(
                    $warehouse->id,
                    $product->id,
                    $stock,
                    'opening',
                    null,
                    $purchase,
                    'Opening stock (demo data)',
                    $admin?->id
                );
            }
        }
    }
}
