
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('loyalty_reversed_at')
                ->nullable()
                ->after('loyalty_processed_at');
        });

        Schema::table('promotion_redemptions', function (Blueprint $table) {
            $table->timestamp('reversed_at')
                ->nullable()
                ->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('promotion_redemptions', function (Blueprint $table) {
            $table->dropColumn('reversed_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('loyalty_reversed_at');
        });
    }
};
