<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PincodeDeliveryResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'            => $this->id,
            'pincode'       => $this->pincode,
            'city'          => $this->city ?? '',
            'normal_charge' => (float)$this->normal_charge,
            'quick_charge'  => (float)$this->quick_charge,
            'free_delivery_threshold' => (float)$this->price, // Price column is used as threshold
        ];
    }
}