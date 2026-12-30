<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('product_variations', 'manage_stock')) {
            Schema::table('product_variations', function (Blueprint $table): void {
                $table->boolean('manage_stock')->default(true)->after('sale_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_variations', 'manage_stock')) {
            Schema::table('product_variations', function (Blueprint $table): void {
                $table->dropColumn('manage_stock');
            });
        }
    }
};
