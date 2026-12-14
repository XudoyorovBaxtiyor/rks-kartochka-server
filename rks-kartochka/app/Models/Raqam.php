<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bitta kartochka raqami.
 *  tur    - ekskavator | sort | garaj
 *  raqam  - normallashtirilgan raqam (54, 25E, 25Г, 690)
 *  marker - ArUco ID. Bir marta beriladi va HECH QACHON o'zgarmaydi (bosilgan kartochkalar yaroqli qolishi uchun)
 *  holat  - faol   : haqiqiy, kamera spravochnikiga kiradi
 *           zaxira : oldindan yaratilgan, chop etish mumkin, spravochnikka hali kirmagan
 *           olib   : olib tashlangan (ro'yxatda ko'rinmaydi, lekin marker ID band qoladi)
 */
class Raqam extends Model
{
    protected $table = 'raqamlar';

    protected $fillable = ['tur', 'raqam', 'marker', 'holat', 'ozgartirgan'];

    protected function casts(): array
    {
        return ['marker' => 'integer'];
    }

    public const HOLATLAR = ['faol', 'zaxira', 'olib'];

    public function scopeKorinadi($q)
    {
        return $q->whereIn('holat', ['faol', 'zaxira']);
    }
}
