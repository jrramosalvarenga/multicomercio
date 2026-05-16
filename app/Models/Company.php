<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'name', 'ruc', 'address', 'phone', 'email', 'logo',
        'currency', 'currency_symbol', 'plan', 'is_active',
        'whatsapp', 'facebook', 'instagram', 'website',
        'invoice_footer', 'tax_rate', 'invoice_prefix',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function roles(): HasMany { return $this->hasMany(Role::class); }
    public function categories(): HasMany { return $this->hasMany(Category::class); }
    public function products(): HasMany { return $this->hasMany(Product::class); }
    public function customers(): HasMany { return $this->hasMany(Customer::class); }
    public function suppliers(): HasMany { return $this->hasMany(Supplier::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }
    public function expenseCategories(): HasMany { return $this->hasMany(ExpenseCategory::class); }
    public function accountsReceivable(): HasMany { return $this->hasMany(AccountReceivable::class); }
    public function posSessions(): HasMany { return $this->hasMany(PosSession::class); }
    public function chartOfAccounts(): HasMany { return $this->hasMany(ChartOfAccount::class); }
    public function returns(): HasMany { return $this->hasMany(InvoiceReturn::class); }
}
