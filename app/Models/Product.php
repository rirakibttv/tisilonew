<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            $user = auth()->user();

            if ($user?->role === UserRole::Employee) {
                $product->created_by_user_id ??= $user->getKey();
                $product->created_by_employee_id ??= $user->employee?->getKey();
            }
        });

        static::saving(function (Product $product): void {
            if ($product->manage_stock) {
                $product->stock_status = (int) $product->stock_quantity > 0 ? 'in_stock' : 'out_of_stock';
            }
        });
    }

    protected $fillable = [
        'name',
        'source_url',
        'slug',
        'product_type',
        'brand_id',
        'category_id',
        'sku',
        'barcode',
        'purchase_price',
        'regular_price',
        'sale_price',
        'manage_stock',
        'stock_quantity',
        'low_stock_threshold',
        'stock_status',
        'short_description',
        'description',
        'specifications',
        'featured_image',
        'gallery_images',
        'shipping_class_id',
        'weight',
        'weight_unit',
        'length',
        'width',
        'height',
        'status',
        'featured',
        'sort_order',
        'seo_title',
        'meta_description',
        'meta_keywords',
        'submitted_by_vendor_id',
        'created_by_user_id',
        'created_by_employee_id',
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

            'gallery_images' => 'array',
            'specifications' => 'array',

            'weight' => 'decimal:2',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',

            'featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function shippingClass(): BelongsTo
    {
        return $this->belongsTo(ShippingClass::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductTag::class,
            'product_product_tag',
            'product_id',
            'product_tag_id'
        )->withTimestamps();
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(
            Attribute::class,
            'attribute_product',
            'product_id',
            'attribute_id'
        )->withTimestamps();
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class);
    }

    public function vendorListings(): HasMany
    {
        return $this->hasMany(VendorListing::class);
    }

    public function submittedByVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'submitted_by_vendor_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function createdByEmployee(): BelongsTo
    {
        return $this->belongsTo(AccountingEmployee::class, 'created_by_employee_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function flashSaleItems(): HasMany
    {
        return $this->hasMany(FlashSaleItem::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->published();
    }

    public function scopeWithReviewSummary(Builder $query): Builder
    {
        return $query
            ->withAvg('approvedReviews as review_rating', 'rating')
            ->withCount('approvedReviews as review_count');
    }

    public function landingPages(): BelongsToMany
    {
        return $this->belongsToMany(LandingPage::class)
            ->withPivot('sort_order')
            ->withTimestamps();
    }
}
