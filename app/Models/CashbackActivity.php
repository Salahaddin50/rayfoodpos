<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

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
        'branch_id'      => 'integer',
        'amount'         => 'decimal:6',
        'balance_before' => 'decimal:6',
        'balance_after'  => 'decimal:6',
        'created_by'     => 'integer',
    ];

    public function onlineUser()
    {
        return $this->belongsTo(OnlineUser::class, 'online_user_id', 'id');
    }

    public function cashback()
    {
        return $this->belongsTo(Cashback::class, 'cashback_id', 'id');
    }

    /**
     * Record a cashback ledger entry for an online user.
     */
    public static function log(
        OnlineUser $onlineUser,
        string $type,
        float $balanceBefore,
        float $balanceAfter,
        string $source = self::SOURCE_SYSTEM,
        ?string $note = null,
        ?int $cashbackId = null
    ): self {
        $amount = round($balanceAfter - $balanceBefore, 6);

        return self::create([
            'online_user_id' => $onlineUser->id,
            'cashback_id'    => $cashbackId ?? $onlineUser->cashback_id,
            'branch_id'      => $onlineUser->branch_id,
            'type'           => $type,
            'amount'         => $amount,
            'balance_before' => $balanceBefore,
            'balance_after'  => $balanceAfter,
            'source'         => $source,
            'created_by'     => Auth::id(),
            'note'           => $note,
        ]);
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
            'whatsapp'       => $this->onlineUser?->whatsapp,
            'created_at'     => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
