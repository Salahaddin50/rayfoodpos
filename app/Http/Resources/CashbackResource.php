<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class CashbackResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                     => $this->id,
            'name'                   => $this->name,
            'slug'                   => $this->slug,
            'description'            => $this->description,
            'cashback_percent'       => $this->cashback_percent === null ? 0 : (float) $this->cashback_percent,
            'flat_cashback_percent'  => AppLibrary::flatAmountFormat($this->cashback_percent),
            'min_redeem_amount'      => $this->min_redeem_amount === null ? 0 : (float) $this->min_redeem_amount,
            'flat_min_redeem_amount' => AppLibrary::flatAmountFormat($this->min_redeem_amount ?? 0),
            'status'                 => $this->status,
            'convert_start_date'     => $this->start_date ? AppLibrary::datetime($this->start_date) : null,
            'convert_end_date'       => $this->end_date ? AppLibrary::datetime($this->end_date) : null,
            'start_date'             => $this->start_date,
            'end_date'               => $this->end_date,
        ];
    }
}
