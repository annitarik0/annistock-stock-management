<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    public const DEFAULT_MIN_STOCK = 10;

    /** Highest stock level for one product (keeps the integer column far from overflow). */
    public const MAX_QUANTITY = 1000000;

    /** Highest price the decimal(8,2) column can hold. */
    public const MAX_PRICE = 999999.99;

    protected $fillable = ['name', 'price', 'category_id', 'quantity', 'min_stock', 'image', 'description'];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'min_stock' => 'integer',
    ];

    protected $attributes = [
        'min_stock' => self::DEFAULT_MIN_STOCK,
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getFormattedPriceAttribute(): string
    {
        return '$' . number_format((float) $this->price, 2);
    }

    /**
     * The single low-stock rule: in stock, but below the product's own minimum.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0)->whereColumn('quantity', '<', 'min_stock');
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('quantity', '<=', 0);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0);
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->quantity > 0 && $this->quantity < $this->min_stock;
    }

    /** One of: out, low, ok. */
    public function getStockStatusAttribute(): string
    {
        return $this->isOutOfStock() ? 'out' : ($this->isLowStock() ? 'low' : 'ok');
    }

    /**
     * Null when there is no image or the uploaded file is gone (the free host
     * wipes its disk on restart), so views show the placeholder instead.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'storage/')
            && ! Storage::disk('public')->exists(substr($this->image, strlen('storage/')))) {
            return null;
        }

        return asset($this->image);
    }
}
