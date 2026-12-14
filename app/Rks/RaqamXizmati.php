<?php

namespace App\Rks;

use App\Models\Raqam;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Raqamlarni qo'shish, holatini o'zgartirish va kamera uchun jadval tayyorlash. */
class RaqamXizmati
{
    /**
     * Mutaxassis qo'shadi: yangi bo'lsa marker beriladi, zaxira/olib bo'lsa "faol" qilinadi (marker o'zgarmaydi).
     * @return array{0: Raqam, 1: string} [yozuv, nima bo'ldi]
     */
    public function qosh(string $tur, string $raqam, ?string $kim = null): array
    {
        $tur = Kartochka::turTekshir($tur);
        $raqam = Kartochka::normalize($raqam);

        return DB::transaction(function () use ($tur, $raqam, $kim) {
            $bor = Raqam::where('tur', $tur)->where('raqam', $raqam)->lockForUpdate()->first();
            if ($bor) {
                if ($bor->holat === 'faol') {
                    return [$bor, 'avvaldan bor'];
                }
                $eski = $bor->holat;
                $bor->update(['holat' => 'faol', 'ozgartirgan' => $kim]);

                return [$bor, $eski === 'zaxira' ? 'zaxiradan faol qilindi' : 'qayta tiklandi'];
            }
            $band = Raqam::where('tur', $tur)->lockForUpdate()->pluck('marker')->all();
            $yozuv = Raqam::create([
                'tur' => $tur, 'raqam' => $raqam, 'holat' => 'faol', 'ozgartirgan' => $kim,
                'marker' => Kartochka::yangiId($tur, $raqam, $band),
            ]);

            return [$yozuv, "qo'shildi"];
        });
    }

    /** holat: faol | zaxira | olib. Marker hech qachon o'zgarmaydi. */
    public function holat(string $tur, array $raqamlar, string $holat, ?string $kim = null): int
    {
        $tur = Kartochka::turTekshir($tur);
        if (! in_array($holat, Raqam::HOLATLAR, true)) {
            throw new InvalidArgumentException("Noma'lum holat: {$holat}");
        }

        return Raqam::where('tur', $tur)->whereIn('raqam', array_map('strval', $raqamlar))
            ->update(['holat' => $holat, 'ozgartirgan' => $kim, 'updated_at' => now()]);
    }

    /** Ko'rinadigan (faol+zaxira) raqamlar: ['ekskavator' => [['raqam'=>..,'marker'=>..,'zaxira'=>bool], ...], ...] */
    public function royxat(): array
    {
        $out = array_fill_keys(Kartochka::TURLAR, []);
        foreach (Raqam::korinadi()->get(['tur', 'raqam', 'marker', 'holat']) as $r) {
            $out[$r->tur][] = ['raqam' => $r->raqam, 'marker' => $r->marker, 'zaxira' => $r->holat === 'zaxira'];
        }
        foreach ($out as $t => $rows) {
            usort($rows, fn ($a, $b) => Kartochka::taqqos($a['raqam'], $b['raqam']));
            $out[$t] = $rows;
        }

        return $out;
    }

    /** Kamera veb-ilovasi uchun to'liq jadval (olib tashlanganlar ham - ularning ID si band). */
    public function jadval(): array
    {
        $raqamlar = array_fill_keys(Kartochka::TURLAR, []);
        $max = array_fill_keys(Kartochka::TURLAR, 0);
        $hash = hash_init('sha256');
        foreach (Raqam::orderBy('tur')->orderBy('marker')->get(['tur', 'raqam', 'marker', 'holat']) as $r) {
            $raqamlar[$r->tur][] = ['raqam' => $r->raqam, 'marker' => $r->marker, 'holat' => $r->holat];
            $max[$r->tur] = max($max[$r->tur], $r->marker);
            hash_update($hash, "{$r->tur}|{$r->raqam}|{$r->marker}|{$r->holat}\n");
        }
        $lugat = [];
        foreach (Kartochka::TURLAR as $t) {
            $lugat[$t] = Kartochka::lugat($t, $max[$t]);
        }

        return [
            'versiya' => substr(hash_final($hash), 0, 16),
            'vaqt' => now()->format('Y-m-d H:i:s'),
            'lugat' => $lugat,
            'raqamlar' => $raqamlar,
        ];
    }

    /** Tanlangan raqamlar -> [raqam => marker] (faqat ko'rinadiganlar). Yo'q bo'lsa istisno. */
    public function tanlov(string $tur, array $raqamlar): array
    {
        if (! $raqamlar) {
            return [];
        }
        $bor = Raqam::korinadi()->where('tur', $tur)->whereIn('raqam', $raqamlar)->pluck('marker', 'raqam')->all();
        $out = [];
        foreach ($raqamlar as $r) {
            if (! isset($bor[$r])) {
                throw new InvalidArgumentException("{$tur} {$r} ro'yxatda yo'q");
            }
            $out[$r] = (int) $bor[$r];
        }

        return $out;
    }
}
