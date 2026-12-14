<?php

namespace Database\Seeders;

use App\Models\Raqam;
use Illuminate\Database\Seeder;

/** database/data/boshlangich.json - kamera kompyuteridagi joriy jadval (marker ID lar saqlangan). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Raqam::count() > 0) {
            $this->command?->warn("raqamlar jadvali bo'sh emas - boshlang'ich ma'lumot yuklanmadi");

            return;
        }
        $f = database_path('data/boshlangich.json');
        $rows = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (! is_array($rows)) {
            $this->command?->warn('database/data/boshlangich.json topilmadi');

            return;
        }
        $now = now();
        foreach (array_chunk($rows, 200) as $ch) {
            Raqam::insert(array_map(fn ($r) => [
                'tur' => $r['tur'], 'raqam' => (string) $r['raqam'], 'marker' => (int) $r['marker'],
                'holat' => $r['holat'], 'created_at' => $now, 'updated_at' => $now,
            ], $ch));
        }
        $this->command?->info('Boshlang\'ich jadval yuklandi: '.count($rows).' ta raqam');
    }
}
