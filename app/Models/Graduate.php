<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Graduate extends Model
{
    protected $fillable = ['slug', 'member_id', 'display_name', 'degree', 'answer_hash', 'theme', 'flower_image', 'video_url', 'message'];

    protected $hidden = ['answer_hash'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
