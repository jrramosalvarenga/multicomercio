<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    protected $fillable = ['company_id', 'user_id', 'date', 'description', 'reference', 'status'];
    protected $casts = ['date' => 'date'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function lines(): HasMany { return $this->hasMany(JournalEntryLine::class); }

    public function isBalanced(): bool
    {
        return $this->lines()->sum('debit') === $this->lines()->sum('credit');
    }
}
