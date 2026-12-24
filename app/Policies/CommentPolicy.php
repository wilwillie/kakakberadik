<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Member;

class CommentPolicy
{
    public function delete(Member $user, Comment $comment): bool
    {
        return $user->id === $comment->member_id
            || $user->id === $comment->post->member_id;
    }
}
