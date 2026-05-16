<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosTransaction extends Model
{
    protected $table = 'pos_transactions';

    protected $fillable = [
        'pos_session_id', 'invoice_id', 'total',
        'paid_amount', 'change_given', 'payment_method',
    ];

    protected $casts = [
        'total' => 'decimal:2', 'paid_amount' => 'decimal:2', 'change_given' => 'decimal:2',
    ];

    public function session(): BelongsTo { return $this->belongsTo(PosSession::class, 'pos_session_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
}
