<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'product_id',
        'service_id',
        'employee_id',
        'description',
        'quantity',
        'unit_price',
        'unit_cost',
        'subtotal',
        'commission',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'commission' => 'decimal:2',
        ];
    }

    /**
     * Get the sale that owns the item.
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * The employee who performed this service.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isService(): bool
    {
        return $this->service_id !== null || ($this->product_id === null && $this->description !== null);
    }

    public function scopeLabor(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNotNull('service_id')
                ->orWhere(function (Builder $query): void {
                    $query->whereNull('product_id')->whereNotNull('description');
                });
        });
    }

    /**
     * Line name: the product, or the service as it was named when sold.
     */
    public function getNameAttribute(): string
    {
        return $this->product->name ?? $this->description ?? $this->service->name ?? 'Item no longer available';
    }

    /**
     * Get the product associated with the sale item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
