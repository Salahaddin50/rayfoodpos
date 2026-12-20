<?php

namespace App\Http\Resources;


use Illuminate\Http\Resources\Json\JsonResource;

class CustomerStatesResource extends JsonResource
{
    public $info;

    public function __construct($info)
    {
        parent::__construct($info);
        $this->info = $info;
    }

    public function toArray($request)
    {
        return [
            "total_customers" => $this->info['total_customers'],
            "total_orders"    => $this->info['total_orders'] ?? $this->info['total_customers'],
            "total_amounts"   => $this->info['total_amounts'] ?? [],
            "times"           => $this->info['times']
        ];
    }
}
