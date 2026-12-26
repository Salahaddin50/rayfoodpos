<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AppBannerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'link' => $this->link ?? '',
            'sort' => (int) $this->sort,
            'status' => (int) $this->status,
            'image' => $this->image,
        ];
    }
}
