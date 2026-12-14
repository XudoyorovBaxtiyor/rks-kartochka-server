<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class FoydalanuvchiCommand extends Command
{
    protected $signature = 'rks:foydalanuvchi {login} {--ism= : to\'liq ism} {--ochir : foydalanuvchini o\'chirish}';

    protected $description = "Mutaxassis foydalanuvchisini yaratish, parolini almashtirish yoki o'chirish";

    public function handle(): int
    {
        $login = (string) $this->argument('login');
        if ($this->option('ochir')) {
            $n = User::where('login', $login)->delete();
            $this->info($n ? "{$login} o'chirildi" : "{$login} topilmadi");

            return self::SUCCESS;
        }
        // yangilash.ps1 parolni savolsiz, muhit o'zgaruvchisi orqali beradi
        $p1 = $p2 = (string) getenv('RKS_YANGI_PAROL');
        if ($p1 === '') {
            $p1 = (string) $this->secret('Parol (kamida 8 belgi)');
            $p2 = (string) $this->secret('Parolni qayta kiriting');
        }
        if (strlen($p1) < 8 || $p1 !== $p2) {
            $this->error("Parollar mos emas yoki 8 belgidan qisqa");

            return self::FAILURE;
        }
        $u = User::firstOrNew(['login' => $login]);
        $u->name = (string) ($this->option('ism') ?: $u->name ?: $login);
        $u->password = $p1;
        $yangi = ! $u->exists;
        $u->save();
        $this->info($yangi ? "Foydalanuvchi yaratildi: {$login}" : "Parol yangilandi: {$login}");

        return self::SUCCESS;
    }
}
