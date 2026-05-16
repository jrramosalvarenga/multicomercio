<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosSession extends Model
{
    protected $table = 'pos_sessions';

    protected $fillable = [
        'company_id', 'user_id', 'opening_amount', 'closing_amount',
        'expected_amount', 'difference', 'status', 'opened_at', 'closed_at', 'notes',
    ];

    protected $casts = [
        'opening_amount' => 'decimal:2', 'closing_amount' => 'decimal:2',
        'expected_amount' => 'decimal:2', 'difference' => 'decimal:2',
        'opened_at' => 'datetime', 'closed_at' => 'datetime',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function transactions(): HasMany { return $this->hasMany(PosTransaction::class); }

    public function getTotalSalesAttribute(): float
    {
        return (float) $this->transactions()->sum('total');
    }
}
