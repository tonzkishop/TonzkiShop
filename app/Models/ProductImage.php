<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'storage_path',
        'url',
        'alt_text',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function isStoredInDatabase(): bool
    {
        return str_starts_with($this->url, 'product-photos/');
    }

    public function getPublicUrlAttribute(): string
    {
        return $this->isStoredInDatabase()
            ? url($this->url)
            : asset('storage/'.$this->storage_path);
    }

    /**
     * Get the product that owns the image.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
