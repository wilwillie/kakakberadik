<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = ['member_id', 'image_path', 'caption'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->latest();
    }

    public function rootComments()
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id')->latest();
    }
}
