<?php

namespace App\Rks;

use InvalidArgumentException;

/**
 * Kamera kompyuteridagi spravochnik.json + kartochka_royxat.json dan boshlang'ich jadval.
 * Marker ID lar AYNAN saqlanadi (bosilgan kartochkalar yaroqli qolishi uchun).
 */
final class Import
{
    /** @return list<array{tur:string,raqam:string,marker:int,holat:string}> */
    public static function fayllardan(array $sprav, ?array $royxat): array
    {
        $mk = array_fill_keys(Kartochka::TURLAR, []);
        foreach (($sprav['marker_jadval'] ?? []) as $t => $tab) {
            if (isset($mk[$t]) && is_array($tab)) {
                foreach ($tab as $r => $id) {
                    $mk[$t][(string) $r] = (int) $id;
                }
            }
        }
        foreach (['ekskavator', 'garaj'] as $t) {
            foreach (($sprav[$t] ?? []) as $row) {
                if (isset($row['marker']) && is_numeric($row['marker'])) {
                    $mk[$t][(string) $row[$t]] ??= (int) $row['marker'];
                }
            }
        }
        foreach (($sprav['sort']['markerlar'] ?? []) as $r => $id) {
            $mk['sort'][(string) $r] ??= (int) $id;
        }

        $haqiqiy = [
            'ekskavator' => array_map(fn ($r) => (string) $r['ekskavator'], $sprav['ekskavator'] ?? []),
            'garaj' => array_map(fn ($r) => (string) $r['garaj'], $sprav['garaj'] ?? []),
            'sort' => array_map('strval', $sprav['sort']['ruxsat_etilgan'] ?? []),
        ];
        if ($royxat !== null) {
            $lists = [
                'ekskavator' => array_map('strval', $royxat['ekskavatorlar'] ?? []),
                'sort' => array_map('strval', $royxat['sortlar'] ?? []),
                'garaj' => array_map('strval', $royxat['garajlar'] ?? $haqiqiy['garaj']),
            ];
            $zaxira = array_map(fn ($v) => array_map('strval', (array) $v), $royxat['oldindan'] ?? []);
        } else {
            $lists = $haqiqiy;
            $zaxira = [];
        }

        $out = [];
        foreach (Kartochka::TURLAR as $t) {
            $royxatda = array_flip($lists[$t]);
            $zx = array_flip($zaxira[$t] ?? []);
            $hammasi = array_values(array_unique(array_map('strval', array_merge(array_keys($mk[$t]), $lists[$t]))));
            $band = array_values($mk[$t]);
            if (count($band) !== count(array_unique($band))) {
                throw new InvalidArgumentException("{$t}: bir xil marker ID ikki raqamda - fayllarni tekshiring");
            }
            foreach (Kartochka::tartibla($hammasi) as $r) {
                if (isset($mk[$t][$r])) {
                    $id = $mk[$t][$r];
                } else {
                    $id = Kartochka::yangiId($t, $r, $band);
                    $band[] = $id;
                }
                $holat = ! isset($royxatda[$r]) ? 'olib' : (isset($zx[$r]) ? 'zaxira' : 'faol');
                $out[] = ['tur' => $t, 'raqam' => $r, 'marker' => $id, 'holat' => $holat];
            }
        }

        return $out;
    }
}
