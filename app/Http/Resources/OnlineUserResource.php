<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OnlineUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'branch_id'     => $this->branch_id,
            'whatsapp'      => $this->whatsapp,
            'location'      => $this->location,
            'campaign_id'   => $this->campaign_id,
            'campaign_name' => $this->campaign ? $this->campaign->name : null,
            'campaign_joined_at' => $this->campaign_joined_at?->format('Y-m-d H:i:s'),
            'campaign_progress' => $this->campaign_progress,
            'cashback_id'   => $this->cashback_id,
            'cashback_name' => $this->cashback ? $this->cashback->name : null,
            'cashback_balance' => $this->cashback_balance === null ? 0 : (float) $this->cashback_balance,
            'cashback_status' => $this->cashback_status,
            'cashback_joined_at' => $this->cashback_joined_at?->format('Y-m-d H:i:s'),
            'cashback_progress' => $this->cashback_progress,
            'has_redeem_pin' => !empty($this->redeem_pin_hash),
            'last_order_id' => $this->last_order_id,
            'last_order_at' => $this->last_order_at,
        ];
    }
}


