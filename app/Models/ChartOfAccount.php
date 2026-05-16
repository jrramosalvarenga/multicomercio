<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChartOfAccount extends Model
{
    protected $table = 'chart_of_accounts';
    protected $fillable = ['company_id', 'parent_id', 'code', 'name', 'type', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function parent(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(ChartOfAccount::class, 'parent_id'); }
    public function journalLines(): HasMany { return $this->hasMany(JournalEntryLine::class, 'account_id'); }
}
