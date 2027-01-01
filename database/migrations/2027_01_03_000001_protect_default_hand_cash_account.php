<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_accounts', function (Blueprint $table): void {
            $table->boolean('is_system')->default(false)->after('is_active');
        });

        $matchingAccounts = DB::table('fund_accounts')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['hand cash']);

        if ((clone $matchingAccounts)->exists()) {
            $matchingAccounts->update(['is_system' => true]);

            return;
        }

        DB::table('fund_accounts')->insert([
            'name' => 'Hand Cash',
            'type' => 'cash',
            'opening_balance' => 0,
            'is_active' => true,
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('fund_accounts', function (Blueprint $table): void {
            $table->dropColumn('is_system');
        });
    }
};
