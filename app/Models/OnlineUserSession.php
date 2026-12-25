<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineUserSession extends Model
{
    protected $table = 'online_user_sessions';

    protected $fillable = [
        'whatsapp',
        'branch_id',
        'token_hash',
        'last_seen_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'id'           => 'integer',
        'branch_id'    => 'integer',
        'last_seen_at' => 'datetime',
    ];
}
