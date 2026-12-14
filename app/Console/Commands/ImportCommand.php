<?php

namespace App\Console\Commands;

use App\Models\Raqam;
use App\Rks\Import;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportCommand extends Command
{
    protected $signature = 'rks:import
        {spravochnik : kamera kompyuteridagi spravochnik.json}
        {royxat? : rks_recorder\\kartochka_royxat.json (ixtiyoriy)}
        {--majburiy : jadval bo\'sh bo\'lmasa ham almashtirish}';

    protected $description = "Kamera kompyuteridagi spravochnik va kartochka ro'yxatidan raqam -> marker jadvalini yuklash";

    public function handle(): int
    {
        $sp = json_decode((string) @file_get_contents($this->argument('spravochnik')), true);
        if (! is_array($sp)) {
            $this->error("spravochnik.json o'qilmadi");

            return self::FAILURE;
        }
        $ry = null;
        if ($this->argument('royxat')) {
            $ry = json_decode((string) @file_get_contents($this->argument('royxat')), true);
            if (! is_array($ry)) {
                $this->error("kartochka_royxat.json o'qilmadi");

                return self::FAILURE;
            }
        }
        if (Raqam::count() > 0 && ! $this->option('majburiy')) {
            $this->error("Jadvalda allaqachon ma'lumot bor. Almashtirish uchun --majburiy qo'shing.");

            return self::FAILURE;
        }
        $rows = Import::fayllardan($sp, $ry);
        DB::transaction(function () use ($rows) {
            Raqam::query()->delete();
            foreach (array_chunk($rows, 200) as $ch) {
                $now = now();
                Raqam::insert(array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $ch));
            }
        });
        foreach (['ekskavator', 'sort', 'garaj'] as $t) {
            $c = collect($rows)->where('tur', $t)->countBy('holat')->all();
            $this->line(sprintf('%-11s faol %4d   zaxira %4d   olib %3d', $t, $c['faol'] ?? 0, $c['zaxira'] ?? 0, $c['olib'] ?? 0));
        }
        $this->info('Yuklandi: '.count($rows).' ta raqam.');

        return self::SUCCESS;
    }
}
