<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Item;
use App\Models\ItemVariation;
use App\Models\OrderItem;

class CampaignItemRule
{
    public function usesExactItem(?Campaign $campaign): bool
    {
        if (!$campaign || !$campaign->free_item_id) {
            return false;
        }

        if ($campaign->free_item_variation_id) {
            return true;
        }

        return !$this->itemHasActiveVariations((int) $campaign->free_item_id);
    }

    public function applyLegacyCategoryFilter($ordersQuery, Campaign $campaign): void
    {
        if ($this->usesExactItem($campaign) || !$campaign->free_item_id) {
            return;
        }

        $freeItem = Item::with('category')->find($campaign->free_item_id);
        if (!$freeItem || !$freeItem->item_category_id) {
            return;
        }

        $ordersQuery->whereHas('orderItems', function ($query) use ($freeItem) {
            $query->whereHas('item', function ($itemQuery) use ($freeItem) {
                $itemQuery->where('item_category_id', $freeItem->item_category_id);
            });
        });
    }

    public function countPurchases($ordersQuery, Campaign $campaign): int
    {
        if (!$this->usesExactItem($campaign)) {
            return (int) $ordersQuery->count();
        }

        $count = 0;
        $orders = $ordersQuery->with('orderItems')->get();
        foreach ($orders as $order) {
            foreach ($order->orderItems as $line) {
                if ($this->lineQualifies($campaign, $line)) {
                    $count += max(0, (int) $line->quantity);
                }
            }
        }

        return $count;
    }

    public function lineQualifies(Campaign $campaign, OrderItem $line): bool
    {
        if ((int) $line->item_id !== (int) $campaign->free_item_id) {
            return false;
        }

        if ((float) $line->price <= 0) {
            return false;
        }

        if (!$campaign->free_item_variation_id) {
            return true;
        }

        return $this->lineHasVariation($line, (int) $campaign->free_item_variation_id);
    }

    public function freeItemPayload(?Campaign $campaign): ?array
    {
        if (!$campaign || !$campaign->free_item_id) {
            return null;
        }

        $item = $campaign->relationLoaded('freeItem') && $campaign->freeItem
            ? $campaign->freeItem
            : Item::with('category')->find($campaign->free_item_id);

        if (!$item) {
            return null;
        }

        if (!$item->relationLoaded('category')) {
            $item->load('category');
        }

        $variation = $this->variation($campaign);
        $size = $variation?->name;
        $displayName = $size ? ($item->name . ', ' . $size) : $item->name;

        return [
            'id' => $item->id,
            'name' => $displayName,
            'base_name' => $item->name,
            'size' => $size,
            'variation_id' => $variation?->id,
            'category_id' => $item->item_category_id,
            'category_name' => $item->category->name ?? null,
        ];
    }

    public function orderVariationJson(?Campaign $campaign): string
    {
        $variation = $campaign ? $this->variation($campaign) : null;
        if (!$variation) {
            return json_encode([]);
        }

        $variation->loadMissing('itemAttribute');

        return json_encode([[
            'id' => $variation->id,
            'item_id' => $variation->item_id,
            'item_attribute_id' => $variation->item_attribute_id,
            'variation_name' => $variation->itemAttribute->name ?? 'Size',
            'name' => $variation->name,
        ]]);
    }

    public function canRedeem(?Campaign $campaign): bool
    {
        if (!$campaign || !$campaign->free_item_id) {
            return false;
        }

        if ($campaign->free_item_variation_id && !$this->variation($campaign)) {
            return false;
        }

        return true;
    }

    private function variation(Campaign $campaign): ?ItemVariation
    {
        if (!$campaign->free_item_variation_id) {
            return null;
        }

        if ($campaign->relationLoaded('freeItemVariation') && $campaign->freeItemVariation) {
            return $campaign->freeItemVariation;
        }

        return ItemVariation::withTrashed()->with('itemAttribute')->find($campaign->free_item_variation_id);
    }

    private function itemHasActiveVariations(int $itemId): bool
    {
        $variations = ItemVariation::with('itemAttribute')
            ->where('item_id', $itemId)
            ->where('status', \App\Enums\Status::ACTIVE)
            ->get();

        $hasSize = $variations->contains(function ($variation) {
            $attributeName = strtolower(trim((string) optional($variation->itemAttribute)->name));
            return in_array($attributeName, ['size', 'ölçü', 'olcu', 'размер'], true);
        });

        return $hasSize || $variations->isNotEmpty();
    }

    private function lineHasVariation(OrderItem $line, int $variationId): bool
    {
        $variations = json_decode((string) $line->item_variations, true);
        if (!is_array($variations)) {
            return false;
        }

        foreach ($variations as $variation) {
            if (!is_array($variation)) {
                continue;
            }
            if ((int) ($variation['id'] ?? 0) === $variationId) {
                return true;
            }
        }

        return false;
    }
}
