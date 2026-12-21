<?php

namespace App\Http\Controllers;

use App\Models\Graduate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class GraduateController extends Controller
{
    public function show(string $slug, Request $request)
    {
        abort_unless(in_array($slug, ['jela', 'lene'], true), 404);
        $graduate = Graduate::where('slug', $slug)->firstOrFail();

        return view('graduate', ['graduate' => $graduate, 'open' => $request->session()->get("graduate_access.$slug", false)]);
    }

    public function unlock(string $slug, Request $request)
    {
        abort_unless(in_array($slug, ['jela', 'lene'], true), 404);
        $graduate = Graduate::where('slug', $slug)->firstOrFail();
        $key = 'graduate|'.$slug.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['answer' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }$answer = preg_replace('/[^a-z0-9]/', '', Str::lower((string) $request->input('answer')));
        if (! Hash::check($answer, $graduate->answer_hash)) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['answer' => 'Hmm, belum tepat. Coba lagi ya.']);
        }$request->session()->put("graduate_access.$slug", true);
        RateLimiter::clear($key);

        return redirect()->route('graduate.show', $slug)
            ->with('graduate_open', true);
    }
}
