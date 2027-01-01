<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_investors', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 32)->nullable()->index();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('fund_transactions', function (Blueprint $table): void {
            $table->foreignId('investor_id')->nullable()->after('fund_account_id')->constrained('accounting_investors')->nullOnDelete();
            $table->index(['investor_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::table('fund_transactions', function (Blueprint $table): void {
            $table->dropForeign(['investor_id']);
            $table->dropIndex(['investor_id', 'transaction_date']);
            $table->dropColumn('investor_id');
        });

        Schema::dropIfExists('accounting_investors');
    }
};
