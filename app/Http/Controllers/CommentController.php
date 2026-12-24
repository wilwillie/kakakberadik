<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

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

    public function destroy(Comment $comment)
    {
        Gate::authorize('delete', $comment);

        $now = now();
        $ids = DB::transaction(function () use ($comment, $now) {
            $ids = $comment->parent_id
                ? []
                : $comment->replies()->pluck('id')->all();
            $ids[] = $comment->id;
            Comment::whereIn('id', $ids)->update(['deleted_at' => $now]);
            return $ids;
        });

        return response()->json([
            'removed_ids' => $ids,
            'parent_id' => $comment->parent_id,
            'replies_left' => $comment->parent_id
                ? Comment::where('parent_id', $comment->parent_id)->count()
                : null,
            'total' => $comment->post->comments()->count(),
            'undo_token' => Str::random(48),
            'undo_ttl' => 8,
        ]);
    }

    public function restore(Request $request, int $id)
    {
        $comment = Comment::withTrashed()->with('post')->findOrFail($id);
        Gate::authorize('delete', $comment);
        abort_unless($comment->trashed() && $comment->deleted_at->gt(now()->subSeconds(10)), 410);

        $restored = DB::transaction(function () use ($comment) {
            $query = Comment::withTrashed()
                ->where('post_id', $comment->post_id)
                ->where('deleted_at', $comment->deleted_at);
            if ($comment->parent_id) {
                $query->whereKey($comment->id);
            } else {
                $query->where(function ($query) use ($comment) {
                    $query->whereKey($comment->id)->orWhere('parent_id', $comment->id);
                });
            }

            $restored = $query->orderBy('created_at')->get();
            Comment::withTrashed()
                ->whereIn('id', $restored->pluck('id'))
                ->update(['deleted_at' => null]);
            return $restored;
        });

        $root = $comment->parent_id
            ? $restored->first()
            : ($restored->firstWhere('parent_id', null) ?? $restored->first());
        $root->load(['member', 'replies.member']);
        $html = view('components.comment-item', [
            'comment' => $root,
            'validNicknames' => \App\Models\Member::pluck('nickname')->map(fn ($value) => strtolower($value))->all(),
            'isReply' => (bool) $comment->parent_id,
        ])->render();

        return response()->json([
            'html' => $html,
            'total' => $comment->post->comments()->count(),
            'restored_ids' => $restored->pluck('id')->values(),
        ]);
    }
}
