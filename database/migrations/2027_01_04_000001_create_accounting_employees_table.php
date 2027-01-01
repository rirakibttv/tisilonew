<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_employees', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('designation')->nullable();
            $table->string('phone', 32)->nullable()->index();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('fund_transactions', function (Blueprint $table): void {
            $table->foreignId('employee_id')->nullable()->after('investor_id')->constrained('accounting_employees')->nullOnDelete();
            $table->index(['employee_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::table('fund_transactions', function (Blueprint $table): void {
            $table->dropForeign(['employee_id']);
            $table->dropIndex(['employee_id', 'transaction_date']);
            $table->dropColumn('employee_id');
        });

        Schema::dropIfExists('accounting_employees');
    }
};
