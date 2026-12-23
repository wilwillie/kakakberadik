<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Post $post)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:500'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $parent = null;
        if (!empty($data['parent_id'])) {
            $target = Comment::where('post_id', $post->id)->findOrFail($data['parent_id']);
            $parent = $target->parent_id ? Comment::findOrFail($target->parent_id) : $target;
        }

        $comment = $post->comments()->create([
            'member_id' => auth()->id(),
            'parent_id' => $parent?->id,
            'body' => $data['body'],
        ]);

        if ($request->expectsJson()) {
            $comment->load('member');
            $html = view('components.comment-item', [
                'comment' => $comment,
                'validNicknames' => \App\Models\Member::pluck('nickname')->map(fn ($value) => strtolower($value))->all(),
                'isReply' => (bool) $comment->parent_id,
            ])->render();
            return response()->json([
                'html' => $html,
                'root_id' => $parent?->id ?? $comment->id,
                'total' => $post->comments()->count(),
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
