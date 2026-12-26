<?php

namespace App\Services;

use App\Models\CustomerDeviceToken;
use App\Models\OnlineUserSession;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class PushTokenService
{
    public function customerTokens(): array
    {
        if (!Schema::hasTable('customer_device_tokens')) {
            return [];
        }

        return CustomerDeviceToken::query()
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Customer PWA tokens that belong to a customer who is signed in now.
     * A token counts only when this device registered while signed in
     * and that WhatsApp still has an active customer session.
     */
    public function signedInCustomerTokens(): array
    {
        if (!Schema::hasTable('customer_device_tokens') || !Schema::hasTable('online_user_sessions')) {
            return [];
        }

        $signedInWhatsapps = OnlineUserSession::query()
            ->whereNotNull('whatsapp')
            ->where('whatsapp', '!=', '')
            ->distinct()
            ->pluck('whatsapp')
            ->filter()
            ->values();

        if ($signedInWhatsapps->isEmpty()) {
            return [];
        }

        return CustomerDeviceToken::query()
            ->whereNotNull('online_user_id')
            ->whereIn('whatsapp', $signedInWhatsapps)
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Flutter Android/iOS app devices (signed in or guest). Web PWA unchanged.
     */
    public function flutterAppCustomerTokens(): array
    {
        if (!Schema::hasTable('customer_device_tokens')) {
            return [];
        }

        return CustomerDeviceToken::query()
            ->whereIn('platform', ['flutter-android', 'flutter-ios'])
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Tokens that receive admin "customer app push": signed-in web/PWA + all native Flutter apps.
     */
    public function customerBroadcastTokens(): array
    {
        return array_values(array_unique(array_merge(
            $this->signedInCustomerTokens(),
            $this->flutterAppCustomerTokens()
        )));
    }

    public function excludeCustomerTokens(array $tokens): array
    {
        $customerTokens = array_flip($this->customerTokens());
        $kept = [];

        foreach ($tokens as $token) {
            $token = trim((string) $token);
            if ($token === '' || isset($customerTokens[$token]) || isset($kept[$token])) {
                continue;
            }
            $kept[$token] = $token;
        }

        return array_values($kept);
    }

    public function detachFromStaff(string $token): void
    {
        $token = trim($token);
        if ($token === '') {
            return;
        }

        $users = User::withoutGlobalScopes()
            ->where(function ($query) use ($token) {
                $query->where('web_token', $token)
                    ->orWhere('device_token', $token);
                if (Schema::hasColumn('users', 'web_tokens')) {
                    $query->orWhere('web_tokens', 'like', '%' . addcslashes($token, '%_\\') . '%');
                }
            })
            ->get();

        foreach ($users as $user) {
            $changed = false;

            if ((string) $user->web_token === $token) {
                $user->web_token = null;
                $changed = true;
            }

            if ((string) $user->device_token === $token) {
                $user->device_token = null;
                $changed = true;
            }

            $tokens = is_array($user->web_tokens) ? $user->web_tokens : [];
            $filtered = array_values(array_filter($tokens, function ($stored) use ($token) {
                return (string) $stored !== $token;
            }));

            if ($filtered !== array_values($tokens)) {
                $user->web_tokens = $filtered;
                $changed = true;
                if (empty($user->web_token) && !empty($filtered)) {
                    $user->web_token = $filtered[count($filtered) - 1];
                }
            }

            if ($changed) {
                $user->save();
            }
        }
    }

    public function detachFromCustomers(string $token): void
    {
        $token = trim($token);
        if ($token === '' || !Schema::hasTable('customer_device_tokens')) {
            return;
        }

        CustomerDeviceToken::where('token', $token)->delete();
    }
}
