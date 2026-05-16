<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'company_id', 'name', 'document_type', 'document_number',
        'phone', 'email', 'address', 'credit_limit', 'payment_type', 'is_active',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2', 'is_active' => 'boolean',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function accountsReceivable(): HasMany { return $this->hasMany(AccountReceivable::class); }

    public function getTotalDebtAttribute(): float
    {
        return (float) $this->accountsReceivable()->where('status', '!=', 'paid')->sum('balance');
    }
}
