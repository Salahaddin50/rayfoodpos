<?php

namespace App\Services;

use App\Models\CustomerPromoNotification;
use App\Models\CustomerPromoNotificationRead;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CustomerPromoNotificationService
{
    public function record(string $title, string $description, ?string $url): ?CustomerPromoNotification
    {
        if (!Schema::hasTable('customer_promo_notifications')) {
            return null;
        }

        return CustomerPromoNotification::query()->create([
            'title'       => $title,
            'description' => $description,
            'url'         => $url ?: null,
        ]);
    }

    public function listForWhatsapp(?string $whatsapp): Collection
    {
        if (!$whatsapp || !Schema::hasTable('customer_promo_notifications')) {
            return collect();
        }

        $readIds = $this->readIds($whatsapp);

        return CustomerPromoNotification::query()
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (CustomerPromoNotification $notification) use ($readIds) {
                return [
                    'id'          => (int) $notification->id,
                    'title'       => (string) $notification->title,
                    'description' => (string) $notification->description,
                    'url'         => (string) ($notification->url ?? ''),
                    'created_at'  => optional($notification->created_at)?->toIso8601String(),
                    'read'        => $readIds->contains((int) $notification->id),
                ];
            })
            ->values();
    }

    public function unreadCount(?string $whatsapp): int
    {
        if (!$whatsapp || !Schema::hasTable('customer_promo_notifications')) {
            return 0;
        }

        $readIds = $this->readIds($whatsapp);

        return CustomerPromoNotification::query()
            ->when($readIds->isNotEmpty(), function ($query) use ($readIds) {
                $query->whereNotIn('id', $readIds);
            })
            ->count();
    }

    public function markRead(string $whatsapp, ?int $notificationId = null): void
    {
        if ($whatsapp === '' || !Schema::hasTable('customer_promo_notification_reads')) {
            return;
        }

        $query = CustomerPromoNotification::query()->orderBy('id');
        if ($notificationId) {
            $query->where('id', $notificationId);
        }

        $now = now();
        foreach ($query->pluck('id') as $id) {
            CustomerPromoNotificationRead::query()->firstOrCreate(
                [
                    'customer_promo_notification_id' => (int) $id,
                    'whatsapp'                       => $whatsapp,
                ],
                ['read_at' => $now]
            );
        }
    }

    private function readIds(string $whatsapp): Collection
    {
        if (!Schema::hasTable('customer_promo_notification_reads')) {
            return collect();
        }

        return CustomerPromoNotificationRead::query()
            ->where('whatsapp', $whatsapp)
            ->pluck('customer_promo_notification_id')
            ->map(fn ($id) => (int) $id);
    }
}
