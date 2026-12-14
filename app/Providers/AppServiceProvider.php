<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $tz = (string) config('rks.timezone', 'Asia/Tashkent');
        config(['app.timezone' => $tz]);
        date_default_timezone_set($tz);
    }

    public function boot(): void
    {
        Gate::define('foydalanuvchilar', fn (User $u) => $u->isAdmin());
    }
}
