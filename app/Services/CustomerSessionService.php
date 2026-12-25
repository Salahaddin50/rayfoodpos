<?php

namespace App\Services;

use App\Models\OnlineUser;
use App\Models\OnlineUserSession;
use App\Support\WhatsAppNormalizer;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerSessionService
{
    public function signup(string $phone, int $branchId, string $pin, string $pinConfirmation): array
    {
        $whatsapp = $this->requireWhatsapp($phone);
        $this->assertPinFormat($pin);

        if ($pin !== $pinConfirmation) {
            throw new Exception('PIN and repeat PIN do not match.', 422);
        }

        $onlineUser = $this->findOrCreate($whatsapp, $branchId);
        $pinService = app(OnlineUserService::class);

        if ($pinService->hasRedeemPin($onlineUser)) {
            throw new Exception('This number already has a PIN. Please sign in.', 422);
        }

        $pinService->setRedeemPin($onlineUser, $pin);
        $this->copyPinToBranchesWithoutPin($whatsapp, $onlineUser->fresh()->redeem_pin_hash);

        return $this->issue($onlineUser->fresh());
    }

    public function signin(string $phone, int $branchId, string $pin): array
    {
        $whatsapp = $this->requireWhatsapp($phone);
        $this->assertPinFormat($pin);

        $onlineUser = OnlineUser::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('whatsapp', $whatsapp)
            ->first();

        $pinService = app(OnlineUserService::class);
        if (!$onlineUser || !$pinService->hasRedeemPin($onlineUser)) {
            throw new Exception('No PIN is set for this number yet. Please sign up.', 422);
        }

        $this->assertSigninPin($onlineUser, $pin);
        $this->copyPinToBranchesWithoutPin($whatsapp, $onlineUser->redeem_pin_hash);

        return $this->issue($onlineUser);
    }

    public function logout(?string $token): void
    {
        $token = trim((string) $token);
        if ($token === '') {
            return;
        }

        OnlineUserSession::query()
            ->where('token_hash', $this->hashToken($token))
            ->delete();
    }

    public function revokeForWhatsapp(?string $whatsapp): void
    {
        $whatsapp = WhatsAppNormalizer::normalize($whatsapp);
        if ($whatsapp === '') {
            return;
        }

        OnlineUserSession::query()->where('whatsapp', $whatsapp)->delete();
    }

    /**
     * @return array{whatsapp: string, branch_id: int, online_user: OnlineUser}|null
     */
    public function fromRequest(Request $request): ?array
    {
        $token = trim((string) $request->header('X-Customer-Session', ''));
        if ($token === '') {
            return null;
        }

        $session = OnlineUserSession::query()
            ->where('token_hash', $this->hashToken($token))
            ->first();

        if (!$session) {
            return null;
        }

        $onlineUser = OnlineUser::withoutGlobalScopes()
            ->where('whatsapp', $session->whatsapp)
            ->where('branch_id', $session->branch_id)
            ->first();

        if (!$onlineUser || !app(OnlineUserService::class)->hasRedeemPin($onlineUser)) {
            $session->delete();
            return null;
        }

        $session->update(['last_seen_at' => now()]);

        return [
            'whatsapp'    => $session->whatsapp,
            'branch_id'   => (int) $session->branch_id,
            'online_user' => $onlineUser,
        ];
    }

    public function payload(OnlineUser $onlineUser): array
    {
        return [
            'whatsapp'       => $onlineUser->whatsapp,
            'branch_id'      => (int) $onlineUser->branch_id,
            'online_user_id' => (int) $onlineUser->id,
            'has_redeem_pin' => app(OnlineUserService::class)->hasRedeemPin($onlineUser),
        ];
    }

    private function issue(OnlineUser $onlineUser): array
    {
        $token = Str::random(64);

        OnlineUserSession::create([
            'whatsapp'     => $onlineUser->whatsapp,
            'branch_id'    => $onlineUser->branch_id,
            'token_hash'   => $this->hashToken($token),
            'last_seen_at' => now(),
        ]);

        return [
            'token' => $token,
            'user'  => $this->payload($onlineUser),
        ];
    }

    private function findOrCreate(string $whatsapp, int $branchId): OnlineUser
    {
        $onlineUser = OnlineUser::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('whatsapp', $whatsapp)
            ->first();

        if ($onlineUser) {
            return $onlineUser;
        }

        return OnlineUser::create([
            'branch_id' => $branchId,
            'whatsapp'  => $whatsapp,
        ]);
    }

    private function copyPinToBranchesWithoutPin(string $whatsapp, ?string $hash): void
    {
        if (!$hash) {
            return;
        }

        OnlineUser::withoutGlobalScopes()
            ->where('whatsapp', $whatsapp)
            ->where(function ($query) {
                $query->whereNull('redeem_pin_hash')->orWhere('redeem_pin_hash', '');
            })
            ->update(['redeem_pin_hash' => $hash]);
    }

    private function assertSigninPin(OnlineUser $onlineUser, string $pin): void
    {
        $suffix = $onlineUser->branch_id . ':' . md5($onlineUser->whatsapp);
        $lockKey = 'customer_signin_lock:' . $suffix;
        if (Cache::has($lockKey)) {
            throw new Exception('Too many incorrect PIN attempts. Please try again in 30 minutes or ask branch staff to reset your PIN.', 422);
        }

        if (!Hash::check($pin, $onlineUser->redeem_pin_hash)) {
            $attemptsKey = 'customer_signin_attempts:' . $suffix;
            $attempts = (int) Cache::get($attemptsKey, 0) + 1;
            if ($attempts >= 5) {
                Cache::put($lockKey, 1, now()->addMinutes(30));
                Cache::forget($attemptsKey);
                throw new Exception('Too many incorrect PIN attempts. Please try again in 30 minutes or ask branch staff to reset your PIN.', 422);
            }
            Cache::put($attemptsKey, $attempts, now()->addMinutes(30));
            throw new Exception('Incorrect PIN.', 422);
        }

        Cache::forget('customer_signin_attempts:' . $suffix);
        Cache::forget($lockKey);
    }

    private function requireWhatsapp(string $phone): string
    {
        $whatsapp = WhatsAppNormalizer::normalize($phone);
        if ($whatsapp === '') {
            throw new Exception('Invalid WhatsApp number', 422);
        }

        return $whatsapp;
    }

    private function assertPinFormat(string $pin): void
    {
        if (!preg_match('/^[0-9]{4}$/', $pin)) {
            throw new Exception('PIN must be 4 digits.', 422);
        }
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
