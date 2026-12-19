<?php

namespace App\Services;

use App\Enums\CampaignType;
use App\Enums\TaxType;
use App\Models\Campaign;
use App\Models\Item;
use App\Models\ItemVariation;
use App\Models\Order;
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

    public function orderQualifies(Campaign $campaign, Order $order): bool
    {
        if ((int) $campaign->type !== CampaignType::ITEM) {
            return true;
        }

        $order->loadMissing(['orderItems.item']);

        if ($this->usesExactItem($campaign)) {
            foreach ($order->orderItems as $line) {
                if ($this->lineQualifies($campaign, $line)) {
                    return true;
                }
            }

            return false;
        }

        if (!$campaign->free_item_id) {
            return true;
        }

        $freeItem = Item::find($campaign->free_item_id);
        if (!$freeItem || !$freeItem->item_category_id) {
            return true;
        }

        foreach ($order->orderItems as $line) {
            if ($line->item && (int) $line->item->item_category_id === (int) $freeItem->item_category_id) {
                return true;
            }
        }

        return false;
    }

    public function qualifyingSummary(Campaign $campaign, Order $order): string
    {
        if ((int) $campaign->type !== CampaignType::ITEM || !$this->orderQualifies($campaign, $order)) {
            return '';
        }

        $order->loadMissing(['orderItems.item']);
        $parts = [];

        if ($this->usesExactItem($campaign)) {
            $quantity = 0;
            foreach ($order->orderItems as $line) {
                if ($this->lineQualifies($campaign, $line)) {
                    $quantity += max(0, (int) $line->quantity);
                }
            }

            $name = $this->freeItemPayload($campaign)['name'] ?? '';
            return $quantity > 0 && $name !== '' ? ($quantity . ' × ' . $name) : '';
        }

        $freeItem = $campaign->free_item_id ? Item::find($campaign->free_item_id) : null;
        foreach ($order->orderItems as $line) {
            if (!$line->item) {
                continue;
            }
            if ($freeItem && $freeItem->item_category_id && (int) $line->item->item_category_id !== (int) $freeItem->item_category_id) {
                continue;
            }
            $parts[] = max(0, (int) $line->quantity) . ' × ' . $line->item->name;
        }

        return implode(', ', $parts);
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

    public function requestItemQualifies(Campaign $campaign, object|array $item): bool
    {
        $itemId = (int) $this->requestItemValue($item, 'item_id', 0);
        if ($itemId !== (int) $campaign->free_item_id) {
            return false;
        }

        $lineTotal = (float) $this->requestItemValue($item, 'total_price', 0);
        $unitPrice = (float) $this->requestItemValue($item, 'item_price', 0);
        if ($lineTotal <= 0 && $unitPrice <= 0) {
            return false;
        }

        if (!$campaign->free_item_variation_id) {
            return true;
        }

        return $this->requestItemHasVariation($item, (int) $campaign->free_item_variation_id);
    }

    public function requestItemUnitPrice(object|array $item): float
    {
        $quantity = max(1, (int) $this->requestItemValue($item, 'quantity', 1));
        $lineTotal = (float) $this->requestItemValue($item, 'total_price', 0);
        if ($lineTotal > 0) {
            return round($lineTotal / $quantity, 6);
        }

        return round(
            (float) $this->requestItemValue($item, 'item_price', 0)
            + (float) $this->requestItemValue($item, 'item_variation_total', 0)
            + (float) $this->requestItemValue($item, 'item_extra_total', 0),
            6
        );
    }

    public function matchingRequestItemUnitPrice(Campaign $campaign, $requestItems): float
    {
        if (!is_iterable($requestItems)) {
            return 0;
        }

        foreach ($requestItems as $item) {
            if ($this->requestItemQualifies($campaign, $item)) {
                return $this->requestItemUnitPrice($item);
            }
        }

        return 0;
    }

    /**
     * Make one matching pizza free on the bill.
     * A quantity of 2 becomes 1 paid pizza plus 1 free pizza.
     */
    public function makeOneMatchingUnitFree(Campaign $campaign, array $itemsArray): array
    {
        foreach ($itemsArray as $index => $line) {
            $probe = new OrderItem();
            $probe->item_id = $line['item_id'] ?? 0;
            $probe->price = $line['price'] ?? 0;
            $probe->item_variations = $line['item_variations'] ?? '[]';
            if (!$this->lineQualifies($campaign, $probe)) {
                continue;
            }

            $quantity = max(1, (int) ($line['quantity'] ?? 1));
            $unitPrice = $quantity > 0 ? ((float) ($line['total_price'] ?? 0) / $quantity) : 0;
            if ($unitPrice <= 0) {
                $unitPrice = (float) ($line['price'] ?? 0)
                    + (float) ($line['item_variation_total'] ?? 0)
                    + (float) ($line['item_extra_total'] ?? 0);
            }
            if ($unitPrice <= 0) {
                continue;
            }

            $freeLine = $line;
            $freeLine['quantity'] = 1;
            $freeLine['price'] = 0;
            $freeLine['discount'] = 0;
            $freeLine['tax_amount'] = 0;
            $freeLine['item_variation_total'] = 0;
            $freeLine['item_extra_total'] = 0;
            $freeLine['total_price'] = 0;
            $freeLine['instruction'] = 'Free - Campaign Reward';

            if ($quantity > 1) {
                $paidQuantity = $quantity - 1;
                $paidTotal = round($unitPrice * $paidQuantity, 6);
                $itemsArray[$index]['quantity'] = $paidQuantity;
                $itemsArray[$index]['total_price'] = $paidTotal;
                if ((int) ($line['tax_type'] ?? 0) === TaxType::PERCENTAGE) {
                    $itemsArray[$index]['tax_amount'] = ($paidTotal * (float) ($line['tax_rate'] ?? 0)) / 100;
                }
                $itemsArray[] = $freeLine;
            } else {
                $itemsArray[$index] = array_merge($line, $freeLine);
            }

            return [
                'items' => array_values($itemsArray),
                'amount' => round($unitPrice, 6),
                'applied' => true,
            ];
        }

        return [
            'items' => $itemsArray,
            'amount' => 0,
            'applied' => false,
        ];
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

    private function requestItemHasVariation(object|array $item, int $variationId): bool
    {
        $variations = $this->requestItemValue($item, 'item_variations', []);
        if (is_string($variations)) {
            $variations = json_decode($variations, true);
        }
        if (!is_array($variations)) {
            return false;
        }

        foreach ($variations as $variation) {
            $variationIdValue = is_array($variation)
                ? ($variation['id'] ?? 0)
                : (is_object($variation) ? ($variation->id ?? 0) : $variation);
            if ((int) $variationIdValue === $variationId) {
                return true;
            }
        }

        return false;
    }

    private function requestItemValue(object|array $item, string $key, mixed $default = null): mixed
    {
        if (is_array($item)) {
            return $item[$key] ?? $default;
        }

        return $item->{$key} ?? $default;
    }
}
