<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\CustomerSessionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    public function signup(Request $request, CustomerSessionService $sessions)
    {
        try {
            $request->validate([
                'phone'             => 'required|string|max:32',
                'branch_id'         => 'required|integer|exists:branches,id',
                'pin'               => 'required|string|regex:/^[0-9]{4}$/',
                'pin_confirmation'  => 'required|string|regex:/^[0-9]{4}$/',
            ]);

            $result = $sessions->signup(
                (string) $request->phone,
                (int) $request->branch_id,
                (string) $request->pin,
                (string) $request->pin_confirmation
            );

            return response()->json([
                'status'  => true,
                'message' => 'Signed up successfully.',
                'data'    => $result,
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

    public function signin(Request $request, CustomerSessionService $sessions)
    {
        try {
            $request->validate([
                'phone'     => 'required|string|max:32',
                'branch_id' => 'required|integer|exists:branches,id',
                'pin'       => 'required|string|regex:/^[0-9]{4}$/',
            ]);

            $result = $sessions->signin(
                (string) $request->phone,
                (int) $request->branch_id,
                (string) $request->pin
            );

            return response()->json([
                'status'  => true,
                'message' => 'Signed in successfully.',
                'data'    => $result,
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

    public function me(Request $request, CustomerSessionService $sessions)
    {
        $session = $sessions->fromRequest($request);
        if (!$session) {
            return response()->json([
                'status'  => false,
                'message' => 'Not signed in.',
            ], 401);
        }

        $branchId = (int) $request->input('branch_id', $session['branch_id']);
        $onlineUser = $session['online_user'];
        if ($branchId > 0 && $branchId !== (int) $onlineUser->branch_id) {
            $branchUser = \App\Models\OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $branchId)
                ->where('whatsapp', $session['whatsapp'])
                ->first();
            if ($branchUser) {
                $onlineUser = $branchUser;
            }
        }

        return response()->json([
            'status' => true,
            'data'   => $sessions->payload($onlineUser),
        ]);
    }

    public function logout(Request $request, CustomerSessionService $sessions)
    {
        $sessions->logout($request->header('X-Customer-Session'));

        return response()->json([
            'status'  => true,
            'message' => 'Signed out.',
        ]);
    }
}
