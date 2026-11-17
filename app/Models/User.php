<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'region_id',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function technician(): HasOne
    {
        return $this->hasOne(Technician::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function initials(): string
    {
        return collect(explode(' ', (string) $this->name))
            ->filter()
            ->map(fn (string $segment) => strtoupper(substr($segment, 0, 1)))
            ->take(2)
            ->join('');
    }
}
