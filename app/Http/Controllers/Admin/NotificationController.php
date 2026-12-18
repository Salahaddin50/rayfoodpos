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
            new Middleware('permission:settings', only: ['update', 'testPush']),
            new Middleware('permission:push_notifications|dashboard|settings', only: ['customerTokenStats', 'broadcastCustomers']),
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
            $this->firebaseService->sendNotification($data, $tokens, 'test-notification');
        } catch (\Throwable $e) {
            return new JsonResponse([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

        return new JsonResponse([
            'status' => true,
            'message' => 'Test notification sent.',
        ]);
    }

    /**
     * Count registered customer PWA device tokens.
     */
    public function customerTokenStats(): JsonResponse
    {
        $count = CustomerDeviceToken::query()->count();

        return new JsonResponse([
            'status' => true,
            'count'  => $count,
        ]);
    }

    /**
     * Broadcast a push notification to all installed customer app devices.
     */
    public function broadcastCustomers(Request $request): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:120',
            'description' => 'required|string|max:500',
            'url'         => 'nullable|string|max:255',
        ]);

        $tokens = CustomerDeviceToken::query()
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($tokens)) {
            return new JsonResponse([
                'status'  => false,
                'message' => 'No customer app devices registered yet. Customers must open the installed app and allow notifications.',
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
            return new JsonResponse([
                'status'  => false,
                'message' => 'Send failed for all devices (' . $failed . '). Check Firebase settings and ask customers to reopen the installed app and allow notifications.',
                'count'   => count($tokens),
                'success' => $success,
                'failed'  => $failed,
            ], 422);
        }

        return new JsonResponse([
            'status'  => true,
            'message' => "Sent to {$success} device(s)" . ($failed > 0 ? ", {$failed} failed" : '') . '.',
            'count'   => count($tokens),
            'success' => $success,
            'failed'  => $failed,
        ]);
    }
}
