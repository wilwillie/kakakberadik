<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Post;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'posts' => Post::with(['member', 'comments', 'rootComments.member', 'rootComments.replies.member'])
                ->latest()
                ->take(12)
                ->get(),
            'members' => Member::with('facts')->orderBy('id')->get(),
            'validNicknames' => Member::pluck('nickname')->map(fn ($value) => strtolower($value))->all(),
        ]);
    }

    public function profile(string $nickname)
    {
        $member = Member::with(['facts', 'posts.comments', 'posts.rootComments.member', 'posts.rootComments.replies.member'])
            ->where('nickname', strtolower($nickname))
            ->firstOrFail();

        $validNicknames = Member::pluck('nickname')->map(fn ($value) => strtolower($value))->all();
        return view('profile', compact('member', 'validNicknames'));
    }

    public function post(Post $post)
    {
        $post->load(['member', 'comments', 'rootComments.member', 'rootComments.replies.member']);
        $member = Member::with(['posts.comments', 'posts.rootComments.member', 'posts.rootComments.replies.member'])
            ->whereKey($post->member_id)
            ->firstOrFail();

        $validNicknames = Member::pluck('nickname')->map(fn ($value) => strtolower($value))->all();
        return view('post', compact('post', 'member', 'validNicknames'));
    }
}
