<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\ShippingRegion;
use App\Models\VendorListingItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ShippingRateService
{
    /**
     * @param  Collection<string, array<string, mixed>>  $cart
     * @return Collection<int, array<string, mixed>>
     */
    public function quotesForCart(Collection $cart): Collection
    {
        $productIds = $cart->pluck('product_id')->filter()->unique()->values();
        $products = Product::query()
            ->with('shippingClass:id,name,code,is_active,default_region_id')
            ->whereIn('id', $productIds)
            ->get(['id', 'name', 'shipping_class_id', 'weight', 'weight_unit'])
            ->keyBy('id');

        $listingItems = VendorListingItem::query()
            ->with(['listing.shippingClass:id,name,code,is_active,default_region_id', 'productVariation:id,weight,weight_unit'])
            ->whereIn('id', $cart->pluck('vendor_listing_item_id')->filter()->unique())
            ->get(['id', 'vendor_listing_id', 'product_variation_id'])
            ->keyBy('id');

        $variationIds = $cart->pluck('product_variation_id')->filter()->unique();
        $variations = ProductVariation::query()
            ->whereIn('id', $variationIds)
            ->get(['id', 'weight', 'weight_unit'])
            ->keyBy('id');

        $resolvedLines = $cart->map(function (array $line) use ($products, $listingItems, $variations): array {
            $product = $products->get((int) ($line['product_id'] ?? 0));
            $listingItem = $listingItems->get((int) ($line['vendor_listing_item_id'] ?? 0));
            $listingClass = $listingItem?->listing?->shippingClass;
            $shippingClass = $listingClass ?: $product?->shippingClass;
            $variation = $listingItem?->productVariation
                ?: $variations->get((int) ($line['product_variation_id'] ?? 0));
            $weight = $variation?->weight ?? $product?->weight;
            $unit = $variation?->weight !== null ? $variation->weight_unit : $product?->weight_unit;
            $weightKg = $weight === null ? null : ((float) $weight / (($unit ?? 'kg') === 'g' ? 1000 : 1));
            $isFreeShipping = $shippingClass && in_array(
                str($shippingClass->code ?: $shippingClass->name)->slug()->value(),
                ['free', 'free-shipping', 'shipping-free'],
                true,
            );

            return [
                'line' => $line,
                'shipping_class_id' => $shippingClass?->is_active ? $shippingClass->getKey() : null,
                'shipping_class' => $shippingClass?->name,
                'free_shipping' => $isFreeShipping,
                'weight_kg' => $weightKg,
                'quantity' => max(1, (int) ($line['quantity'] ?? 1)),
            ];
        });

        $missingClass = $resolvedLines->first(fn (array $resolved): bool => ! $resolved['shipping_class_id']);
        if ($missingClass) {
            throw ValidationException::withMessages([
                'shipping_region_id' => ($missingClass['line']['name'] ?? 'একটি পণ্য').'–এর Shipping Class নির্ধারণ করা নেই।',
            ]);
        }

        $missingWeight = $resolvedLines->first(fn (array $resolved): bool => ! $resolved['free_shipping']
            && (! is_numeric($resolved['weight_kg']) || $resolved['weight_kg'] <= 0));
        if ($missingWeight) {
            throw ValidationException::withMessages([
                'shipping_region_id' => ($missingWeight['line']['name'] ?? 'একটি পণ্য').'–এর সঠিক Weight দিন, যাতে শিপিং চার্জ হিসাব করা যায়।',
            ]);
        }

        $classTotals = $resolvedLines
            ->reject(fn (array $resolved): bool => $resolved['free_shipping'])
            ->groupBy('shipping_class_id')
            ->map(fn (Collection $lines): array => [
                'quantity' => (int) $lines->sum('quantity'),
                'weight_kg' => (float) $lines->sum(fn (array $resolved): float => (float) $resolved['weight_kg'] * $resolved['quantity']),
            ]);
        $classIds = $classTotals->keys();
        $freeBreakdown = $resolvedLines
            ->filter(fn (array $resolved): bool => $resolved['free_shipping'])
            ->map(fn (array $resolved): array => [
                'shipping_class_id' => $resolved['shipping_class_id'],
                'shipping_class' => $resolved['shipping_class'],
                'quantity' => $resolved['quantity'],
                'total_weight_kg' => is_numeric($resolved['weight_kg']) ? round((float) $resolved['weight_kg'] * $resolved['quantity'], 3) : 0,
                'chargeable_weight_kg' => 0,
                'inside_city' => false,
                'first_kg_charge' => 0,
                'additional_kg_charge' => 0,
                'amount' => 0,
                'partner_id' => null,
                'partner' => 'Free Shipping',
                'estimated_min_days' => 1,
                'estimated_max_days' => 3,
            ])->values();

        return ShippingRegion::query()
            ->active()
            ->with(['rates' => fn ($query) => $query
                ->where('is_active', true)
                ->whereNotNull('shipping_partner_id')
                ->whereIn('shipping_class_id', $classIds)
                ->with(['shippingClass:id,name,default_region_id', 'partner:id,name,estimated_min_days,estimated_max_days,inside_city_first_kg_charge,outside_city_first_kg_charge,additional_kg_charge'])])
            ->orderBy('sort_order')
            ->orderBy('division')
            ->orderBy('district')
            ->orderBy('upazila')
            ->get()
            ->mapWithKeys(function (ShippingRegion $region) use ($classTotals, $freeBreakdown): array {
                $rates = $region->rates->keyBy('shipping_class_id');
                if ($classTotals->keys()->contains(fn ($classId): bool => ! $rates->has($classId))) {
                    return [];
                }

                $paidBreakdown = $classTotals->map(function (array $totals, int $classId) use ($rates, $region): array {
                    $rate = $rates->get($classId);
                    $partner = $rate->partner;
                    $insideCity = (int) $rate->shippingClass->default_region_id === (int) $region->getKey();
                    $firstKgCharge = (float) ($insideCity
                        ? $partner?->inside_city_first_kg_charge
                        : $partner?->outside_city_first_kg_charge);
                    $additionalKgCharge = (float) ($partner?->additional_kg_charge ?? 0);
                    $chargeableKg = max(1, (int) ceil(round($totals['weight_kg'], 6)));
                    $amount = $firstKgCharge + max(0, $chargeableKg - 1) * $additionalKgCharge;
                    $minimumDays = max(1, (int) ($partner?->estimated_min_days ?? 1));
                    $maximumDays = max($minimumDays, (int) ($partner?->estimated_max_days ?? 3));

                    return [
                        'shipping_class_id' => $classId,
                        'shipping_class' => $rate->shippingClass->name,
                        'quantity' => $totals['quantity'],
                        'total_weight_kg' => round($totals['weight_kg'], 3),
                        'chargeable_weight_kg' => $chargeableKg,
                        'inside_city' => $insideCity,
                        'first_kg_charge' => $firstKgCharge,
                        'additional_kg_charge' => $additionalKgCharge,
                        'amount' => round($amount, 2),
                        'partner_id' => $rate->shipping_partner_id,
                        'partner' => $partner?->name,
                        'estimated_min_days' => $minimumDays,
                        'estimated_max_days' => $maximumDays,
                    ];
                })->values();
                $breakdown = $freeBreakdown->concat($paidBreakdown)->values();

                $partnerIds = $breakdown->pluck('partner_id')->filter()->unique();

                return [$region->id => [
                    'region_id' => $region->id,
                    'name' => $region->full_name,
                    'division' => $region->division,
                    'district' => $region->district,
                    'upazila' => $region->upazila,
                    'postal_code' => $region->postal_code,
                    'amount' => round((float) $breakdown->sum('amount'), 2),
                    'estimated_min_days' => (int) $breakdown->max('estimated_min_days'),
                    'estimated_max_days' => (int) $breakdown->max('estimated_max_days'),
                    'partner_id' => $partnerIds->count() === 1 ? (int) $partnerIds->first() : null,
                    'partners' => $breakdown->pluck('partner')->filter()->unique()->values()->all(),
                    'breakdown' => $breakdown->all(),
                ]];
            });
    }
}
