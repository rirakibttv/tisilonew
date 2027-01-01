<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_expense_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->foreignId('parent_id')->nullable()->constrained('accounting_expense_categories')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['parent_id', 'sort_order']);
        });

        Schema::table('accounting_expenses', function (Blueprint $table): void {
            $table->foreignId('expense_category_id')->nullable()->after('category')->constrained('accounting_expense_categories')->nullOnDelete();
        });

        DB::table('accounting_expenses')->select('category')->distinct()->orderBy('category')->get()->each(function (object $row): void {
            $name = trim((string) $row->category);
            if ($name === '') {
                return;
            }

            $categoryId = DB::table('accounting_expense_categories')->insertGetId([
                'name' => mb_substr($name, 0, 160),
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('accounting_expenses')->where('category', $row->category)->update(['expense_category_id' => $categoryId]);
        });
    }

    public function down(): void
    {
        Schema::table('accounting_expenses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('expense_category_id');
        });

        Schema::dropIfExists('accounting_expense_categories');
    }
};
