<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Cashback;
use App\Models\CashbackActivity;
use App\Models\OnlineUser;
use App\Support\WhatsAppNormalizer;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Frontend\Concerns\ResolvesCustomerPromoIdentity;

class CashbackController extends Controller
{
    use ResolvesCustomerPromoIdentity;

    /**
     * List active cashbacks for frontend
     */
    public function index(Request $request)
    {
        try {
            $cashbacks = Cashback::where('status', Status::ACTIVE)
                ->where(function ($query) {
                    $query->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                })
                ->orderBy('name')
                ->get()
                ->map(function ($cashback) {
                    $percent = $cashback->cashback_percent;
                    if ($percent == floor((float) $percent)) {
                        $percent = (int) $percent;
                    }

                    return [
                        'id'               => $cashback->id,
                        'name'             => $cashback->name,
                        'description'      => $cashback->description,
                        'cashback_percent'  => $percent,
                    'min_redeem_amount' => (float) ($cashback->min_redeem_amount ?? 0),
                        'start_date'       => $cashback->start_date,
                        'end_date'         => $cashback->end_date,
                    ];
                });

            return response()->json([
                'status' => true,
                'data'   => $cashbacks,
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Join a cashback program (link user to cashback)
     */
    public function join(Request $request)
    {
        try {
            $identity = $this->promoIdentity($request);
            $request->validate([
                'cashback_id' => 'required|integer|exists:cashbacks,id',
                'phone'       => ($identity ? 'nullable' : 'required') . '|string|max:32',
                'branch_id'   => 'required|integer|exists:branches,id',
                'redeem_pin'  => 'nullable|string|regex:/^[0-9]{4}$/',
            ]);

            $whatsapp = $identity['whatsapp'] ?? WhatsAppNormalizer::normalize($request->phone);
            if ($whatsapp === '') {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid WhatsApp number',
                ], 422);
            }

            $cashback = Cashback::find($request->cashback_id);
            if (!$cashback || (int) $cashback->status !== Status::ACTIVE) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This cashback program is not available.',
                ], 422);
            }

            $now = now();
            if ($cashback->start_date && $cashback->start_date > $now) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This cashback program has not started yet.',
                ], 422);
            }
            if ($cashback->end_date && $cashback->end_date < $now) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This cashback program has ended.',
                ], 422);
            }

            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $request->branch_id)
                ->where('whatsapp', $whatsapp)
                ->with('cashback')
                ->first();

            if ($onlineUser && $onlineUser->cashback_id) {
                if ((int) $onlineUser->cashback_id === (int) $cashback->id) {
                    return response()->json([
                        'status'  => true,
                        'message' => 'You are already enrolled in this cashback!',
                        'data'    => [
                            'cashback_name'    => $cashback->name,
                            'cashback_percent' => (float) $cashback->cashback_percent,
                            'balance'          => (float) ($onlineUser->cashback_balance ?? 0),
                            'has_redeem_pin'   => app(\App\Services\OnlineUserService::class)->hasRedeemPin($onlineUser),
                        ],
                    ]);
                }

                return response()->json([
                    'status'  => false,
                    'message' => 'You are already enrolled in "' . ($onlineUser->cashback->name ?? 'another cashback') . '". Remove it first before joining another.',
                ], 422);
            }

            if (!$onlineUser) {
                $onlineUser = OnlineUser::create([
                    'branch_id' => $request->branch_id,
                    'whatsapp'  => $whatsapp,
                ]);
            }

            $balanceBefore = (float) ($onlineUser->cashback_balance ?? 0);
            $onlineUser->update([
                'cashback_id'        => $cashback->id,
                'cashback_balance'   => $onlineUser->cashback_balance ?? 0,
                'cashback_joined_at' => now(),
                'cashback_status'    => Status::ACTIVE,
            ]);

            // First PIN set at join time (ignored once a PIN exists).
            $pinService = app(\App\Services\OnlineUserService::class);
            if ($request->redeem_pin && !$pinService->hasRedeemPin($onlineUser->fresh())) {
                $pinService->setRedeemPin($onlineUser->fresh(), (string) $request->redeem_pin);
            }

            $onlineUser = $onlineUser->fresh();
            CashbackActivity::log(
                $onlineUser,
                CashbackActivity::TYPE_JOIN,
                $balanceBefore,
                (float) ($onlineUser->cashback_balance ?? 0),
                CashbackActivity::SOURCE_CUSTOMER,
                'Joined by customer',
                (int) $cashback->id
            );

            return response()->json([
                'status'  => true,
                'message' => 'Successfully joined the cashback program!',
                'data'    => [
                    'cashback_name'    => $cashback->name,
                    'cashback_percent' => (float) $cashback->cashback_percent,
                    'balance'          => (float) ($onlineUser->cashback_balance ?? 0),
                    'has_redeem_pin'   => $pinService->hasRedeemPin($onlineUser->fresh()),
                ],
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed',
                'errors'  => $exception->errors(),
            ], 422);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Get cashback status for a user
     */
    public function progress(Request $request)
    {
        try {
            $identity = $this->promoIdentity($request);
            $request->validate([
                'phone'     => ($identity ? 'nullable' : 'required') . '|string|max:32',
                'branch_id' => 'required|integer|exists:branches,id',
            ]);

            $whatsapp = $identity['whatsapp'] ?? WhatsAppNormalizer::normalize($request->phone);
            if ($whatsapp === '') {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid WhatsApp number',
                ], 422);
            }

            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $request->branch_id)
                ->where('whatsapp', $whatsapp)
                ->with('cashback')
                ->first();

            if (!$onlineUser || !$onlineUser->cashback_id || !$onlineUser->cashback) {
                return response()->json([
                    'status'  => true,
                    'message' => 'No cashback enrollment found',
                    'data'    => [
                        'cashback_id'    => null,
                        'has_redeem_pin' => app(\App\Services\OnlineUserService::class)->hasRedeemPin($onlineUser),
                        'activities'     => $onlineUser
                            ? CashbackActivity::listForOnlineUser((int) $onlineUser->id, 200)
                            : [],
                    ],
                ]);
            }

            $cashback = $onlineUser->cashback;
            $activities = CashbackActivity::listForOnlineUser((int) $onlineUser->id, 200);

            return response()->json([
                'status' => true,
                'data'   => [
                    'cashback_id'        => $cashback->id,
                    'cashback_name'      => $cashback->name,
                    'cashback_percent'   => (float) $cashback->cashback_percent,
                    'has_redeem_pin'     => app(\App\Services\OnlineUserService::class)->hasRedeemPin($onlineUser),
                    'balance'            => (float) ($onlineUser->cashback_balance ?? 0),
                    'min_redeem_amount'  => (float) ($cashback->min_redeem_amount ?? 0),
                    'can_redeem'         => (float) ($onlineUser->cashback_balance ?? 0) > 0
                        && (float) ($onlineUser->cashback_balance ?? 0) + 0.000001 >= (float) ($cashback->min_redeem_amount ?? 0)
                        && (int) $onlineUser->cashback_status === Status::ACTIVE,
                    'status'             => $onlineUser->cashback_status,
                    'cashback_joined_at' => $onlineUser->cashback_joined_at?->format('Y-m-d H:i:s'),
                    'description'        => $cashback->description,
                    'start_date'         => $cashback->start_date,
                    'end_date'           => $cashback->end_date,
                    'activities'         => $activities,
                ],
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed',
                'errors'  => $exception->errors(),
            ], 422);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
