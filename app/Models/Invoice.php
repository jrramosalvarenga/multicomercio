<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    protected $fillable = [
        'company_id', 'customer_id', 'user_id', 'invoice_number', 'type',
        'status', 'subtotal', 'tax_amount', 'discount_amount', 'total',
        'paid_amount', 'balance', 'issue_date', 'due_date', 'notes', 'from_pos',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2', 'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2', 'total' => 'decimal:2',
        'paid_amount' => 'decimal:2', 'balance' => 'decimal:2',
        'issue_date' => 'date', 'due_date' => 'date', 'from_pos' => 'boolean',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function returns(): HasMany { return $this->hasMany(InvoiceReturn::class); }
    public function accountReceivable(): HasOne { return $this->hasOne(AccountReceivable::class); }
    public function posTransaction(): HasOne { return $this->hasOne(PosTransaction::class); }

    public function isPaid(): bool { return $this->status === 'paid'; }
    public function isCancelled(): bool { return $this->status === 'cancelled'; }
    public function isCredit(): bool { return $this->type === 'credit'; }

    public function updateBalances(): void
    {
        $paid = $this->payments()->sum('amount');
        $this->paid_amount = $paid;
        $this->balance = $this->total - $paid;
        $this->status = match(true) {
            $this->balance <= 0 => 'paid',
            $paid > 0 => 'partial',
            $this->due_date && $this->due_date->isPast() => 'overdue',
            default => $this->status === 'draft' ? 'draft' : 'issued',
        };
        $this->save();
    }
}
