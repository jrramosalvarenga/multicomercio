<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountReceivable extends Model
{
    protected $table = 'accounts_receivable';

    protected $fillable = [
        'company_id', 'customer_id', 'invoice_id',
        'total_amount', 'paid_amount', 'balance', 'due_date', 'status',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2', 'paid_amount' => 'decimal:2',
        'balance' => 'decimal:2', 'due_date' => 'date',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function payments(): HasMany { return $this->hasMany(ArPayment::class, 'account_receivable_id'); }

    public function updateBalance(): void
    {
        $paid = $this->payments()->sum('amount');
        $this->paid_amount = $paid;
        $this->balance = $this->total_amount - $paid;
        $this->status = match(true) {
            $this->balance <= 0 => 'paid',
            $paid > 0 => 'partial',
            now()->toDate() > $this->due_date => 'overdue',
            default => 'pending',
        };
        $this->save();
    }
}
