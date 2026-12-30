<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariation extends Model
{
    protected static function booted(): void
    {
        static::saving(function (ProductVariation $variation): void {
            if ($variation->manage_stock) {
                $variation->stock_status = (int) $variation->stock_quantity > 0 ? 'in_stock' : 'out_of_stock';
            }
        });
    }

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'purchase_price',
        'regular_price',
        'sale_price',
        'manage_stock',
        'stock_quantity',
        'low_stock_threshold',
        'stock_status',
        'image',
        'weight',
        'weight_unit',
        'status',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'manage_stock' => 'boolean',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'weight' => 'decimal:2',
            'status' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(
            AttributeValue::class,
            'attribute_value_product_variation',
            'product_variation_id',
            'attribute_value_id'
        )->withTimestamps();
    }

    public function vendorListingItems(): HasMany
    {
        return $this->hasMany(VendorListingItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
