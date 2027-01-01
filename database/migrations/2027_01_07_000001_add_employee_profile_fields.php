<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_employees', function (Blueprint $table): void {
            $table->date('joining_date')->nullable()->after('department_id');
            $table->decimal('basic_salary', 12, 2)->nullable()->after('joining_date');
            $table->string('nid_number', 32)->nullable()->after('basic_salary');
            $table->string('bank_name', 150)->nullable()->after('nid_number');
            $table->string('bank_account_no', 100)->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('accounting_employees', function (Blueprint $table): void {
            $table->dropColumn(['joining_date', 'basic_salary', 'nid_number', 'bank_name', 'bank_account_no']);
        });
    }
};
