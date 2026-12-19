<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CashbackActivity extends Model
{
    protected $table = 'cashback_activities';

    public const TYPE_JOIN = 'join';
    public const TYPE_ADJUST = 'adjust';
    public const TYPE_RESET = 'reset';
    public const TYPE_ACTIVATE = 'activate';
    public const TYPE_DEACTIVATE = 'deactivate';
    public const TYPE_REMOVE = 'remove';
    public const TYPE_EARN = 'earn';
    public const TYPE_REDEEM = 'redeem';

    public const SOURCE_ADMIN = 'admin';
    public const SOURCE_CUSTOMER = 'customer';
    public const SOURCE_SYSTEM = 'system';

    protected $fillable = [
        'online_user_id',
        'cashback_id',
        'order_id',
        'branch_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'source',
        'created_by',
        'note',
    ];

    protected $casts = [
        'id'             => 'integer',
        'online_user_id' => 'integer',
        'cashback_id'    => 'integer',
        'order_id'       => 'integer',
        'branch_id'      => 'integer',
        'amount'         => 'decimal:6',
        'balance_before' => 'decimal:6',
        'balance_after'  => 'decimal:6',
        'created_by'     => 'integer',
    ];

    public function onlineUser()
    {
        // History must still resolve the phone even if branch scope would hide the user.
        return $this->belongsTo(OnlineUser::class, 'online_user_id', 'id')->withoutGlobalScopes();
    }

    public function cashback()
    {
        return $this->belongsTo(Cashback::class, 'cashback_id', 'id');
    }

    public static function tableReady(): bool
    {
        try {
            return Schema::hasTable('cashback_activities');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Record a cashback ledger entry. Never throws — cashback flows must keep working
     * even if the activities table is missing or logging fails.
     */
    public static function log(
        OnlineUser $onlineUser,
        string $type,
        float $balanceBefore,
        float $balanceAfter,
        string $source = self::SOURCE_SYSTEM,
        ?string $note = null,
        ?int $cashbackId = null,
        ?int $orderId = null
    ): ?self {
        try {
            if (!self::tableReady()) {
                return null;
            }

            $amount = round($balanceAfter - $balanceBefore, 6);

            return self::create([
                'online_user_id' => $onlineUser->id,
                'cashback_id'    => $cashbackId ?? $onlineUser->cashback_id,
                'order_id'       => $orderId,
                'branch_id'      => $onlineUser->branch_id,
                'type'           => $type,
                'amount'         => $amount,
                'balance_before' => $balanceBefore,
                'balance_after'  => $balanceAfter,
                'source'         => $source,
                'created_by'     => Auth::id(),
                'note'           => $note,
            ]);
        } catch (\Throwable $e) {
            Log::warning('CashbackActivity::log failed', [
                'type'           => $type,
                'online_user_id' => $onlineUser->id ?? null,
                'message'        => $e->getMessage(),
            ]);
            return null;
        }
    }

    public static function alreadyEarnedForOrder(int $orderId): bool
    {
        try {
            if (!self::tableReady() || $orderId <= 0) {
                return false;
            }

            return self::where('order_id', $orderId)
                ->where('type', self::TYPE_EARN)
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Safe list helper used by admin + frontend endpoints.
     */
    public static function listForOnlineUser(int $onlineUserId, int $limit = 100): array
    {
        try {
            if (!self::tableReady()) {
                return [];
            }

            return self::with(['cashback', 'onlineUser'])
                ->where('online_user_id', $onlineUserId)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->map(fn (self $activity) => $activity->toListArray())
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('CashbackActivity::listForOnlineUser failed', [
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

            return self::with(['cashback', 'onlineUser'])
                ->where('branch_id', $branchId)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->map(fn (self $activity) => $activity->toListArray())
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('CashbackActivity::listForBranch failed', [
                'branch_id' => $branchId,
                'message'   => $e->getMessage(),
            ]);
            return [];
        }
    }

    public static function listForCashback(int $cashbackId, int $limit = 100): array
    {
        try {
            if (!self::tableReady()) {
                return [];
            }

            return self::with(['cashback', 'onlineUser'])
                ->where('cashback_id', $cashbackId)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->map(fn (self $activity) => $activity->toListArray())
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('CashbackActivity::listForCashback failed', [
                'cashback_id' => $cashbackId,
                'message'     => $e->getMessage(),
            ]);
            return [];
        }
    }

    public function toListArray(): array
    {
        return [
            'id'             => $this->id,
            'type'           => $this->type,
            'amount'         => (float) $this->amount,
            'balance_before' => (float) $this->balance_before,
            'balance_after'  => (float) $this->balance_after,
            'source'         => $this->source,
            'note'           => $this->note,
            'cashback_id'    => $this->cashback_id,
            'cashback_name'  => $this->cashback?->name,
            'order_id'       => $this->order_id,
            'whatsapp'       => $this->onlineUser?->whatsapp,
            'created_at'     => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
