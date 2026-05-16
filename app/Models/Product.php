<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'company_id', 'category_id', 'name', 'description', 'sku',
        'barcode', 'price', 'cost', 'stock', 'min_stock', 'unit',
        'tax_rate', 'track_inventory', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2', 'cost' => 'decimal:2',
        'stock' => 'decimal:3', 'min_stock' => 'decimal:3',
        'tax_rate' => 'decimal:2', 'track_inventory' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function images(): HasMany { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
    public function primaryImage() { return $this->hasOne(ProductImage::class)->where('is_primary', true); }
    public function offers(): HasMany { return $this->hasMany(ProductOffer::class); }
    public function inventoryMovements(): HasMany { return $this->hasMany(InventoryMovement::class); }
    public function invoiceItems(): HasMany { return $this->hasMany(InvoiceItem::class); }

    public function getActiveOfferAttribute()
    {
        $today = now()->toDateString();
        return $this->offers()
            ->where('is_active', true)
            ->where(fn($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $today))
            ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today))
            ->first();
    }

    public function getFinalPriceAttribute(): float
    {
        $offer = $this->active_offer;
        if (!$offer) return (float) $this->price;
        if ($offer->discount_type === 'percentage') {
            return (float) $this->price * (1 - $offer->discount_value / 100);
        }
        return max(0, (float) $this->price - (float) $offer->discount_value);
    }

    public function isLowStock(): bool
    {
        return $this->track_inventory && $this->stock <= $this->min_stock;
    }
}
