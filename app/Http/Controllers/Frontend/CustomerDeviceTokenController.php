<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CustomerDeviceToken;
use App\Services\FirebaseService;
use App\Services\PushTokenService;
use App\Support\WhatsAppNormalizer;
use Illuminate\Http\Request;
use Throwable;

class CustomerDeviceTokenController extends Controller
{
    public function store(Request $request)
    {
        try {
            $request->validate([
                'token'     => 'required|string|min:20|max:512',
                'branch_id' => 'nullable|integer',
                'whatsapp'  => 'nullable|string|max:32',
                'platform'  => 'nullable|string|max:32',
            ]);

            $token = trim((string) $request->input('token'));
            $session = app(\App\Services\CustomerSessionService::class)->fromRequest($request);
            $whatsapp = $session['whatsapp'] ?? ($request->filled('whatsapp')
                ? WhatsAppNormalizer::normalize($request->input('whatsapp'))
                : null);
            $branchId = $request->input('branch_id') ?: ($session['branch_id'] ?? null);
            $onlineUserId = null;
            if ($session) {
                $onlineUserId = (int) $session['online_user']->id;
                if ($branchId && (int) $branchId !== (int) $session['branch_id']) {
                    $branchUser = \App\Models\OnlineUser::withoutGlobalScopes()
                        ->where('branch_id', $branchId)
                        ->where('whatsapp', $session['whatsapp'])
                        ->first();
                    $onlineUserId = $branchUser ? (int) $branchUser->id : $onlineUserId;
                }
            }

            $record = CustomerDeviceToken::updateOrCreate(
                ['token' => $token],
                [
                    'branch_id'      => $branchId,
                    'whatsapp'       => $whatsapp ?: null,
                    'online_user_id' => $onlineUserId,
                    'platform'       => $request->input('platform'),
                    'user_agent'     => substr((string) $request->userAgent(), 0, 512),
                    'last_seen_at'   => now(),
                ]
            );

            // A customer PWA token must not stay on a staff account, or new-order
            // alerts meant for the admin panel are delivered to that customer.
            app(PushTokenService::class)->detachFromStaff($token);

            return response([
                'status' => true,
                'id'     => $record->id,
            ]);
        } catch (Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function test(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required|string|min:20|max:512',
            ]);

            $token = trim((string) $request->input('token'));
            if (!CustomerDeviceToken::where('token', $token)->exists()) {
                return response([
                    'status'  => false,
                    'message' => 'This device token is not registered on the server. Tap Enable notifications first.',
                ], 422);
            }

            $result = (new FirebaseService())->sendNotification((object) [
                'title'       => 'Test notification',
                'description' => 'If you see this, push notifications work on this device.',
                'url'         => '/online',
            ], [$token], 'customer-broadcast');

            $ok = ($result['success'] ?? 0) > 0;

            return response([
                'status'  => $ok,
                'message' => $ok
                    ? 'Firebase accepted the message for this device.'
                    : 'Firebase rejected the message: ' . ($result['last_error'] ?? 'unknown error'),
                'result'  => $result,
            ], $ok ? 200 : 422);
        } catch (Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
