<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use HasFactory;

    public const TYPE_STOCK_IN = 'STOCK_IN';

    public const TYPE_STOCK_OUT = 'STOCK_OUT';

    /** @var list<string> */
    public const STOCK_IN_REASONS = [
        'Supplier delivery',
        'Inventory recount',
        'Returned to shelf',
        'Initial stock correction',
    ];

    /** @var list<string> */
    public const STOCK_OUT_REASONS = [
        'Damaged or defective',
        'Lost or missing',
        'Inventory recount',
        'Shop or internal use',
        'Returned to supplier',
    ];

    protected $fillable = [
        'product_id',
        'type',
        'quantity',
        'previous_quantity',
        'new_quantity',
        'reason',
        'reference_type',
        'reference_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'previous_quantity' => 'integer',
            'new_quantity' => 'integer',
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_STOCK_IN => 'Stock in',
            self::TYPE_STOCK_OUT => 'Stock out',
            'RESTOCK' => 'Restock',
            'ADJUSTMENT' => 'Adjustment',
            'SALE' => 'Sale',
            'RETURN' => 'Return',
            'EXCHANGE' => 'Exchange',
            'SALE_DELETION' => 'Sale deleted',
            'SALE_RESTORATION' => 'Sale restored',
            default => ucfirst(strtolower(str_replace('_', ' ', (string) $this->type))),
        };
    }

    /**
     * Get the product that was moved.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user who created the movement.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
