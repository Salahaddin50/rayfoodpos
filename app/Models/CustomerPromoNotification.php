<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerPromoNotification extends Model
{
    protected $table = 'customer_promo_notifications';

    protected $fillable = [
        'title',
        'description',
        'url',
    ];

    protected $casts = [
        'id' => 'integer',
    ];

    public function reads(): HasMany
    {
        return $this->hasMany(CustomerPromoNotificationRead::class, 'customer_promo_notification_id');
    }
}
