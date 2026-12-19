<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CampaignActivity extends Model
{
    protected $table = 'campaign_activities';

    public const TYPE_JOIN = 'join';
    public const TYPE_ADJUST = 'adjust';
    public const TYPE_RESET = 'reset';
    public const TYPE_REMOVE = 'remove';
    public const TYPE_COMPLETE = 'complete';
    public const TYPE_ORDER = 'order';

    public const SOURCE_ADMIN = 'admin';
    public const SOURCE_CUSTOMER = 'customer';
    public const SOURCE_SYSTEM = 'system';

    protected $fillable = [
        'online_user_id',
        'campaign_id',
        'order_id',
        'branch_id',
        'type',
        'order_count_before',
        'order_count_after',
        'source',
        'created_by',
        'note',
    ];

    protected $casts = [
        'id'                 => 'integer',
        'online_user_id'     => 'integer',
        'campaign_id'        => 'integer',
        'order_id'           => 'integer',
        'branch_id'          => 'integer',
        'order_count_before' => 'integer',
        'order_count_after'  => 'integer',
        'created_by'         => 'integer',
    ];

    public function onlineUser()
    {
        return $this->belongsTo(OnlineUser::class, 'online_user_id', 'id')->withoutGlobalScopes();
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class, 'campaign_id', 'id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id')->withoutGlobalScopes();
    }

    public static function tableReady(): bool
    {
        try {
            return Schema::hasTable('campaign_activities');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function log(
        OnlineUser $onlineUser,
        string $type,
        string $source = self::SOURCE_SYSTEM,
        ?string $note = null,
        ?int $campaignId = null,
        ?int $orderId = null,
        ?int $orderCountBefore = null,
        ?int $orderCountAfter = null
    ): ?self {
        try {
            if (!self::tableReady()) {
                return null;
            }

            return self::create([
                'online_user_id'     => $onlineUser->id,
                'campaign_id'        => $campaignId ?? $onlineUser->campaign_id,
                'order_id'           => $orderId,
                'branch_id'          => $onlineUser->branch_id,
                'type'               => $type,
                'order_count_before' => $orderCountBefore,
                'order_count_after'  => $orderCountAfter,
                'source'             => $source,
                'created_by'         => Auth::id(),
                'note'               => $note,
            ]);
        } catch (\Throwable $e) {
            Log::warning('CampaignActivity::log failed', [
                'type'           => $type,
                'online_user_id' => $onlineUser->id ?? null,
                'message'        => $e->getMessage(),
            ]);
            return null;
        }
    }

    public static function listForOnlineUser(int $onlineUserId, int $limit = 100): array
    {
        try {
            if (!self::tableReady()) {
                return [];
            }

            return self::present(
                self::with(['campaign', 'onlineUser'])->where('online_user_id', $onlineUserId),
                $limit
            );
        } catch (\Throwable $e) {
            Log::warning('CampaignActivity::listForOnlineUser failed', [
                'online_user_id' => $onlineUserId,
                'message'        => $e->getMessage(),
            ]);
            return [];
        }
    }

    public static function listForBranch(int $branchId, int $limit = 300): array
    {
        try {
            if (!self::tableReady() || $branchId <= 0) {
                return [];
            }

            return self::present(
                self::with(['campaign', 'onlineUser'])->where('branch_id', $branchId),
                $limit
            );
        } catch (\Throwable $e) {
            Log::warning('CampaignActivity::listForBranch failed', [
                'branch_id' => $branchId,
                'message'   => $e->getMessage(),
            ]);
            return [];
        }
    }

    public static function listForCampaign(int $campaignId, int $limit = 100): array
    {
        try {
            if (!self::tableReady()) {
                return [];
            }

            return self::present(
                self::with(['campaign', 'onlineUser'])->where('campaign_id', $campaignId),
                $limit
            );
        } catch (\Throwable $e) {
            Log::warning('CampaignActivity::listForCampaign failed', [
                'campaign_id' => $campaignId,
                'message'     => $e->getMessage(),
            ]);
            return [];
        }
    }

    private static function present($query, int $limit): array
    {
        $activities = $query
            ->orderByDesc('id')
            ->limit(max($limit * 5, $limit))
            ->get();

        $orderIds = $activities
            ->where('type', self::TYPE_ORDER)
            ->pluck('order_id')
            ->filter()
            ->unique()
            ->values();

        $orders = $orderIds->isEmpty()
            ? collect()
            : Order::withoutGlobalScopes()->with(['orderItems.item'])->whereIn('id', $orderIds)->get()->keyBy('id');

        $rule = app(\App\Services\CampaignItemRule::class);

        return $activities
            ->filter(function (self $activity) use ($orders, $rule) {
                if ($activity->type !== self::TYPE_ORDER || !$activity->order_id) {
                    return true;
                }

                $campaign = $activity->campaign;
                if (!$campaign || (int) $campaign->type !== \App\Enums\CampaignType::ITEM) {
                    return true;
                }

                $order = $orders->get($activity->order_id);
                return $order ? $rule->orderQualifies($campaign, $order) : false;
            })
            ->take($limit)
            ->map(function (self $activity) use ($orders, $rule) {
                $row = $activity->toListArray();
                if ($activity->type !== self::TYPE_ORDER || !$activity->campaign || !$orders->has($activity->order_id)) {
                    return $row;
                }

                $order = $orders->get($activity->order_id);
                $summary = $rule->qualifyingSummary($activity->campaign, $order);
                if ($summary !== '') {
                    $serial = $order->order_serial_no ?: $activity->order_id;
                    $row['note'] = 'Paid order #' . $serial . ' counted ' . $summary;
                }

                return $row;
            })
            ->values()
            ->all();
    }

    public function toListArray(): array
    {
        return [
            'id'                 => $this->id,
            'type'               => $this->type,
            'order_count_before' => $this->order_count_before,
            'order_count_after'  => $this->order_count_after,
            'source'             => $this->source,
            'note'               => $this->note,
            'campaign_id'        => $this->campaign_id,
            'campaign_name'      => $this->campaign?->name,
            'order_id'           => $this->order_id,
            'whatsapp'           => $this->onlineUser?->whatsapp,
            'created_at'         => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
