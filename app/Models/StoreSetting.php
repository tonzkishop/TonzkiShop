<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'store_name',
        'business_email',
        'address',
        'currency',
        'tax_rate',
        'timezone',
        'low_stock_alerts',
        'weekly_sales_summary',
        'auto_archive_orders',
    ];

    protected function casts(): array
    {
        return [
            'low_stock_alerts' => 'boolean',
            'weekly_sales_summary' => 'boolean',
            'auto_archive_orders' => 'boolean',
            'tax_rate' => 'decimal:4',
        ];
    }

    /**
     * Get the store settings singleton.
     */
    public static function getSettings()
    {
        return self::firstOrCreate(
            ['id' => 1],
            [
                'store_name' => 'Tonzki MC Shop',
                'currency' => 'USD',
                'timezone' => 'UTC',
            ]
        );
    }
}
