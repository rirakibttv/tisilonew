<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;

class ReviewableOrderItems
{
    public function query(int $userId): Builder
    {
        return OrderItem::query()
            ->whereHas('order', fn ($query) => $query->where('user_id', $userId)->where('status', OrderStatus::Delivered->value))
            ->whereNotNull('order_items.product_id')
            ->whereNotExists(function ($query) use ($userId) {
                $query->selectRaw('1')->from('product_reviews as reviews')
                    ->join('order_items as reviewed_items', 'reviewed_items.id', '=', 'reviews.order_item_id')
                    ->where('reviews.user_id', $userId)
                    ->where('reviews.status', '!=', 'rejected')
                    ->whereColumn('reviewed_items.order_id', 'order_items.order_id')
                    ->whereColumn('reviewed_items.product_id', 'order_items.product_id');
            });
    }

    public function groups(int $userId): Builder
    {
        return $this->query($userId)->selectRaw('MIN(order_items.id) as id, order_items.order_id, order_items.product_id, SUM(order_items.quantity) as quantity')
            ->groupBy('order_items.order_id', 'order_items.product_id');
    }
}
