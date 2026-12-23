<?php

use App\Models\Order;
use App\Services\GuestOrderAccountLinker;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_guest')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('is_guest')->default(false)->after('phone')->index();
            });
        }

        $linker = app(GuestOrderAccountLinker::class);
        Order::query()
            ->whereNull('user_id')
            ->whereNotNull('customer_phone')
            ->orderBy('id')
            ->chunkById(500, function ($orders) use ($linker): void {
                foreach ($orders as $order) {
                    $linker->recordGuestOrder($order);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_guest')) {
            $guestIds = DB::table('users')->where('is_guest', true)->pluck('id');
            if ($guestIds->isNotEmpty()) {
                DB::table('orders')->whereIn('user_id', $guestIds)->update(['user_id' => null]);
                DB::table('users')->whereIn('id', $guestIds)->delete();
            }

            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex(['is_guest']);
                $table->dropColumn('is_guest');
            });
        }
    }
};
