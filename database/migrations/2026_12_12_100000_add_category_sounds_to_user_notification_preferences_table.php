<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_notification_preferences', function (Blueprint $table) {
            $table->string('order_sound_key', 120)->nullable()->after('sound_key');
            $table->string('reservation_sound_key', 120)->nullable()->after('order_sound_key');
            $table->string('low_stock_sound_key', 120)->nullable()->after('reservation_sound_key');
        });
    }

    public function down(): void
    {
        Schema::table('user_notification_preferences', function (Blueprint $table) {
            $table->dropColumn([
                'order_sound_key',
                'reservation_sound_key',
                'low_stock_sound_key',
            ]);
        });
    }
};
