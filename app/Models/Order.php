<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $table = "orders";
    protected $fillable = [
        'order_serial_no',
        'token',
        'user_id',
        'branch_id',
        'driver_id',
        'subtotal',
        'discount',
        'delivery_charge',
        'pickup_cost',
        'total_tax',
        'total',
        'order_type',
        'order_datetime',
        'delivery_time',
        'preparation_time',
        'is_advance_order',
        'address',
        'payment_method',
        'payment_status',
        'status',
        'delivery_boy_id',
        'dining_table_id',
        'whatsapp_number',
        'location_url',
        'campaign_id',
        'campaign_discount',
        'cashback_redeemed',
        'campaign_redeem_free_item_id',
        'campaign_snapshot',
        'distance',
        'pickup_option',
        'takeaway_type_id',
        'source',
        'pos_payment_method',
        'pos_payment_note',
        'pos_note',
        'pos_received_amount'
    ];

    protected $casts = [
        'id'                  => 'integer',
        'order_serial_no'     => 'string',
        'token'               => 'string',
        'user_id'             => 'integer',
        'branch_id'           => 'integer',
        'driver_id'           => 'integer',
        'subtotal'            => 'decimal:6',
        'discount'            => 'decimal:6',
        'delivery_charge'     => 'decimal:6',
        'pickup_cost'         => 'decimal:6',
        'total_tax'           => 'decimal:6',
        'total'               => 'decimal:6',
        'order_type'          => 'integer',
        'order_datetime'      => 'datetime',
        'delivery_time'       => 'string',
        'preparation_time'    => 'integer',
        'is_advance_order'    => 'integer',
        'payment_method'      => 'integer',
        'payment_status'      => 'integer',
        'status'              => 'integer',
        'delivery_boy_id'     => 'integer',
        'dining_table_id'     => 'integer',
        'whatsapp_number'     => 'string',
        'location_url'        => 'string',
        'campaign_id'         => 'integer',
        'campaign_discount'   => 'decimal:6',
        'cashback_redeemed'   => 'decimal:6',
        'campaign_redeem_free_item_id' => 'integer',
        'campaign_snapshot'   => 'array',
        'distance'            => 'decimal:2',
        'pickup_option'       => 'string',
        'takeaway_type_id'    => 'integer',
        'source'              => 'integer',
        'pos_payment_method'  => 'integer',
        'pos_payment_note'    => 'string',
        'pos_note'            => 'string',
        'pos_received_amount' => 'decimal:6'
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::addGlobalScope(new BranchScope());
    }

    public function orderItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'order_items')->withTrashed();
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function address(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OrderAddress::class);
    }

    public function branch(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', OrderStatus::PENDING);
    }

    public function scopePreparing($query)
    {
        return $query->where('status', OrderStatus::PREPARING);
    }

    public function scopePrepared($query)
    {
        return $query->where('status', OrderStatus::PREPARED);
    }

    public function scopeOutForDelivery($query)
    {
        return $query->where('status', OrderStatus::OUT_FOR_DELIVERY);
    }

    public function scopeDelivered($query)
    {
        return $query->where('status', OrderStatus::DELIVERED);
    }

    public function scopeCanceled($query)
    {
        return $query->where('status', OrderStatus::CANCELED);
    }

    public function scopeReturned($query)
    {
        return $query->where('status', OrderStatus::RETURNED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', OrderStatus::REJECTED);
    }

    public function scopeStrictBranch($query, $branchId = null)
    {
        if ($branchId === null) {
            // Get branch ID from DefaultAccess
            $access = \App\Models\DefaultAccess::where(['user_id' => \Illuminate\Support\Facades\Auth::id(), 'name' => 'branch_id'])->first();
            if ($access) {
                $branchId = $access->default_id;
            } elseif (\Illuminate\Support\Facades\Auth::user()->branch_id == 0) {
                $branchId = \Dipokhalder\Settings\Facades\Settings::group('site')->get('site_default_branch');
            } else {
                $branchId = \Illuminate\Support\Facades\Auth::user()->branch_id;
            }
        }
        
        if ($branchId !== null) {
            return $query->where('branch_id', '=', $branchId);
        }
        
        return $query;
    }

    public function transaction(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function diningTable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function takeawayType(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TakeawayType::class);
    }

    public function driver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}