<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_bonuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('accounting_employees')->cascadeOnDelete();
            $table->string('bonus_type', 120);
            $table->decimal('amount', 12, 2);
            $table->date('applicable_month')->nullable();
            $table->text('reason')->nullable();
            $table->text('private_notes')->nullable();
            $table->string('status', 20)->default('awarded');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'applicable_month', 'status'], 'accounting_bonuses_employee_month_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_bonuses');
    }
};
