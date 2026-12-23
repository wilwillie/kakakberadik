<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Post;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'posts' => Post::with(['member', 'comments.member'])
                ->latest()
                ->take(12)
                ->get(),
            'members' => Member::with('facts')->orderBy('id')->get(),
        ]);
    }

    public function profile(string $nickname)
    {
        $member = Member::with(['facts', 'posts.comments.member'])
            ->where('nickname', strtolower($nickname))
            ->firstOrFail();

        return view('profile', compact('member'));
    }

    public function post(Post $post)
    {
        $post->load(['member', 'comments.member']);
        $member = Member::with(['posts.comments.member'])
            ->whereKey($post->member_id)
            ->firstOrFail();

        return view('post', compact('post', 'member'));
    }
}
