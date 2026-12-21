<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->merge(['nickname' => strtolower(trim((string) $request->input('nickname')))]);
        $request->validate(['nickname' => ['required', 'string', 'max:40'], 'password' => ['required', 'string']], ['nickname.required' => 'Nama panggilan wajib diisi.', 'password.required' => 'Password wajib diisi.']);
        $key = Str::transliterate($request->nickname).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['nickname' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.'])->onlyInput('nickname');
        }if (! Auth::attempt(['nickname' => $request->nickname, 'password' => $request->password], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['nickname' => 'Nama panggilan atau password salah.'])->onlyInput('nickname');
        }RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
