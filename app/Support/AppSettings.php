<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\QueryException;

class AppSettings
{
    public const DEFAULTS = [
        'store_name' => 'SembakoMart',
        'store_tagline' => '',
        'store_address' => '',
        'store_phone' => '',
        'receipt_footer' => 'Terima kasih sudah berbelanja.',
        'default_low_stock_threshold' => '10',
        'dashboard_table_per_page' => '20',
    ];

    private static ?array $settings = null;

    public static function all(): array
    {
        if (self::$settings !== null) {
            return self::$settings;
        }

        try {
            $stored = Setting::query()
                ->whereIn('key', array_keys(self::DEFAULTS))
                ->pluck('value', 'key')
                ->all();
        } catch (QueryException) {
            $stored = [];
        }

        return self::$settings = array_replace(self::DEFAULTS, $stored);
    }

    public static function flush(): void
    {
        self::$settings = null;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function int(string $key, int $default): int
    {
        return (int) self::get($key, $default);
    }

    public static function float(string $key, float $default): float
    {
        return (float) self::get($key, $default);
    }

    public static function tablePerPage(): int
    {
        return max(5, min(100, self::int('dashboard_table_per_page', 20)));
    }

    public static function dashboardTableLimit(): int
    {
        return self::tablePerPage();
    }

    public static function defaultLowStockThreshold(): float
    {
        return self::float('default_low_stock_threshold', 10);
    }

    public static function frontend(): array
    {
        return [
            'storeName' => self::get('store_name'),
            'storeTagline' => self::get('store_tagline'),
            'storeAddress' => self::get('store_address'),
            'storePhone' => self::get('store_phone'),
            'receiptFooter' => self::get('receipt_footer'),
            'defaultLowStockThreshold' => self::defaultLowStockThreshold(),
            'tablePerPage' => self::tablePerPage(),
        ];
    }
}
