<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** Mutaxassis (raqam qo'shish huquqi bor). php artisan rks:foydalanuvchi bilan yaratiladi. */
class User extends Authenticatable
{
    protected $fillable = ['name', 'login', 'password'];

    protected $hidden = ['password', 'remember_token'];

    /** Foydalanuvchilarni faqat shu login boshqaradi. */
    public const ADMIN = 'admin';

    public function isAdmin(): bool
    {
        return $this->login === self::ADMIN;
    }

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
