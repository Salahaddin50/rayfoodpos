<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\CustomerPromoNotificationService;
use App\Services\CustomerSessionService;
use Illuminate\Http\Request;

class CustomerPromoNotificationController extends Controller
{
    public function index(Request $request, CustomerSessionService $sessions, CustomerPromoNotificationService $notifications)
    {
        $session = $sessions->fromRequest($request);
        $whatsapp = $session['whatsapp'] ?? null;

        return response()->json([
            'status'       => true,
            'unread_count' => $notifications->unreadCount($whatsapp),
            'data'         => $notifications->listForWhatsapp($whatsapp),
        ]);
    }

    public function unreadCount(Request $request, CustomerSessionService $sessions, CustomerPromoNotificationService $notifications)
    {
        $session = $sessions->fromRequest($request);

        return response()->json([
            'status'       => true,
            'unread_count' => $notifications->unreadCount($session['whatsapp'] ?? null),
        ]);
    }

    public function markRead(Request $request, CustomerSessionService $sessions, CustomerPromoNotificationService $notifications)
    {
        $session = $sessions->fromRequest($request);
        if ($session) {
            $id = $request->filled('id') ? (int) $request->input('id') : null;
            $notifications->markRead($session['whatsapp'], $id ?: null);
        }

        $whatsapp = $session['whatsapp'] ?? null;

        return response()->json([
            'status'       => true,
            'unread_count' => $notifications->unreadCount($whatsapp),
            'data'         => $notifications->listForWhatsapp($whatsapp),
        ]);
    }
}
