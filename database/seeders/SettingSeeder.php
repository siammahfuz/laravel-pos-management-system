<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['company_name', 'My Retail Store', 'general'],
            ['company_email', 'info@retailstore.test', 'general'],
            ['company_phone', '+880 1700-000000', 'general'],
            ['company_address', '123 Main Road, Dhaka, Bangladesh', 'general'],
            ['company_website', '', 'general'],
            ['company_logo', '', 'general'],
            ['app_name', 'POS System', 'general'],
            ['currency', 'BDT', 'general'],
            ['currency_symbol', '৳', 'general'],
            ['currency_position', 'before', 'general'],
            ['timezone', 'Asia/Dhaka', 'general'],
            ['date_format', 'd M Y', 'general'],
            ['invoice_prefix', 'INV', 'invoice'],
            ['purchase_prefix', 'PUR', 'invoice'],
            ['invoice_footer', 'Thank you for your business!', 'invoice'],
            ['tax_rate', '0', 'tax'],
            ['default_payment_method', 'cash', 'pos'],
            ['receipt_size', '80', 'pos'],
            ['pos_show_product_images', '1', 'pos'],
            ['pos_keyboard_shortcuts', '1', 'pos'],
            ['low_stock_notify', '1', 'notification'],
            ['receipt_show_logo', '1', 'pos'],
            ['session_timeout', '120', 'security'],
        ];

        foreach ($settings as [$key, $value, $group]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group, 'type' => 'string']
            );
        }
    }
}
