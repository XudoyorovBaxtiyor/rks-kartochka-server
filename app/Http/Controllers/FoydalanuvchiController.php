<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Faqat admin: mutaxassislarga login va parol yaratish, parolini almashtirish, o'chirish. */
class FoydalanuvchiController extends Controller
{
    private const PAROL = ['required', 'string', 'min:8', 'max:72'];

    private const XABARLAR = [
        'required' => "Barcha maydonlarni to'ldiring",
        'max' => 'Kiritilgan qiymat juda uzun',
        'login.regex' => 'Loginda faqat kichik lotin harflari, raqam, nuqta, chiziqcha va pastki chiziq mumkin',
        'login.unique' => 'Bu login band, boshqasini tanlang',
        'password.min' => "Parol kamida 8 belgi bo'lsin",
    ];

    public function index()
    {
        return view('foydalanuvchilar', ['users' => User::orderBy('login')->get()]);
    }

    public function qosh(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:64', 'regex:/\A[a-z0-9._-]+\z/', 'unique:users,login'],
            'password' => self::PAROL,
        ], self::XABARLAR);
        $u = User::create($d);

        return back()->with('status', "Foydalanuvchi yaratildi: {$u->login}");
    }

    public function parol(Request $request, User $user)
    {
        $d = $request->validate(['password' => self::PAROL], self::XABARLAR);
        $user->password = $d['password'];
        $user->setRememberToken(Str::random(60)); // "Eslab qolish" bilan kirganlar ham chiqib ketsin
        $user->save();

        return back()->with('status', "Parol almashtirildi: {$user->login}");
    }

    public function ochir(User $user)
    {
        if ($user->isAdmin()) {
            return back()->withErrors(['login' => "Admin foydalanuvchisini o'chirib bo'lmaydi"]);
        }
        $user->delete();

        return back()->with('status', "Foydalanuvchi o'chirildi: {$user->login}");
    }
}
