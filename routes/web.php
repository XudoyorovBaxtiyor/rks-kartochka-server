<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChopController;
use App\Http\Controllers\FoydalanuvchiController;
use Illuminate\Support\Facades\Route;

// --- Ochiq qism: ko'rish va chop etish (login shart emas)
Route::get('/', [ChopController::class, 'index'])->name('chop');
Route::get('/royxat.json', [ChopController::class, 'royxat'])->name('royxat');
Route::get('/kartochka/svg', [ChopController::class, 'svg'])->name('kartochka.svg');
Route::get('/kartochka/chop', [ChopController::class, 'chop'])->name('kartochka.chop');

// --- Kirish
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// --- Mutaxassis: raqam qo'shish / olib tashlash (login kerak)
Route::middleware('auth')->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::post('/admin/qosh', [AdminController::class, 'qosh'])->name('admin.qosh');
    Route::post('/admin/holat', [AdminController::class, 'holat'])->name('admin.holat');
});

// --- Faqat admin: foydalanuvchilarga login va parol yaratish
Route::middleware(['auth', 'can:foydalanuvchilar'])->prefix('admin/foydalanuvchilar')->group(function () {
    Route::get('/', [FoydalanuvchiController::class, 'index'])->name('foydalanuvchilar');
    Route::post('/', [FoydalanuvchiController::class, 'qosh'])->name('foydalanuvchilar.qosh');
    Route::post('/{user}/parol', [FoydalanuvchiController::class, 'parol'])->name('foydalanuvchilar.parol');
    Route::post('/{user}/ochir', [FoydalanuvchiController::class, 'ochir'])->name('foydalanuvchilar.ochir');
});
