<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cashback extends Model
{
    use HasFactory;

    protected $table = 'cashbacks';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'cashback_percent',
        'min_redeem_amount',
        'status',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'id'               => 'integer',
        'cashback_percent'   => 'decimal:2',
        'min_redeem_amount'  => 'decimal:6',
        'status'           => 'integer',
        'start_date'       => 'datetime',
        'end_date'         => 'datetime',
    ];

    public function onlineUsers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OnlineUser::class, 'cashback_id', 'id');
    }

    public function activities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CashbackActivity::class, 'cashback_id', 'id')->orderByDesc('id');
    }
}
