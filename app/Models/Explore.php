<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Add this
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Explore extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['status', 'category_id'];

    public function getExploreImageAttribute()
    {
        return $this->getFirstMediaUrl('explore_image');
    }

    // 2. Add the relationship
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}