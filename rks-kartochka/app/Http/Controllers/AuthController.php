<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $d = $request->validate([
            'login' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
        ]);
        if (! Auth::attempt(['login' => $d['login'], 'password' => $d['password']], $request->boolean('eslab'))) {
            return back()->withErrors(['login' => "Login yoki parol noto'g'ri"])->onlyInput('login');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('admin'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('chop');
    }
}
