<?php

namespace App\Models;

use App\Support\ShopDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number',
        'type',
        'customer_name',
        'customer_phone',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total',
        'status',
        'return_reason',
        'purchase_date',
        'created_by',
    ];

    public const RETURN_REASONS = [
        'defect' => 'Defect',
        'warranty' => 'Warranty',
        'change_of_mind' => 'Change of mind',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax_rate' => 'decimal:4',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'purchase_date' => 'date',
        ];
    }

    /**
     * Only real sales count as orders; returns and exchanges adjust revenue but aren't new orders.
     */
    public function scopeOrders(Builder $query): Builder
    {
        return $query->where('type', 'sale');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where('created_by', $user->id);
    }

    public function scopeForShopDates(Builder $query, mixed $from, mixed $to): Builder
    {
        if ($start = ShopDate::parse($from)) {
            $query->where($query->qualifyColumn('created_at'), '>=', $start->utc());
        }
        if ($end = ShopDate::parse($to)) {
            $query->where($query->qualifyColumn('created_at'), '<', $end->addDay()->utc());
        }

        return $query;
    }

    public function isReturnOrExchange(): bool
    {
        return in_array($this->type, ['return', 'exchange'], true);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'return' => 'Return',
            'exchange' => 'Exchange',
            default => 'Sale',
        };
    }

    public function getDisplayStatusAttribute(): string
    {
        return match (true) {
            $this->status !== 'completed' => $this->status,
            $this->type === 'return' => 'returned',
            $this->type === 'exchange' => 'exchanged',
            default => $this->status,
        };
    }

    public function getReturnReasonLabelAttribute(): ?string
    {
        return self::RETURN_REASONS[$this->return_reason] ?? null;
    }

    /**
     * Customer name for display; sales without a name were walk-ins.
     */
    public function getCustomerLabelAttribute(): string
    {
        return $this->customer_name ?: 'Walk-in customer';
    }

    /**
     * Get the user that created the sale.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the items for the sale.
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
