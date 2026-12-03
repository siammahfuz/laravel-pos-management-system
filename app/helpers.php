<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(): string
    {
        return (string) setting('currency_symbol', '৳');
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) $amount, 2);
        $position = setting('currency_position', 'before');

        if (! $withSymbol) {
            return $formatted;
        }

        return $position === 'after'
            ? $formatted.' '.currency_symbol()
            : currency_symbol().$formatted;
    }
}

if (! function_exists('compact_money')) {
    function compact_money(float|int|string|null $amount): string
    {
        $value = (float) $amount;

        if (abs($value) >= 1000000) {
            return currency_symbol().number_format($value / 1000000, 1).'M';
        }

        if (abs($value) >= 1000) {
            return currency_symbol().number_format($value / 1000, 1).'K';
        }

        return money($value);
    }
}

if (! function_exists('date_format_setting')) {
    function date_format_setting(): string
    {
        return (string) setting('date_format', 'd M Y');
    }
}
