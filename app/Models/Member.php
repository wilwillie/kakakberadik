<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Member extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['nickname', 'full_name', 'password', 'photo_path'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function facts()
    {
        return $this->hasMany(MemberFact::class)->orderBy('position');
    }

    public function posts()
    {
        return $this->hasMany(Post::class)->latest();
    }

    public function graduate()
    {
        return $this->hasOne(Graduate::class);
    }
}
