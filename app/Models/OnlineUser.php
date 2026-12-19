<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use App\Support\WhatsAppNormalizer;
use Illuminate\Database\Eloquent\Model;

class OnlineUser extends Model
{
    protected $table = 'online_users';

    protected $fillable = [
        'branch_id',
        'whatsapp',
        'location',
        'campaign_id',
        'campaign_joined_at',
        'campaign_manual_order_count',
        'cashback_id',
        'cashback_balance',
        'cashback_joined_at',
        'cashback_status',
        'last_order_id',
        'last_order_at',
    ];

    protected $casts = [
        'id'                 => 'integer',
        'branch_id'          => 'integer',
        'campaign_id'        => 'integer',
        'campaign_joined_at' => 'datetime',
        'cashback_id'        => 'integer',
        'cashback_balance'   => 'decimal:6',
        'cashback_joined_at' => 'datetime',
        'cashback_status'    => 'integer',
        'last_order_id'      => 'integer',
        'last_order_at'      => 'datetime',
    ];

    public function campaign(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id', 'id');
    }

    public function cashback(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Cashback::class, 'cashback_id', 'id');
    }

    public function cashbackActivities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CashbackActivity::class, 'online_user_id', 'id')->orderByDesc('id');
    }

    protected static function boot(): void
    {
        parent::boot();
        static::addGlobalScope(new BranchScope());
    }

    public function setWhatsappAttribute($value): void
    {
        $this->attributes['whatsapp'] = WhatsAppNormalizer::normalize($value);
    }

    /**
     * Get campaign progress data for admin display
     */
    public function getCampaignProgressAttribute(): ?array
    {
        if (!$this->campaign_id || !$this->campaign) {
            return null;
        }

        $campaign = $this->campaign;
        
        // Only calculate for item-type campaigns
        if ($campaign->type != \App\Enums\CampaignType::ITEM) {
            return [
                'type' => 'percentage',
                'discount_value' => (float) $campaign->discount_value,
                'message' => 'Percentage discount campaign',
            ];
        }

        // Count eligible orders
        $completedStatuses = [
            \App\Enums\OrderStatus::ACCEPT,
            \App\Enums\OrderStatus::PREPARING,
            \App\Enums\OrderStatus::PREPARED,
            \App\Enums\OrderStatus::OUT_FOR_DELIVERY,
            \App\Enums\OrderStatus::DELIVERED,
        ];

        $ordersQuery = \App\Models\Order::withoutGlobalScopes()
            ->where('branch_id', $this->branch_id)
            ->where(function ($query) {
                $query->where('whatsapp_number', 'LIKE', '%' . substr($this->whatsapp, -9))
                    ->orWhere('whatsapp_number', $this->whatsapp);
            })
            ->whereIn('status', $completedStatuses);

        // Filter by join date
        if ($this->campaign_joined_at) {
            $ordersQuery->where('order_datetime', '>=', $this->campaign_joined_at);
        } elseif ($campaign->start_date) {
            $ordersQuery->where('order_datetime', '>=', $campaign->start_date);
        }

        // Filter by end date
        if ($campaign->end_date) {
            $ordersQuery->where('order_datetime', '<=', $campaign->end_date . ' 23:59:59');
        }

        // Filter by category if free item exists
        if ($campaign->free_item_id) {
            $freeItem = \App\Models\Item::with('category')->find($campaign->free_item_id);
            if ($freeItem && $freeItem->item_category_id) {
                $ordersQuery->whereHas('orderItems', function($q) use ($freeItem) {
                    $q->whereHas('item', function($itemQuery) use ($freeItem) {
                        $itemQuery->where('item_category_id', $freeItem->item_category_id);
                    });
                });
            }
        }

        // Use manual order count if set, otherwise calculate from orders
        $calculatedOrderCount = $ordersQuery->count();
        $orderCount = $this->campaign_manual_order_count !== null 
            ? $this->campaign_manual_order_count 
            : $calculatedOrderCount;
        $requiredPurchases = $campaign->required_purchases ?? 8;

        // Count redeemed rewards
        $redeemedCount = \App\Models\Order::withoutGlobalScopes()
            ->where('branch_id', $this->branch_id)
            ->where('campaign_id', $campaign->id)
            ->whereNotNull('campaign_redeem_free_item_id')
            ->where(function ($query) {
                $query->where('whatsapp_number', 'LIKE', '%' . substr($this->whatsapp, -9))
                    ->orWhere('whatsapp_number', $this->whatsapp);
            })
            ->count();

        $earnedRewards = (int) floor($orderCount / $requiredPurchases);
        $rewardsAvailable = max(0, $earnedRewards - $redeemedCount);

        // Check if completed
        $isCompleted = false;
        try {
            $isCompleted = \App\Models\CampaignCompletion::withoutGlobalScopes()
                ->where('campaign_id', $campaign->id)
                ->where('branch_id', $this->branch_id)
                ->where('whatsapp', $this->whatsapp)
                ->exists();
        } catch (\Exception $e) {
            // Table might not exist
        }

        // Auto-mark as completed if progress reaches required purchases
        if (!$isCompleted && $orderCount >= $requiredPurchases && $orderCount > 0) {
            $isCompleted = true;
        }

        return [
            'type' => 'item',
            'current_progress' => $orderCount,
            'required_purchases' => $requiredPurchases,
            'earned_rewards' => $earnedRewards,
            'redeemed_count' => $redeemedCount,
            'rewards_available' => $rewardsAvailable,
            'is_completed' => $isCompleted,
            'campaign_joined_at' => $this->campaign_joined_at?->format('Y-m-d H:i:s'),
            'free_item' => $campaign->freeItem ? [
                'id' => $campaign->freeItem->id,
                'name' => $campaign->freeItem->name,
                'category_name' => $campaign->freeItem->category->name ?? null,
            ] : null,
        ];
    }

    /**
     * Get cashback status data for admin display
     */
    public function getCashbackProgressAttribute(): ?array
    {
        if (!$this->cashback_id || !$this->cashback) {
            return null;
        }

        $cashback = $this->cashback;

        return [
            'type' => 'cashback',
            'cashback_percent' => (float) $cashback->cashback_percent,
            'balance' => (float) ($this->cashback_balance ?? 0),
            'min_redeem_amount' => (float) ($cashback->min_redeem_amount ?? 0),
            'status' => $this->cashback_status,
            'cashback_joined_at' => $this->cashback_joined_at?->format('Y-m-d H:i:s'),
        ];
    }
}


