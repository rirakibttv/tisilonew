<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
        });

        Schema::create('accounting_departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('access_role_id')->constrained('rbac_roles')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('accounting_employees', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('user_id')->constrained('accounting_departments')->restrictOnDelete();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('created_by_user_id')->nullable()->after('submitted_by_vendor_id')->constrained('users')->nullOnDelete();
            $table->index(['created_by_user_id', 'created_at']);
            $table->foreignId('created_by_employee_id')->nullable()->after('created_by_user_id')->constrained('accounting_employees')->nullOnDelete();
            $table->index(['created_by_employee_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign(['created_by_employee_id']);
            $table->dropIndex(['created_by_employee_id', 'created_at']);
            $table->dropColumn('created_by_employee_id');
            $table->dropForeign(['created_by_user_id']);
            $table->dropIndex(['created_by_user_id', 'created_at']);
            $table->dropColumn('created_by_user_id');
        });

        Schema::table('accounting_employees', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::dropIfExists('accounting_departments');

        if (! \Illuminate\Support\Facades\DB::table('users')->whereNull('email')->exists()) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('email')->nullable(false)->change();
            });
        }
    }
};
