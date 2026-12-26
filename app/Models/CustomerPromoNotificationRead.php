<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPromoNotificationRead extends Model
{
    public $timestamps = false;

    protected $table = 'customer_promo_notification_reads';

    protected $fillable = [
        'customer_promo_notification_id',
        'whatsapp',
        'read_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'customer_promo_notification_id' => 'integer',
        'read_at' => 'datetime',
    ];

    public function notification(): BelongsTo
    {
        return $this->belongsTo(CustomerPromoNotification::class, 'customer_promo_notification_id');
    }
}
