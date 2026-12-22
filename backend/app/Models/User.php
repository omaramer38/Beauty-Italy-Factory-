<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLES = [
        'Admin',
        'Procurement Specialist',
        'Warehouse Operator',
        'R&D Chemist',
        'Shopfloor Operator',
        'QC Lab Analyst',
        'QA Manager',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'title',
        'initials',
        'department',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function hasAnyRole(array $roles): bool
    {
        if ($this->role === 'Admin') {
            return true;
        }

        return in_array($this->role, $roles, true);
    }
}
