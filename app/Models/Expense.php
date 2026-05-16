<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'company_id', 'category_id', 'user_id', 'description',
        'amount', 'date', 'reference', 'notes', 'attachment', 'payment_method',
    ];

    protected $casts = ['amount' => 'decimal:2', 'date' => 'date'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function category(): BelongsTo { return $this->belongsTo(ExpenseCategory::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
