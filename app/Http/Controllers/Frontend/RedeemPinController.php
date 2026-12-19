<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\OnlineUser;
use App\Services\OnlineUserService;
use App\Support\WhatsAppNormalizer;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RedeemPinController extends Controller
{
    /**
     * Set the customer's redeem PIN for a WhatsApp number.
     * If a PIN already exists, the current PIN is required to change it.
     * Staff can clear a forgotten PIN from Online Users, after which the
     * customer sets a new one here.
     */
    public function set(Request $request)
    {
        try {
            $request->validate([
                'phone'       => 'required|string|max:32',
                'branch_id'   => 'required|integer|exists:branches,id',
                'pin'         => 'required|string|regex:/^[0-9]{4}$/',
                'current_pin' => 'nullable|string|max:4',
            ]);

            $whatsapp = WhatsAppNormalizer::normalize($request->phone);
            if ($whatsapp === '') {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid WhatsApp number',
                ], 422);
            }

            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $request->branch_id)
                ->where('whatsapp', $whatsapp)
                ->first();

            if (!$onlineUser) {
                $onlineUser = OnlineUser::create([
                    'branch_id' => $request->branch_id,
                    'whatsapp'  => $whatsapp,
                ]);
            }

            $service = app(OnlineUserService::class);
            if ($service->hasRedeemPin($onlineUser)) {
                $current = (string) ($request->current_pin ?? '');
                if ($current === '' || !Hash::check($current, $onlineUser->redeem_pin_hash)) {
                    return response()->json([
                        'status'  => false,
                        'message' => 'Enter your current PIN to change it, or ask branch staff to reset it.',
                    ], 422);
                }
            }

            $service->setRedeemPin($onlineUser, (string) $request->pin);

            return response()->json([
                'status' => true,
                'message' => 'Redeem PIN set successfully.',
                'data'   => ['has_redeem_pin' => true],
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
