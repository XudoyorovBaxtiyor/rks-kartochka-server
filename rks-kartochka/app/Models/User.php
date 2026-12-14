<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** Mutaxassis (raqam qo'shish huquqi bor). php artisan rks:foydalanuvchi bilan yaratiladi. */
class User extends Authenticatable
{
    protected $fillable = ['name', 'login', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
