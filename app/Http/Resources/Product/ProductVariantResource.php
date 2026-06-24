<?php

namespace App\Http\Resources\Product;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductVariantResource extends JsonResource
{
    public function toArray($request): array
    {
        // Format attributes as key-value pairs
        $attributes = [];

        // Try to get the variant attributes directly from the variant
        if ($this->relationLoaded('attributes')) {
            foreach ($this->attributes as $attribute) {
                if ($attribute->attribute && $attribute->attributeValue) {
                    $attributeSlug = $attribute->attribute->slug;
                    $attributeValue = $attribute->attributeValue->title;
                    $attributes[$attributeSlug] = $attributeValue;
                }
            }
        } else {
            // If attributes aren't loaded, load them now
            $this->load(['attributes.attribute', 'attributes.attributeValue']);

            foreach ($this->attributes as $attribute) {
                if ($attribute->attribute && $attribute->attributeValue) {
                    $attributeSlug = $attribute->attribute->slug;
                    $attributeValue = $attribute->attributeValue->title;
                    $attributes[$attributeSlug] = $attributeValue;
                }
            }
        }

        $cartItem = $this->isInUserCart();
        $storeVariant = $this->storeProductVariants->first();

        // return [
        //     'id' => $this->id,
        //     'title' => $this->title,
        //     'slug' => $this->slug,
        //     'image' => $this->image ?? '',
        //     'weight' => (float)$this->weight ?? 0,
        //     'height' => (float)$this->height ?? 0,
        //     'breadth' => (float)$this->breadth ?? 0,
        //     'length' => (float)$this->length ?? 0,
        //     'availability' => $this->availability,
        //     'cart_item' => $cartItem,
        //     'barcode' => $this->barcode,
        //     'is_default' => $this->is_default,
        //     'price' => $this->storeProductVariants->first()->price ?? null,
        //     'special_price' => $this->storeProductVariants->first()->special_price ?? null,
        //     'mrp' => (float)($storeVariant->mrp ?? 0),
        //     'mrp_status' => (int)($storeVariant->mrp_status ?? 0),
        //     'tax_percent' => (float)($storeVariant->tax_percent ?? 0),
        //     'store_id' => $this->storeProductVariants->first()->store_id ?? null,
        //     'store_slug' => $this->storeProductVariants->first()->store->slug ?? null,
        //     'store_name' => $this->storeProductVariants->first()->store->name ?? null,
        //     'stock' => $this->storeProductVariants->first()->stock ?? null,
        //     'sku' => $this->storeProductVariants->first()->sku ?? null,
        //     'attributes' => $attributes,
        // ];
        
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'image' => $this->image ?? '',
            'measurement_unit' => $this->measurement_unit ?? 'qty',
            'weight' => (float)($this->weight ?? 0),
         'total_quantity' => (int)($this->product->total_quantity ?? 0),
             'quantity' => (float)($this->quantity ?? 0), 
            'height' => (float)($this->height ?? 0),
            'breadth' => (float)($this->breadth ?? 0),
            'length' => (float)($this->length ?? 0),
            'availability' => $this->availability,
            'cart_item' => $cartItem,
            'barcode' => $this->barcode,
            'is_default' => $this->is_default,

                        // 3. Now using the $storeVariant variable correctly
            'price' => (float)($storeVariant->price ?? 0),
            'special_price' => (float)($storeVariant->special_price ?? 0),
            'price_per_unit' => (float)($storeVariant->price_per_unit ?? 0), // ✅ ADD THIS LINE

            
            // These will now show values from your DB screenshot (12.00, 1, 2.00)
            'mrp' => (float)($storeVariant->mrp ?? 0),
            'mrp_status' => (int)($storeVariant->mrp_status ?? 0),
            'tax_percent' => (float)($storeVariant->tax_percent ?? 0),

            'store_id' => $storeVariant->store_id ?? null,
            'store_slug' => $storeVariant->store->slug ?? null,
            'store_name' => $storeVariant->store->name ?? null,
            'stock' => $storeVariant->stock ?? 0,
            'sku' => $storeVariant->sku ?? null,
            'attributes' => $attributes,
        ];
    }
}
