<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Source;
use App\Enums\Status;
use App\Models\CampaignActivity;
use App\Models\Cashback;
use App\Models\CashbackActivity;
use App\Models\FrontendOrder;
use App\Models\OnlineUser;
use App\Models\Order;
use App\Support\WhatsAppNormalizer;
use App\Traits\DefaultAccessModelTrait;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OnlineUserService
{
    use DefaultAccessModelTrait;

    /**
     * Upsert a single online user record from an order that contains whatsapp_number.
     * Note: Dining table orders may also include whatsapp_number, so we include them too.
     */
    public function upsertFromOrder(FrontendOrder|Order $order): void
    {
        try {
            $whatsapp = WhatsAppNormalizer::normalize($order->whatsapp_number ?? null);
            if ($whatsapp === '') {
                return;
            }

            OnlineUser::updateOrCreate(
                [
                    'branch_id' => $order->branch_id,
                    'whatsapp'  => $whatsapp,
                ],
                [
                    'location'      => $order->location_url ?? null,
                    'last_order_id'  => $order->id,
                    'last_order_at'  => $order->order_datetime,
                ]
            );

            // Earn only after the order is paid (idempotent per order).
            $this->applyPaidOrderRewards($order);
        } catch (\Throwable $e) {
            Log::warning('OnlineUser upsertFromOrder failed: ' . $e->getMessage());
        }
    }

    /**
     * Credit cashback balance from an order:
     * balance += (subtotal - discount) * cashback_percent / 100
     * Skips unpaid, canceled/rejected orders and never double-credits the same order.
     */
    public function applyCashbackFromOrder(FrontendOrder|Order $order): void
    {
        try {
            $orderId = (int) ($order->id ?? 0);
            if ($orderId <= 0) {
                return;
            }

            if ((int) ($order->payment_status ?? 0) !== PaymentStatus::PAID) {
                return;
            }

            $status = (int) ($order->status ?? 0);
            if (in_array($status, [OrderStatus::CANCELED, OrderStatus::REJECTED, OrderStatus::RETURNED], true)) {
                return;
            }

            $whatsapp = WhatsAppNormalizer::normalize($order->whatsapp_number ?? null);
            if ($whatsapp === '') {
                return;
            }

            if (CashbackActivity::alreadyEarnedForOrder($orderId)) {
                return;
            }

            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $order->branch_id)
                ->where('whatsapp', $whatsapp)
                ->whereNotNull('cashback_id')
                ->where('cashback_status', Status::ACTIVE)
                ->with('cashback')
                ->first();

            if (!$onlineUser || !$onlineUser->cashback) {
                return;
            }

            /** @var Cashback $cashback */
            $cashback = $onlineUser->cashback;
            if ((int) $cashback->status !== Status::ACTIVE) {
                return;
            }

            $now = now();
            if ($cashback->start_date && $cashback->start_date > $now) {
                return;
            }
            if ($cashback->end_date && $cashback->end_date < $now) {
                return;
            }

            // Earn on food amount after discounts and after cashback already spent on this order.
            $base = max(0, (float) ($order->subtotal ?? 0) - (float) ($order->discount ?? 0) - (float) ($order->cashback_redeemed ?? 0));
            $percent = (float) ($cashback->cashback_percent ?? 0);
            if ($base <= 0 || $percent <= 0) {
                return;
            }

            $earn = round($base * ($percent / 100), 6);
            if ($earn <= 0) {
                return;
            }

            // Re-check inside a lock-friendly transaction to avoid double credit.
            DB::transaction(function () use ($onlineUser, $cashback, $order, $orderId, $earn, $percent, $base) {
                if (CashbackActivity::alreadyEarnedForOrder($orderId)) {
                    return;
                }

                $freshUser = OnlineUser::withoutGlobalScopes()->lockForUpdate()->find($onlineUser->id);
                if (!$freshUser || (int) $freshUser->cashback_id !== (int) $cashback->id) {
                    return;
                }
                if ((int) $freshUser->cashback_status !== Status::ACTIVE) {
                    return;
                }

                $balanceBefore = (float) ($freshUser->cashback_balance ?? 0);
                $balanceAfter = round($balanceBefore + $earn, 6);
                $freshUser->update(['cashback_balance' => $balanceAfter]);

                $serial = $order->order_serial_no ?? $orderId;
                CashbackActivity::log(
                    $freshUser,
                    CashbackActivity::TYPE_EARN,
                    $balanceBefore,
                    $balanceAfter,
                    CashbackActivity::SOURCE_SYSTEM,
                    "Earned {$percent}% on order #{$serial} (base {$base})",
                    (int) $cashback->id,
                    $orderId
                );
            });
        } catch (\Throwable $e) {
            Log::warning('OnlineUser applyCashbackFromOrder failed: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
            ]);
        }
    }

    /**
     * Apply cashback and campaign progress only after payment_status is paid.
     * Safe to call more than once for the same order.
     */
    public function applyPaidOrderRewards(FrontendOrder|Order $order): void
    {
        try {
            $order->refresh();
        } catch (\Throwable $e) {
            // Keep going with the in-memory order if refresh is unavailable.
        }

        if ((int) ($order->payment_status ?? 0) !== PaymentStatus::PAID) {
            return;
        }

        $status = (int) ($order->status ?? 0);
        if (in_array($status, [OrderStatus::CANCELED, OrderStatus::REJECTED, OrderStatus::RETURNED], true)) {
            return;
        }

        $this->applyCashbackFromOrder($order);
        $this->applyCampaignFromPaidOrder($order);
    }

    /**
     * Count a paid order toward the customer's campaign and finish a free-item redeem.
     */
    public function applyCampaignFromPaidOrder(FrontendOrder|Order $order): void
    {
        try {
            if ((int) ($order->payment_status ?? 0) !== PaymentStatus::PAID) {
                return;
            }

            $whatsapp = WhatsAppNormalizer::normalize($order->whatsapp_number ?? null);
            if ($whatsapp === '' || !$order->campaign_id) {
                return;
            }

            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $order->branch_id)
                ->where('whatsapp', $whatsapp)
                ->first();

            if (!$onlineUser) {
                return;
            }

            $orderId = (int) $order->id;
            $campaign = \App\Models\Campaign::find($order->campaign_id);
            $itemRule = app(\App\Services\CampaignItemRule::class);
            $orderCounts = true;
            if ($campaign && (int) $campaign->type === \App\Enums\CampaignType::ITEM) {
                $order->loadMissing(['orderItems.item']);
                $orderCounts = $itemRule->orderQualifies($campaign, $order);
            }

            $alreadyLogged = CampaignActivity::tableReady()
                && CampaignActivity::where('order_id', $orderId)
                    ->where('type', CampaignActivity::TYPE_ORDER)
                    ->exists();

            if ($orderCounts && !$alreadyLogged) {
                $summary = $campaign ? $itemRule->qualifyingSummary($campaign, $order) : '';
                $note = 'Paid order #' . ($order->order_serial_no ?? $orderId);
                $note .= $summary !== '' ? (' counted ' . $summary) : ' counted for campaign';

                CampaignActivity::log(
                    $onlineUser,
                    CampaignActivity::TYPE_ORDER,
                    CampaignActivity::SOURCE_SYSTEM,
                    $note,
                    (int) $order->campaign_id,
                    $orderId
                );
            }

            if (!$order->campaign_redeem_free_item_id) {
                return;
            }

            $alreadyCompleted = \App\Models\CampaignCompletion::where('campaign_id', $order->campaign_id)
                ->where('branch_id', $order->branch_id)
                ->where('whatsapp', $whatsapp)
                ->exists();

            if (!$alreadyCompleted) {
                \App\Models\CampaignCompletion::create([
                    'campaign_id'    => $order->campaign_id,
                    'branch_id'      => $order->branch_id,
                    'whatsapp'       => $whatsapp,
                    'completed_at'   => now(),
                    'final_order_id' => $orderId,
                ]);
            }

            $alreadyCompleteLogged = CampaignActivity::tableReady()
                && CampaignActivity::where('order_id', $orderId)
                    ->where('type', CampaignActivity::TYPE_COMPLETE)
                    ->exists();

            if (!$alreadyCompleteLogged && (int) $onlineUser->campaign_id === (int) $order->campaign_id) {
                CampaignActivity::log(
                    $onlineUser,
                    CampaignActivity::TYPE_COMPLETE,
                    CampaignActivity::SOURCE_SYSTEM,
                    'Completed via free item redeem on paid order #' . ($order->order_serial_no ?? $orderId),
                    (int) $order->campaign_id,
                    $orderId
                );

                $onlineUser->update([
                    'campaign_id'        => null,
                    'campaign_joined_at' => null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('OnlineUser applyCampaignFromPaidOrder failed: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
            ]);
        }
    }

    public function hasRedeemPin(?OnlineUser $onlineUser): bool
    {
        return $onlineUser && !empty($onlineUser->redeem_pin_hash);
    }

    /** Store a new redeem PIN (hashed). Only call when no PIN exists or staff cleared it. */
    public function setRedeemPin(OnlineUser $onlineUser, string $pin): void
    {
        $onlineUser->update(['redeem_pin_hash' => Hash::make($pin)]);
        $this->clearRedeemPinLock($onlineUser->whatsapp, (int) $onlineUser->branch_id);
    }

    public function clearRedeemPinLock(?string $whatsapp, int $branchId): void
    {
        $whatsapp = WhatsAppNormalizer::normalize($whatsapp);
        if ($whatsapp === '' || $branchId <= 0) {
            return;
        }
        $suffix = $branchId . ':' . md5($whatsapp);
        Cache::forget('redeem_pin_attempts:' . $suffix);
        Cache::forget('redeem_pin_lock:' . $suffix);
    }

    /**
     * Prove the person spending credits owns the WhatsApp number.
     * Throws 422 when no PIN is set, the PIN is wrong, or redeeming is locked
     * for 30 minutes after 5 wrong attempts.
     *
     * @throws Exception
     */
    public function assertRedeemPin(?string $whatsapp, int $branchId, ?string $pin): void
    {
        $whatsapp = WhatsAppNormalizer::normalize($whatsapp);
        $onlineUser = $whatsapp === '' ? null : OnlineUser::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('whatsapp', $whatsapp)
            ->first();

        if (!$this->hasRedeemPin($onlineUser)) {
            throw new Exception('Please set your redeem PIN first from the Cashback or Campaign section, then try again.', 422);
        }

        $suffix = $branchId . ':' . md5($whatsapp);
        $lockKey = 'redeem_pin_lock:' . $suffix;
        if (Cache::has($lockKey)) {
            throw new Exception('Too many incorrect PIN attempts. Please try again in 30 minutes or ask branch staff to reset your PIN.', 422);
        }

        if ($pin === null || $pin === '' || !Hash::check((string) $pin, $onlineUser->redeem_pin_hash)) {
            $attemptsKey = 'redeem_pin_attempts:' . $suffix;
            $attempts = (int) Cache::get($attemptsKey, 0) + 1;
            if ($attempts >= 5) {
                Cache::put($lockKey, 1, now()->addMinutes(30));
                Cache::forget($attemptsKey);
                throw new Exception('Too many incorrect PIN attempts. Please try again in 30 minutes or ask branch staff to reset your PIN.', 422);
            }
            Cache::put($attemptsKey, $attempts, now()->addMinutes(30));
            throw new Exception('Incorrect redeem PIN.', 422);
        }

        $this->clearRedeemPinLock($whatsapp, $branchId);
    }

    /**
     * Cashback the customer may spend on this order.
     * Returns 0 when the phone is not enrolled, the balance is below the admin limit,
     * or the request did not ask to use cashback.
     *
     * @throws Exception
     */
    public function quoteCashbackRedeem(?string $whatsapp, int $branchId, float $payableTotal, bool $requested): array
    {
        $empty = [
            'eligible'          => false,
            'balance'           => 0.0,
            'min_redeem_amount' => 0.0,
            'usable'            => 0.0,
            'cashback_id'       => null,
        ];

        $whatsapp = WhatsAppNormalizer::normalize($whatsapp);
        if ($whatsapp === '' || $branchId <= 0) {
            return $empty;
        }

        $onlineUser = OnlineUser::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('whatsapp', $whatsapp)
            ->whereNotNull('cashback_id')
            ->where('cashback_status', Status::ACTIVE)
            ->with('cashback')
            ->first();

        if (!$onlineUser || !$onlineUser->cashback || (int) $onlineUser->cashback->status !== Status::ACTIVE) {
            return $empty;
        }

        $balance = round((float) ($onlineUser->cashback_balance ?? 0), 6);
        $minimum = round((float) ($onlineUser->cashback->min_redeem_amount ?? 0), 6);
        $eligible = $balance > 0 && $balance + 0.000001 >= $minimum;
        $usable = $eligible ? round(min($balance, max(0, $payableTotal)), 6) : 0.0;

        if ($requested && !$eligible) {
            throw new Exception('Cashback can be used only after the balance reaches ' . number_format($minimum, 2) . ' AZN.', 422);
        }

        return [
            'eligible'          => $eligible,
            'balance'           => $balance,
            'min_redeem_amount' => $minimum,
            'usable'            => $usable,
            'cashback_id'       => (int) $onlineUser->cashback_id,
            'online_user_id'    => (int) $onlineUser->id,
        ];
    }

    /**
     * Deduct redeemed cashback from the customer balance. Safe to call once per order.
     */
    public function redeemCashbackForOrder(FrontendOrder|Order $order, float $amount): void
    {
        $amount = round($amount, 6);
        if ($amount <= 0) {
            return;
        }

        $whatsapp = WhatsAppNormalizer::normalize($order->whatsapp_number ?? null);
        if ($whatsapp === '') {
            return;
        }

        DB::transaction(function () use ($order, $whatsapp, $amount) {
            if (CashbackActivity::tableReady() && CashbackActivity::where('order_id', $order->id)->where('type', CashbackActivity::TYPE_REDEEM)->exists()) {
                return;
            }

            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $order->branch_id)
                ->where('whatsapp', $whatsapp)
                ->lockForUpdate()
                ->first();

            if (!$onlineUser) {
                throw new Exception('Cashback balance is no longer available.', 422);
            }

            $balanceBefore = round((float) ($onlineUser->cashback_balance ?? 0), 6);
            if ($balanceBefore + 0.000001 < $amount) {
                throw new Exception('Cashback balance is no longer enough for this order.', 422);
            }

            $balanceAfter = round($balanceBefore - $amount, 6);
            $onlineUser->update(['cashback_balance' => $balanceAfter]);

            CashbackActivity::log(
                $onlineUser,
                CashbackActivity::TYPE_REDEEM,
                $balanceBefore,
                $balanceAfter,
                CashbackActivity::SOURCE_CUSTOMER,
                'Used on order #' . ($order->order_serial_no ?? $order->id),
                $onlineUser->cashback_id ? (int) $onlineUser->cashback_id : null,
                (int) $order->id
            );
        });
    }

    /**
     * Return redeemed cashback when an order is canceled, rejected, or returned.
     */
    public function refundCashbackForOrder(Order $order): void
    {
        $amount = round((float) ($order->cashback_redeemed ?? 0), 6);
        if ($amount <= 0) {
            return;
        }

        $whatsapp = WhatsAppNormalizer::normalize($order->whatsapp_number ?? null);
        if ($whatsapp === '') {
            return;
        }

        try {
            DB::transaction(function () use ($order, $whatsapp, $amount) {
                $alreadyRefunded = CashbackActivity::tableReady()
                    && CashbackActivity::where('order_id', $order->id)
                        ->where('type', CashbackActivity::TYPE_ADJUST)
                        ->where('note', 'like', 'Refunded cashback%')
                        ->exists();

                if ($alreadyRefunded) {
                    return;
                }

                $redeemed = !CashbackActivity::tableReady()
                    || CashbackActivity::where('order_id', $order->id)->where('type', CashbackActivity::TYPE_REDEEM)->exists();

                if (!$redeemed) {
                    return;
                }

                $onlineUser = OnlineUser::withoutGlobalScopes()
                    ->where('branch_id', $order->branch_id)
                    ->where('whatsapp', $whatsapp)
                    ->lockForUpdate()
                    ->first();

                if (!$onlineUser) {
                    return;
                }

                $balanceBefore = round((float) ($onlineUser->cashback_balance ?? 0), 6);
                $balanceAfter = round($balanceBefore + $amount, 6);
                $onlineUser->update(['cashback_balance' => $balanceAfter]);

                CashbackActivity::log(
                    $onlineUser,
                    CashbackActivity::TYPE_ADJUST,
                    $balanceBefore,
                    $balanceAfter,
                    CashbackActivity::SOURCE_SYSTEM,
                    'Refunded cashback for canceled order #' . ($order->order_serial_no ?? $order->id),
                    $onlineUser->cashback_id ? (int) $onlineUser->cashback_id : null,
                    (int) $order->id
                );

                $order->cashback_redeemed = 0;
                $order->save();
            });
        } catch (\Throwable $e) {
            Log::warning('Cashback refund failed: ' . $e->getMessage(), ['order_id' => $order->id ?? null]);
        }
    }

    /**
     * Ensure online_users is populated from historical online orders for the current branch.
     * This keeps behavior "DB-backed" even if the table starts empty.
     *
     * @throws Exception
     */
    public function ensureSyncedForCurrentBranch(): void
    {
        try {
            $branchId = $this->branch();
            if (!$branchId) {
                return;
            }

            $alreadyHasData = OnlineUser::where('branch_id', $branchId)->exists();
            if ($alreadyHasData) {
                return;
            }

            // Latest order per whatsapp_number for the branch (WEB orders, including dining-table orders when they have whatsapp_number)
            $base = DB::table('orders')
                ->where('branch_id', $branchId)
                ->where('source', Source::WEB)
                ->whereNotNull('whatsapp_number')
                ->where('whatsapp_number', '!=', '');

            $latest = $base
                ->select('whatsapp_number', DB::raw('MAX(order_datetime) as last_order_at'))
                ->groupBy('whatsapp_number');

            $rows = DB::table('orders as o')
                ->joinSub($latest, 'x', function ($join) {
                    $join->on('x.whatsapp_number', '=', 'o.whatsapp_number')
                        ->on('x.last_order_at', '=', 'o.order_datetime');
                })
                ->where('o.branch_id', $branchId)
                ->where('o.source', Source::WEB)
                ->select([
                    DB::raw((int) $branchId . ' as branch_id'),
                    DB::raw('o.whatsapp_number as whatsapp'),
                    DB::raw('o.location_url as location'),
                    DB::raw('o.id as last_order_id'),
                    DB::raw('o.order_datetime as last_order_at'),
                ])
                ->get()
                ->map(function ($r) {
                    $whatsapp = WhatsAppNormalizer::normalize($r->whatsapp ?? null);
                    if ($whatsapp === '') {
                        return null;
                    }
                    return [
                        'branch_id'     => (int) $r->branch_id,
                        'whatsapp'      => $whatsapp,
                        'location'      => $r->location,
                        'last_order_id' => (int) $r->last_order_id,
                        'last_order_at' => $r->last_order_at,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ];
                })
                ->filter()
                ->values()
                ->all();

            if (!empty($rows)) {
                OnlineUser::upsert(
                    $rows,
                    ['branch_id', 'whatsapp'],
                    ['location', 'last_order_id', 'last_order_at', 'updated_at']
                );
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw $exception;
        }
    }
}


