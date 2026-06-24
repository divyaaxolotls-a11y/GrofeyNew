<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class StoreProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_variant_id',
        'store_id',
        'sku',
        'price',
        'special_price',
        'cost',
        'stock','price_per_unit',
         'mrp',
        'mrp_status',    // <--- ADD THIS
         'tax_percent'  
    ];
    protected $appends = ['price_exclude_tax','special_price_exclude_tax'];

    protected static function booted(): void
    {
        static::saved(function ($storeProductVariant) {
            $storeProductVariant->updateProductTotalQuantity();
        });

        static::deleted(function ($storeProductVariant) {
            $storeProductVariant->updateProductTotalQuantity();
        });
    }

    /**
     * Update the parent product's total_quantity based on all store product variants
     */
    protected function updateProductTotalQuantity(): void
    {
        if ($this->productVariant && $this->productVariant->product) {
            $product = $this->productVariant->product;
            
            // Calculate total quantity from all store product variants of this product
            $totalQuantity = $product->variants()
                ->join('store_product_variants', 'product_variants.id', '=', 'store_product_variants.product_variant_id')
                ->whereNull('store_product_variants.deleted_at')
                ->sum('store_product_variants.stock');
            
            $product->update(['total_quantity' => (int) $totalQuantity]);
        }
    }



    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

     private function getTaxAdjustedPrice($price): ?float
    {
        if ($price === null) {
            return null;
        }

        // Add these 3 lines:
        if (!empty($this->tax_percent) && $this->tax_percent > 0) {
            return $price + ($price * $this->tax_percent / 100);
        }

        if ($this->productVariant?->product?->is_inclusive_tax == 0 && $this->productVariant?->product?->taxClasses) {
            $totalTaxRate = $this->productVariant->product->taxClasses->sum(function ($taxClass) {

                return $taxClass->taxRates->sum('rate');
            });
            return $price + ($price * $totalTaxRate / 100);
        }

        return $price;
    }

    public function getCategoryCommissionAttribute()
    {
        return DB::table('store_product_variants')->select(['categories.id', 'categories.commission'])
            ->join('product_variants', 'store_product_variants.product_variant_id', '=', 'product_variants.id')
            ->join('products', 'product_variants.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('store_product_variants.id', $this->id)->first();
    }

    public function getPriceAttribute($value): ?float
    {
        return $this->getTaxAdjustedPrice($value);
    }

    public function getSpecialPriceAttribute($value): ?float
    {
        return $this->getTaxAdjustedPrice($value);
    }

    public function getPriceExcludeTaxAttribute(): float
    {
        return $this->attributes['price'];
    }
    public function getSpecialPriceExcludeTaxAttribute(): float
    {
        return $this->attributes['special_price'];
    }

    public static function scopeTaxPercentage($basePrice, $priceWithTax): float
    {
        if ($basePrice == 0) {
            return 0; // Avoid division by zero
        }

        $taxPercentage = (($priceWithTax - $basePrice) / $basePrice) * 100;

        return round($taxPercentage, 2); // Round to 2 decimal places
    }
}

