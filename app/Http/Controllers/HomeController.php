<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Post;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', ['posts' => Post::with('member')->latest()->take(config('kakakberadik.latest_posts', 9))->get(), 'members' => Member::with('facts')->orderBy('id')->get()]);
    }

    public function profile(string $nickname)
    {
        $member = Member::with(['facts', 'posts'])->where('nickname', strtolower($nickname))->firstOrFail();

        return view('profile', compact('member'));
    }
}
