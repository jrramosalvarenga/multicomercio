<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductOffer extends Model
{
    protected $fillable = [
        'product_id', 'name', 'discount_type', 'discount_value',
        'start_date', 'end_date', 'is_active',
    ];

    protected $casts = [
        'start_date' => 'date', 'end_date' => 'date',
        'is_active' => 'boolean', 'discount_value' => 'decimal:2',
    ];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
