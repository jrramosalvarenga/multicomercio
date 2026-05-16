<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'company_id', 'name', 'email', 'password',
        'is_super_admin', 'is_active', 'phone',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    public function hasPermission(string $module, string $action): bool
    {
        if ($this->is_super_admin) return true;
        return $this->roles->flatMap->permissions
            ->where('module', $module)
            ->where('action', $action)
            ->isNotEmpty();
    }

    public function hasRole(string $name): bool
    {
        return $this->roles->where('name', $name)->isNotEmpty();
    }

    public function isAdminOfCompany(): bool
    {
        return $this->is_super_admin || $this->roles->where('is_admin', true)->isNotEmpty();
    }
}
