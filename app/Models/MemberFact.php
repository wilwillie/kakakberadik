<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberFact extends Model
{
    protected $fillable = ['member_id', 'label', 'value', 'position'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
