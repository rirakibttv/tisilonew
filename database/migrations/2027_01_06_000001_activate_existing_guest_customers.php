<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('is_guest', true)
            ->update(['status' => 'active']);
    }

    public function down(): void
    {
        // Guest accounts remain active when rolling back application code.
    }
};
