<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class AppBanner extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'app_banners';

    protected $fillable = ['title', 'link', 'sort', 'status'];

    protected $casts = [
        'id' => 'integer',
        'title' => 'string',
        'link' => 'string',
        'sort' => 'integer',
        'status' => 'integer',
    ];

    public function getImageAttribute(): string
    {
        if (!empty($this->getFirstMediaUrl('app-banner'))) {
            return $this->getFirstMediaUrl('app-banner');
        }

        return '';
    }
}
