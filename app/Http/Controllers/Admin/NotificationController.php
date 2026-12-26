<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\NotificationService;
use App\Http\Requests\NotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Services\FirebaseService;
use App\Services\PushTokenService;
use Illuminate\Routing\Controllers\Middleware;

class NotificationController extends AdminController
{
    private NotificationService $notificationService;
    private FirebaseService $firebaseService;

    public function __construct(NotificationService $notificationService, FirebaseService $firebaseService)
    {
        parent::__construct();
        $this->notificationService = $notificationService;
        $this->firebaseService = $firebaseService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:settings', only: ['update']),
            new Middleware('permission:push_notifications|dashboard|settings', only: ['customerTokenStats', 'broadcastCustomers', 'testPush']),
        ];
    }

    public function index(): \Illuminate\Http\Response | NotificationResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new NotificationResource($this->notificationService->list());
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(
        NotificationRequest $request
    ): \Illuminate\Http\Response | NotificationResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return new NotificationResource($this->notificationService->update($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    /**
     * Send a test push notification to the currently logged-in user (web/mobile token).
     */
    public function testPush(Request $request): JsonResponse
    {
        $user = $request->user();
        $webTokens = array_filter(array_merge(
            !empty($user->web_token) ? [$user->web_token] : [],
            is_array($user->web_tokens ?? null) ? $user->web_tokens : []
        ));
        $tokens = array_values(array_unique(array_filter(array_merge(
            $webTokens,
            [$user->device_token ?? null]
        ))));

        if (empty($tokens)) {
            return new JsonResponse([
                'status' => false,
                'message' => 'No device token found for this user. Please enable notifications in the browser first.',
            ], 422);
        }

        $data = (object) [
            'title' => 'Test Notification',
            'description' => 'Your push notification setup is working.',
            'image' => null,
        ];

        try {
            $result = $this->firebaseService->sendNotification($data, $tokens, 'test-notification');
        } catch (\Throwable $e) {
            return new JsonResponse([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

        $success = (int) ($result['success'] ?? 0);
        if ($success < 1) {
            return new JsonResponse([
                'status'  => false,
                'message' => 'Test failed for this device. Re-enable notifications in this browser/PWA and try again.',
                'success' => $success,
                'failed'  => (int) ($result['failed'] ?? 0),
            ], 422);
        }

        return new JsonResponse([
            'status'  => true,
            'message' => "Test notification sent to {$success} device(s).",
            'success' => $success,
        ]);
    }

    /**
     * Count customer PWA devices that belong to signed-in customers.
     */
    public function customerTokenStats(): JsonResponse
    {
        $count = count(app(PushTokenService::class)->signedInCustomerTokens());

        return new JsonResponse([
            'status'             => true,
            'count'              => $count,
            'customer_pwa_count' => $count,
            'admin_device_count' => 0,
        ]);
    }

    /**
     * Broadcast a push notification to signed-in customer PWA devices.
     */
    public function broadcastCustomers(Request $request): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:120',
            'description' => 'required|string|max:500',
            'url'         => 'nullable|string|max:255',
        ]);

        // Persist the Promo broadcast so signed-in customers can read it in the app inbox.
        try {
            app(\App\Services\CustomerPromoNotificationService::class)->record(
                (string) $request->input('title'),
                (string) $request->input('description'),
                $request->input('url') ?: '/online'
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to store customer promo notification', [
                'message' => $e->getMessage(),
            ]);
        }

        // Only devices that registered while the customer was signed in,
        // and whose WhatsApp still has an active customer session.
        $tokens = app(PushTokenService::class)->signedInCustomerTokens();
        $customerCount = count($tokens);

        if (empty($tokens)) {
            return new JsonResponse([
                'status'  => false,
                'message' => 'No signed-in customer devices are ready. The customer must sign in, open the app, and allow notifications.',
                'customer_pwa_count' => 0,
                'admin_device_count' => 0,
            ], 422);
        }

        $data = (object) [
            'title'       => $request->input('title'),
            'description' => $request->input('description'),
            'image'       => null,
            'url'         => $request->input('url') ?: '/online',
        ];

        try {
            $result = $this->firebaseService->sendNotification($data, $tokens, 'customer-broadcast');
        } catch (\Throwable $e) {
            return new JsonResponse([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);
        }

        $success = (int) ($result['success'] ?? 0);
        $failed  = (int) ($result['failed'] ?? 0);

        if ($success < 1) {
            $reason = !empty($result['last_error']) ? ' FCM error: ' . $result['last_error'] : '';
            return new JsonResponse([
                'status'  => false,
                'message' => 'Send failed for all signed-in customer devices (' . $failed . ').' . $reason,
                'count'   => count($tokens),
                'customer_pwa_count' => $customerCount,
                'admin_device_count' => 0,
                'success' => $success,
                'failed'  => $failed,
                'last_error' => $result['last_error'] ?? null,
            ], 422);
        }

        return new JsonResponse([
            'status'  => true,
            'message' => "Sent to {$success} signed-in customer device(s)" . ($failed > 0 ? ", {$failed} failed" : '') . '.',
            'count'   => count($tokens),
            'customer_pwa_count' => $customerCount,
            'admin_device_count' => 0,
            'success' => $success,
            'failed'  => $failed,
        ]);
    }
}
