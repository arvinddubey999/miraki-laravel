<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array(strtoupper($this->role ?? ''), ['ADMIN', 'STAFF'], true);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->latest();
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }
}
