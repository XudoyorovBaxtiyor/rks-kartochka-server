<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class TokenCommand extends Command
{
    protected $signature = 'rks:token';

    protected $description = 'Kamera veb-ilovasi uchun yangi API token yaratish (.env dagi RKS_API_TOKEN ga yoziladi)';

    public function handle(): int
    {
        $token = Str::random(48);
        $env = base_path('.env');
        if (! is_file($env)) {
            $this->error('.env topilmadi');

            return self::FAILURE;
        }
        $txt = (string) file_get_contents($env);
        $txt = preg_match('/^RKS_API_TOKEN=.*$/m', $txt)
            ? preg_replace('/^RKS_API_TOKEN=.*$/m', 'RKS_API_TOKEN='.$token, $txt)
            : rtrim($txt)."\nRKS_API_TOKEN={$token}\n";
        file_put_contents($env, $txt);
        $this->info('Yangi token .env ga yozildi. Kamera veb-ilovasining config.json dagi "kartochka_token" ga shuni qo\'ying:');
        $this->line($token);
        $this->comment('config:cache ishlatilgan bo\'lsa: php artisan config:cache');

        return self::SUCCESS;
    }
}
