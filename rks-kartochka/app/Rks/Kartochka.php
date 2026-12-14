<?php

namespace App\Rks;

use InvalidArgumentException;

/**
 * RKS kartochkalari: raqam tekshiruvi, marker lug'ati va SVG chizish.
 * Freymvorkka bog'liq emas. Kamera tomonidagi kartochka_lib.py bilan bir xil natija beradi.
 *
 *   ekskavator - A4, oq qog'oz, ODDIY 4x4 marker (4 ta)
 *   sort       - A4, pastki qismi qora, TESKARI rangli 4x4 marker (4 ta)
 *   garaj      - A4 ning yarmi (yotiq), oynaning tepasiga yopishtiriladi, 5x5 marker (2 ta)
 */
final class Kartochka
{
    public const TURLAR = ['ekskavator', 'sort', 'garaj'];

    public const NOMLAR = ['ekskavator' => 'Ekskavator', 'sort' => 'Sort', 'garaj' => 'Garaj'];

    public const ID_MIN = 1;

    public const ID_MAX = ['ekskavator' => 249, 'sort' => 249, 'garaj' => 999];

    /** 4x4 da 124 - 70 ning ko'zgudagi aksi, hech kimga berilmaydi. */
    public const ID_TAQIQ = ['ekskavator' => [124], 'sort' => [124], 'garaj' => []];

    /** Kirill harflaridan lotinchaga - ko'rinishi bir xil bo'lganlari (25Е va 25E bitta ekskavator). */
    private const LOOK = [
        'А' => 'A', 'В' => 'B', 'Е' => 'E', 'К' => 'K', 'М' => 'M', 'Н' => 'H',
        'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'Х' => 'X', 'У' => 'Y',
    ];

    public static function turTekshir(string $tur): string
    {
        if (! in_array($tur, self::TURLAR, true)) {
            throw new InvalidArgumentException("Noma'lum tur: {$tur}");
        }

        return $tur;
    }

    /** "054" -> "54", "25е" -> "25E", "25г" -> "25Г". Noto'g'ri bo'lsa istisno. */
    public static function normalize(?string $raqam): string
    {
        $s = preg_replace('/[\s\-_.]/u', '', (string) $raqam);
        $s = strtr(mb_strtoupper($s, 'UTF-8'), self::LOOK);
        if (! preg_match('/^[0-9A-ZА-ЯЁЎҚҒҲ]{1,6}$/u', $s) || ! preg_match('/\d/', $s)) {
            throw new InvalidArgumentException(
                "Raqam 1-6 belgidan iborat bo'lishi kerak: raqamlar va (ixtiyoriy) harflar, masalan 54, 25E, 25Г"
            );
        }
        if (preg_match('/^0*(\d+)(.*)$/u', $s, $m)) {
            return $m[1].$m[2];
        }

        return $s;
    }

    /** Raqamlarni son bo'yicha tartiblash: 2, 11, 25E, 25Г, 100 ... */
    public static function taqqos(string $a, string $b): int
    {
        return self::kalit($a) <=> self::kalit($b);
    }

    private static function kalit(string $x): array
    {
        if (preg_match('/^(\d+)(.*)$/u', $x, $m)) {
            return [(int) $m[1], $m[2]];
        }

        return [1000000, $x];
    }

    public static function tartibla(array $raqamlar): array
    {
        usort($raqamlar, [self::class, 'taqqos']);

        return $raqamlar;
    }

    /** Eng katta ID ga qarab OpenCV lug'ati nomi (kichik lug'at kattasining boshlang'ich qismi). */
    public static function lugat(string $tur, int $maxId): string
    {
        if ($tur === 'garaj') {
            return $maxId < 100 ? 'DICT_5X5_100' : ($maxId < 250 ? 'DICT_5X5_250' : 'DICT_5X5_1000');
        }

        return $maxId < 50 ? 'DICT_4X4_50' : 'DICT_4X4_250';
    }

    /**
     * Yangi raqamga marker ID tanlash. $band - shu turda band ID lar (olib tashlanganlar ham!).
     * Sort uchun: sort N -> ID N (N < 50 va bo'sh bo'lsa).
     */
    public static function yangiId(string $tur, string $raqam, array $band): int
    {
        $band = array_flip(array_map('intval', $band));
        if ($tur === 'sort' && ctype_digit($raqam) && (int) $raqam >= self::ID_MIN && (int) $raqam < 50
            && ! isset($band[(int) $raqam])) {
            return (int) $raqam;
        }
        for ($i = self::ID_MIN; $i <= self::ID_MAX[$tur]; $i++) {
            if (! isset($band[$i]) && ! in_array($i, self::ID_TAQIQ[$tur], true)) {
                return $i;
            }
        }
        throw new InvalidArgumentException("Bo'sh marker ID qolmadi (".self::ID_MAX[$tur].' tadan ko\'p)');
    }

    // ------------------------------------------------------------------ chizish (SVG, mm)

    private static function f(float $v): string
    {
        return sprintf('%.2f', $v);
    }

    /** n=4 yoki 5 ta ma'lumot katagi + 1 katak chegara. $inv: teskari rang (oq kvadrat, qora naqsh). */
    private static function marker(float $x, float $y, float $size, int $mid, int $n, bool $inv): string
    {
        $bits = ($n === 4 ? Aruco::D4 : Aruco::D5)[$mid];
        $c = $size / ($n + 2);
        [$fg, $bg] = $inv ? ['#fff', '#000'] : ['#000', '#fff'];
        $out = '<rect x="'.self::f($x).'" y="'.self::f($y).'" width="'.self::f($size).'" height="'.self::f($size).'" fill="'.$fg.'"/>';
        for ($r = 0; $r < $n; $r++) {
            for ($k = 0; $k < $n; $k++) {
                if (($bits >> ($n * $n - 1 - ($r * $n + $k))) & 1) {
                    $out .= '<rect x="'.self::f($x + (1 + $k) * $c).'" y="'.self::f($y + (1 + $r) * $c).'" '
                        .'width="'.self::f($c + 0.05).'" height="'.self::f($c + 0.05).'" fill="'.$bg.'"/>';
                }
            }
        }

        return $out;
    }

    /** Arial Bold kengligi (shrift o'lchamiga nisbatan). */
    private static function kenglik(string $s): float
    {
        $w = 0.0;
        foreach (mb_str_split($s) as $ch) {
            $w += preg_match('/^\d$/u', $ch) ? 0.556 : 0.76;
        }

        return $w;
    }

    /** Raqamni [top, bottom] oralig'iga sig'diradi (mm). Juda keng bo'lsa ingichkalashtiriladi. */
    private static function matn(string $s, float $cx, float $top, float $bottom, float $maxw): string
    {
        $fs = ($bottom - $top) / 0.716;
        $tl = self::kenglik($s) * $fs > $maxw
            ? ' textLength="'.sprintf('%.1f', $maxw).'" lengthAdjust="spacingAndGlyphs"' : '';

        return '<text x="'.self::f($cx).'" y="'.self::f($bottom).'" font-size="'.self::f($fs).'" text-anchor="middle"'.$tl.' '
            .'font-family="Arial, Helvetica, sans-serif" font-weight="700">'.htmlspecialchars($s, ENT_QUOTES, 'UTF-8').'</text>';
    }

    /** A4 tik: ekskavator yoki sort. */
    public static function svgCard(string $tur, string $raqam, int $mid): array
    {
        $mk = 84.0;
        $c = 14.0;
        $xs = [14.0, 112.0];
        $ys = [99.0, 197.0];
        $inv = $tur === 'sort';
        $p = [];
        if ($inv) {
            $p[] = '<rect x="0" y="'.self::f($ys[0] - $c).'" width="210" height="'.self::f(297 - $ys[0] + $c).'" fill="#000"/>';
        }
        foreach ($ys as $y) {
            foreach ($xs as $x) {
                $p[] = self::marker($x, $y, $mk, $mid, 4, $inv);
            }
        }
        $p[] = self::matn($raqam, 105, 12, $ys[0] - $c - 8, 186);

        return $p;
    }

    /** A4 ning yarmi, yotiq (210 x 148.5): tepada raqam, pastda 2 ta 5x5 marker. */
    public static function svgGaraj(string $raqam, int $mid, float $y0): array
    {
        $s = 86.0;
        $c = $s / 7;
        $x0 = (210 - (2 * $s + $c)) / 2;
        $ym = $y0 + 148.5 - $c - 2 - $s;

        return [
            self::marker($x0, $ym, $s, $mid, 5, false),
            self::marker($x0 + $s + $c, $ym, $s, $mid, 5, false),
            self::matn($raqam, 105, $y0 + 8, $ym - $c - 1, 190),
        ];
    }

    /** Bitta kartochkaning ko'rinishi (oldindan ko'rish uchun). */
    public static function svgOne(string $tur, string $raqam, int $mid): string
    {
        if ($tur === 'garaj') {
            $p = self::svgGaraj($raqam, $mid, 0);
            $h = '148.5';
        } else {
            $p = self::svgCard($tur, $raqam, $mid);
            $h = '297';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 210 '.$h.'" width="210mm" height="'.$h.'mm" '
            .'shape-rendering="crispEdges"><rect width="210" height="'.$h.'" fill="#fff"/>'.implode('', $p).'</svg>';
    }

    /**
     * Chop etish sahifasi (to'liq HTML). $tanlov: ['ekskavator' => [raqam => marker], ...] tartiblangan.
     */
    public static function htmlPages(array $tanlov, int $n = 1): string
    {
        $n = max(1, min(50, $n));
        $pages = [];
        foreach (['ekskavator', 'sort'] as $tur) {
            foreach ($tanlov[$tur] ?? [] as $raqam => $mid) {
                $card = self::svgCard($tur, (string) $raqam, (int) $mid);
                for ($i = 0; $i < $n; $i++) {
                    $pages[] = $card;
                }
            }
        }
        $g = [];
        foreach ($tanlov['garaj'] ?? [] as $raqam => $mid) {
            for ($i = 0; $i < $n; $i++) {
                $g[] = [(string) $raqam, (int) $mid];
            }
        }
        for ($i = 0; $i < count($g); $i += 2) {   // bitta A4 ga 2 ta garaj tasmasi, o'rtasidan qirqiladi
            $p = self::svgGaraj($g[$i][0], $g[$i][1], 0);
            $p[] = '<line x1="0" y1="148.5" x2="210" y2="148.5" stroke="#999" stroke-width="0.3" stroke-dasharray="3 3"/>';
            if ($i + 1 < count($g)) {
                $p = array_merge($p, self::svgGaraj($g[$i + 1][0], $g[$i + 1][1], 148.5));
            }
            $pages[] = $p;
        }
        $body = '';
        foreach ($pages as $p) {
            $body .= '<div class="pg"><svg xmlns="http://www.w3.org/2000/svg" width="210mm" height="297mm" '
                .'viewBox="0 0 210 297" shape-rendering="crispEdges"><rect width="210" height="297" fill="#fff"/>'
                .implode('', $p).'</svg></div>';
        }
        $soni = count($pages);

        return <<<HTML
<!DOCTYPE html><html lang="uz"><head><meta charset="utf-8"><title>RKS kartochkalar</title>
<style>
@page { size: A4 portrait; margin: 0 }
html, body { margin: 0; padding: 0; background: #888 }
.pg { width: 210mm; height: 297mm; margin: 8mm auto; background: #fff; overflow: hidden; break-after: page }
.pg svg { display: block }
.bar { position: sticky; top: 0; background: #1f2430; color: #fff; padding: 10px 16px; font: 14px Arial; z-index: 2 }
.bar button { font: bold 15px Arial; padding: 6px 16px; margin-right: 12px; cursor: pointer }
@media print { html, body { background: #fff } .bar { display: none } .pg { margin: 0 }
  * { -webkit-print-color-adjust: exact; print-color-adjust: exact } }
</style></head><body>
<div class="bar"><button onclick="print()">Chop etish</button>
{$soni} varaq. Chop etish oynasida: qog'oz <b>A4</b>, masshtab <b>100%</b> ("Haqiqiy o'lcham"),
"Fon grafikasi / Background graphics" yoqilgan bo'lsin. Garaj tasmalari - varaqni chiziqdan qirqing.</div>
{$body}</body></html>
HTML;
    }
}
