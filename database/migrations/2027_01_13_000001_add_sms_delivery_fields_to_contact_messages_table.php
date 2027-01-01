<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->string('channel', 20)->default('contact')->after('message')->index();
            $table->string('delivery_status', 20)->nullable()->after('channel')->index();
            $table->string('provider', 50)->nullable()->after('delivery_status');
            $table->string('provider_message_id', 150)->nullable()->after('provider');
            $table->timestamp('sent_at')->nullable()->after('provider_message_id');
            $table->text('failure_reason')->nullable()->after('sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropIndex(['channel']);
            $table->dropIndex(['delivery_status']);
            $table->dropColumn([
                'channel',
                'delivery_status',
                'provider',
                'provider_message_id',
                'sent_at',
                'failure_reason',
            ]);
        });
    }
};
