<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Post $post)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:500'],
        ]);

        $comment = $post->comments()->create([
            'member_id' => auth()->id(),
            'body' => $data['body'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'comment' => [
                    'nickname' => auth()->user()->nickname,
                    'avatar' => auth()->user()->photo_path
                        ? \Storage::disk('media')->url(auth()->user()->photo_path)
                        : null,
                    'initials' => collect(explode(' ', auth()->user()->full_name))
                        ->map(fn ($word) => substr($word, 0, 1))
                        ->take(2)
                        ->join(''),
                    'body' => $comment->body,
                    'created_at' => $comment->created_at->toIso8601String(),
                ],
            ]);
        }

        return back()->with('success', 'Komentar berhasil ditambahkan.');
    }
}
