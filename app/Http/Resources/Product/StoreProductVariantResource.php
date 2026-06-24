<?php

namespace App\Http\Resources\Product;

use Illuminate\Http\Resources\Json\JsonResource;

class StoreProductVariantResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'sku' => $this->sku,
                 'price_per_unit' => $this->price_per_unit, // ✅ ADD THIS LINE
            'price' => $this->price,
            'special_price' => $this->special_price,
            'cost' => $this->cost,
            'stock' => $this->stock,
             'mrp' => $this->mrp, 
            'mrp_status' => $this->mrp_status,
            'tax' => $this->tax,
        ];
    }
}

