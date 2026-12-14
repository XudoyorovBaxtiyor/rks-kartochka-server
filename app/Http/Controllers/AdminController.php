<?php

namespace App\Http\Controllers;

use App\Models\Raqam;
use App\Rks\Kartochka;
use App\Rks\RaqamXizmati;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/** Mutaxassis sahifasi: yangi ekskavator, sort, samosval qo'shish va holatini o'zgartirish. */
class AdminController extends Controller
{
    public function __construct(private RaqamXizmati $xizmat) {}

    public function index()
    {
        $rows = array_fill_keys(Kartochka::TURLAR, []);
        foreach (Raqam::all(['tur', 'raqam', 'marker', 'holat', 'ozgartirgan', 'updated_at']) as $r) {
            $rows[$r->tur][] = $r;
        }
        foreach ($rows as $t => $list) {
            usort($list, fn ($a, $b) => Kartochka::taqqos($a->raqam, $b->raqam));
            $rows[$t] = $list;
        }
        $jadval = $this->xizmat->jadval();

        return view('admin', ['rows' => $rows, 'lugat' => $jadval['lugat'], 'versiya' => $jadval['versiya']]);
    }

    public function qosh(Request $request)
    {
        $d = $request->validate([
            'tur' => ['required', Rule::in(Kartochka::TURLAR)],
            'raqam' => ['required', 'string', 'max:20'],
        ]);
        try {
            [$r, $nima] = $this->xizmat->qosh($d['tur'], $d['raqam'], $request->user()->login);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['raqam' => $e->getMessage()])->withInput();
        }

        return back()->with('status', Kartochka::NOMLAR[$r->tur]." {$r->raqam}: {$nima}, marker {$r->marker}.");
    }

    public function holat(Request $request)
    {
        $d = $request->validate([
            'tur' => ['required', Rule::in(Kartochka::TURLAR)],
            'holat' => ['required', Rule::in(Raqam::HOLATLAR)],
            'raqamlar' => ['required', 'array', 'min:1'],
            'raqamlar.*' => ['string', 'max:20'],
        ]);
        $n = $this->xizmat->holat($d['tur'], $d['raqamlar'], $d['holat'], $request->user()->login);
        $nomi = ['faol' => 'faol qilindi', 'zaxira' => 'zaxiraga olindi', 'olib' => 'olib tashlandi'][$d['holat']];

        return back()->with('status', Kartochka::NOMLAR[$d['tur']].": {$n} ta raqam {$nomi}. Marker ID lar o'zgarmadi.");
    }
}
