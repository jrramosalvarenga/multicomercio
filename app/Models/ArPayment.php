<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArPayment extends Model
{
    protected $table = 'ar_payments';

    protected $fillable = [
        'account_receivable_id', 'user_id', 'amount',
        'payment_date', 'method', 'reference', 'notes',
    ];

    protected $casts = ['amount' => 'decimal:2', 'payment_date' => 'date'];

    public function accountReceivable(): BelongsTo
    {
        return $this->belongsTo(AccountReceivable::class, 'account_receivable_id');
    }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
