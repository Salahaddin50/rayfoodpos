<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerDeviceToken extends Model
{
    protected $table = 'customer_device_tokens';

    protected $fillable = [
        'token',
        'branch_id',
        'whatsapp',
        'platform',
        'user_agent',
        'last_seen_at',
    ];

    protected $casts = [
        'id'           => 'integer',
        'branch_id'    => 'integer',
        'last_seen_at' => 'datetime',
    ];
}
