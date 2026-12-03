<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    private const GROUPS = ['general', 'invoice', 'tax', 'pos', 'notification', 'security'];

    public function index(): View
    {
        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');

        return view('settings.index', [
            'settings' => $settings,
            'groups' => self::GROUPS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'company_phone' => ['nullable', 'string', 'max:40'],
            'company_address' => ['nullable', 'string', 'max:1000'],
            'company_website' => ['nullable', 'string', 'max:150'],
            'app_name' => ['required', 'string', 'max:80'],
            'currency' => ['required', 'in:BDT,USD,EUR,GBP,INR'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'currency_position' => ['required', 'in:before,after'],
            'timezone' => ['required', 'string', 'max:80'],
            'date_format' => ['required', 'string', 'max:20'],
            'invoice_prefix' => ['required', 'string', 'max:10'],
            'purchase_prefix' => ['required', 'string', 'max:10'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'receipt_size' => ['required', 'in:58,80'],
            'session_timeout' => ['required', 'integer', 'min:5', 'max:1440'],
            'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'pos_show_product_images' => ['nullable', 'boolean'],
            'pos_keyboard_shortcuts' => ['nullable', 'boolean'],
            'receipt_show_logo' => ['nullable', 'boolean'],
            'low_stock_notify' => ['nullable', 'boolean'],
        ]);

        $groups = [
            'company_name' => 'general', 'company_email' => 'general', 'company_phone' => 'general',
            'company_address' => 'general', 'company_website' => 'general', 'app_name' => 'general',
            'currency' => 'general', 'currency_symbol' => 'general', 'currency_position' => 'general',
            'timezone' => 'general', 'date_format' => 'general',
            'invoice_prefix' => 'invoice', 'purchase_prefix' => 'invoice', 'invoice_footer' => 'invoice',
            'tax_rate' => 'tax', 'receipt_size' => 'pos', 'pos_show_product_images' => 'pos',
            'pos_keyboard_shortcuts' => 'pos', 'receipt_show_logo' => 'pos',
            'low_stock_notify' => 'notification', 'session_timeout' => 'security',
        ];

        if ($request->hasFile('company_logo')) {
            $old = Setting::get('company_logo');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            $data['company_logo'] = $request->file('company_logo')->store('branding', 'public');
        }

        foreach ($groups as $key => $group) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if (in_array($key, ['pos_show_product_images', 'pos_keyboard_shortcuts', 'receipt_show_logo', 'low_stock_notify'], true)) {
                $value = $request->boolean($key) ? '1' : '0';
                Setting::set($key, $value, $group, 'boolean');
            } else {
                Setting::set($key, $value, $group);
            }
        }

        ActivityLog::record('update', 'settings', 'Updated application settings');

        return redirect()->route('settings.index')->with('success', 'Settings saved successfully.');
    }
}
