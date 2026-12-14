<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Rks\RaqamXizmati;

/** Kamera veb-ilovasi (rks_recorder) uchun. */
class JadvalController extends Controller
{
    public function ping()
    {
        return response()->json(['ok' => true, 'vaqt' => now()->format('Y-m-d H:i:s')]);
    }

    public function jadval(RaqamXizmati $xizmat)
    {
        return response()->json($xizmat->jadval());
    }
}
