<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CustomerDeviceToken;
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
            $whatsapp = $request->filled('whatsapp')
                ? WhatsAppNormalizer::normalize($request->input('whatsapp'))
                : null;

            $record = CustomerDeviceToken::updateOrCreate(
                ['token' => $token],
                [
                    'branch_id'    => $request->input('branch_id'),
                    'whatsapp'     => $whatsapp ?: null,
                    'platform'     => $request->input('platform'),
                    'user_agent'   => substr((string) $request->userAgent(), 0, 512),
                    'last_seen_at' => now(),
                ]
            );

            return response([
                'status' => true,
                'id'     => $record->id,
            ]);
        } catch (Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
