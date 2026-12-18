<?php

namespace App\Http\Controllers\Admin;

use App\Models\CustomerDeviceToken;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\NotificationService;
use App\Http\Requests\NotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Services\FirebaseService;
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
     * Count registered customer PWA device tokens.
     */
    public function customerTokenStats(): JsonResponse
    {
        $count = CustomerDeviceToken::query()->count();

        // Staff/admin browser tokens (users.web_token/device_token) are a
        // separate bucket — they do NOT count as customer PWA devices.
        $adminCount = 0;
        try {
            $adminCount = \App\Models\User::query()
                ->where(function ($q) {
                    $q->whereNotNull('web_token')->where('web_token', '!=', '')
                      ->orWhereNotNull('device_token')->where('device_token', '!=', '');
                })
                ->count();
        } catch (\Throwable $e) {
            $adminCount = 0;
        }

        return new JsonResponse([
            'status'             => true,
            'count'              => $count,
            'customer_pwa_count' => $count,
            'admin_device_count' => $adminCount,
        ]);
    }

    /**
     * Broadcast a push notification to all registered customer PWA devices.
     */
    public function broadcastCustomers(Request $request): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:120',
            'description' => 'required|string|max:500',
            'url'         => 'nullable|string|max:255',
        ]);

        // All registered PWA/web push devices: customer PWA tokens plus
        // admin/staff tokens. Previously this only used customer tokens, so
        // a successfully saved admin/PWA token still produced a 422 and no
        // notification was ever sent to the device that was testing it.
        $customerTokens = CustomerDeviceToken::query()
            ->pluck('token')
            ->filter()
            ->values()
            ->all();

        $adminTokens = [];
        try {
            \App\Models\User::query()
                ->where(function ($q) {
                    $q->whereNotNull('web_token')->where('web_token', '!=', '')
                      ->orWhereNotNull('device_token')->where('device_token', '!=', '')
                      ->orWhereNotNull('web_tokens');
                })
                ->get(['web_token', 'device_token', 'web_tokens'])
                ->each(function ($user) use (&$adminTokens) {
                    if (!empty($user->web_token)) {
                        $adminTokens[] = $user->web_token;
                    }
                    if (!empty($user->device_token)) {
                        $adminTokens[] = $user->device_token;
                    }
                    if (is_array($user->web_tokens)) {
                        foreach ($user->web_tokens as $t) {
                            if (!empty($t)) {
                                $adminTokens[] = $t;
                            }
                        }
                    }
                });
        } catch (\Throwable $e) {
            $adminTokens = [];
        }

        $customerCount = count(array_unique($customerTokens));
        $adminCount    = count(array_unique($adminTokens));
        $tokens = array_values(array_unique(array_filter(array_merge($customerTokens, $adminTokens))));

        if (empty($tokens)) {
            return new JsonResponse([
                'status'  => false,
                'message' => 'No PWA devices registered yet (0 customer PWA, 0 admin). Open the PWA, tap "Enable notifications", allow, then send again.',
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
                'message' => 'Send failed for all PWA devices (' . $failed . ').' . $reason,
                'count'   => count($tokens),
                'customer_pwa_count' => $customerCount,
                'admin_device_count' => $adminCount,
                'success' => $success,
                'failed'  => $failed,
                'last_error' => $result['last_error'] ?? null,
            ], 422);
        }

        return new JsonResponse([
            'status'  => true,
            'message' => "Sent to {$success} PWA device(s) ({$customerCount} customer, {$adminCount} admin/staff)" . ($failed > 0 ? ", {$failed} failed" : '') . '.',
            'count'   => count($tokens),
            'customer_pwa_count' => $customerCount,
            'admin_device_count' => $adminCount,
            'success' => $success,
            'failed'  => $failed,
        ]);
    }
}
