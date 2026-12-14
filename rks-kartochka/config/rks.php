<?php

return [
    // Kamera veb-ilovasi /api/v1/jadval ga shu token bilan murojaat qiladi. Bo'sh bo'lsa API yopiq.
    'api_token' => env('RKS_API_TOKEN', ''),

    // Server vaqt mintaqasi (yozuvlar vaqti uchun)
    'timezone' => env('RKS_TIMEZONE', 'Asia/Tashkent'),
];
