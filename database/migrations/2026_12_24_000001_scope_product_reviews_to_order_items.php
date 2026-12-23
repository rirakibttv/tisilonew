<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->dropUnique('product_reviews_product_user_unique');
            $table->unique(['order_item_id', 'user_id'], 'product_reviews_item_user_unique');
        });
    }

    public function down(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->dropUnique('product_reviews_item_user_unique');
            $table->unique(['product_id', 'user_id'], 'product_reviews_product_user_unique');
        });
    }
};
