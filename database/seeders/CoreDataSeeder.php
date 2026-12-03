<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\ProductType;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CoreDataSeeder extends Seeder
{
    public function run(): void
    {
        Warehouse::firstOrCreate(
            ['code' => 'WH-001'],
            [
                'name' => 'Main Warehouse',
                'phone' => '+880 1700-000000',
                'email' => 'warehouse@retailstore.test',
                'address' => '123 Main Road, Dhaka',
                'is_default' => true,
                'status' => 'active',
            ]
        );

        $methods = [
            ['name' => 'Cash', 'code' => 'cash', 'is_cash' => true],
            ['name' => 'Card', 'code' => 'card', 'is_cash' => false],
            ['name' => 'Mobile Banking', 'code' => 'mobile_banking', 'is_cash' => false],
            ['name' => 'Bank Transfer', 'code' => 'bank_transfer', 'is_cash' => false],
        ];

        foreach ($methods as $method) {
            PaymentMethod::firstOrCreate(['code' => $method['code']], $method + ['status' => 'active']);
        }

        $categories = ['General', 'Grocery', 'Beverages', 'Electronics', 'Fashion', 'Pharmacy'];

        foreach ($categories as $name) {
            Category::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name).'-'.Str::lower(Str::random(4)), 'status' => 'active']
            );
        }

        foreach (['No Brand', 'Local', 'Imported'] as $name) {
            Brand::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name).'-'.Str::lower(Str::random(4)), 'status' => 'active']
            );
        }

        foreach ([['Piece', 'pcs'], ['Kilogram', 'kg'], ['Litre', 'L'], ['Box', 'box'], ['Pack', 'pack']] as [$name, $short]) {
            Unit::firstOrCreate(['name' => $name], ['short_name' => $short, 'status' => 'active']);
        }

        foreach (['General', 'Goods', 'Service'] as $name) {
            ProductType::firstOrCreate(['name' => $name], ['status' => 'active']);
        }
    }
}
