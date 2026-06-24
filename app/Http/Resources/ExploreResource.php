<?php

namespace App\Http\Resources ;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExploreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // Assuming you are using Spatie Media Library based on your previous controller
            'image' => $this->getFirstMediaUrl('explore_image') ?: asset('assets/theme/img/placeholder.png'),
             // Add these two lines:
            'category_id' => $this->category_id,
            'category_name' => $this->category?->title ?? '-', 
            'category_slug'   => $this->category?->slug ?? '-',    // 👈 add this
            'status' => $this->status,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}