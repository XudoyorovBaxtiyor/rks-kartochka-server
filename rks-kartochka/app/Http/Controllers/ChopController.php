<?php

namespace App\Http\Controllers;

use App\Models\Raqam;
use App\Rks\Kartochka;
use App\Rks\RaqamXizmati;
use Illuminate\Http\Request;
use InvalidArgumentException;

/** Ochiq qism: ro'yxat, oldindan ko'rish va chop etish. Login talab qilinmaydi, hech narsa o'zgartirilmaydi. */
class ChopController extends Controller
{
    public function __construct(private RaqamXizmati $xizmat) {}

    public function index()
    {
        return view('chop');
    }

    public function royxat()
    {
        return response()->json($this->xizmat->royxat())->header('Cache-Control', 'no-store');
    }

    public function svg(Request $request)
    {
        $tur = (string) $request->query('tur');
        $raqam = (string) $request->query('raqam');
        $r = in_array($tur, Kartochka::TURLAR, true)
            ? Raqam::korinadi()->where('tur', $tur)->where('raqam', $raqam)->first() : null;
        if (! $r) {
            return response()->json(['error' => "{$tur} {$raqam} ro'yxatda yo'q"], 404);
        }

        return response(Kartochka::svgOne($tur, $r->raqam, $r->marker), 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function chop(Request $request)
    {
        $tanlov = [];
        try {
            foreach (Kartochka::TURLAR as $t) {
                $list = array_values(array_filter(array_map('trim', explode(',', (string) $request->query($t, '')))));
                $tanlov[$t] = $this->xizmat->tanlov($t, $list);
            }
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
        if (! array_filter($tanlov)) {
            return response()->json(['error' => 'Hech narsa tanlanmagan'], 400);
        }

        return response(Kartochka::htmlPages($tanlov, (int) $request->query('n', 1)), 200, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }
}
