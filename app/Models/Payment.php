<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'invoice_id', 'user_id', 'amount', 'method',
        'reference', 'payment_date', 'notes',
    ];

    protected $casts = ['amount' => 'decimal:2', 'payment_date' => 'date'];

    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
