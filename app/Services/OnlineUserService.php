<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Source;
use App\Enums\Status;
use App\Models\Cashback;
use App\Models\CashbackActivity;
use App\Models\FrontendOrder;
use App\Models\OnlineUser;
use App\Models\Order;
use App\Support\WhatsAppNormalizer;
use App\Traits\DefaultAccessModelTrait;
use Exception;
use Illuminate\Support\Facades\DB;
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

            // Earn cashback for enrolled active users (idempotent per order).
            $this->applyCashbackFromOrder($order);
        } catch (\Throwable $e) {
            Log::warning('OnlineUser upsertFromOrder failed: ' . $e->getMessage());
        }
    }

    /**
     * Credit cashback balance from an order:
     * balance += (subtotal - discount) * cashback_percent / 100
     * Skips canceled/rejected orders and never double-credits the same order.
     */
    public function applyCashbackFromOrder(FrontendOrder|Order $order): void
    {
        try {
            $orderId = (int) ($order->id ?? 0);
            if ($orderId <= 0) {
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

            // Earn on food amount after discounts (exclude delivery/pickup fees).
            $base = max(0, (float) ($order->subtotal ?? 0) - (float) ($order->discount ?? 0));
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


