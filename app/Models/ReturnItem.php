<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItem extends Model
{
    protected $table = 'return_items';

    protected $fillable = [
        'return_id', 'invoice_item_id', 'product_id', 'product_name',
        'quantity', 'unit_price', 'subtotal', 'reason',
    ];

    protected $casts = [
        'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2',
    ];

    public function invoiceReturn(): BelongsTo { return $this->belongsTo(InvoiceReturn::class, 'return_id'); }
    public function invoiceItem(): BelongsTo { return $this->belongsTo(InvoiceItem::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
