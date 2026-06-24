<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class SpecialOfferBanner extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['status'];

    // Helper to get image URL
    public function getBannerImageUrlAttribute()
    {
        $media = $this->getFirstMediaUrl('banner_image');
        return $media ?: asset('assets/theme/img/placeholder.png');
    }
}