<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raqamlar', function (Blueprint $table) {
            $table->id();
            $table->string('tur', 12);                       // ekskavator | sort | garaj
            $table->string('raqam', 12);                     // 54, 25E, 25Г, 690
            $table->unsignedSmallInteger('marker');          // ArUco ID - o'zgarmaydi
            $table->string('holat', 8)->default('faol');     // faol | zaxira | olib
            $table->string('ozgartirgan', 64)->nullable();   // oxirgi o'zgartirgan foydalanuvchi
            $table->timestamps();
            $table->unique(['tur', 'raqam']);
            $table->unique(['tur', 'marker']);
            $table->index(['tur', 'holat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raqamlar');
    }
};
