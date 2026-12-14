<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('items_subtotal', 12, 2)
                ->default(0)
                ->after('subtotal');

            $table->decimal('discount_amount', 12, 2)
                ->default(0)
                ->after('items_subtotal');

            $table->foreignId('customer_coupon_id')
                ->nullable()
                ->after('customer_id')
                ->constrained('customer_coupons')
                ->nullOnDelete();
        });

        DB::statement(
            'UPDATE orders SET items_subtotal = CASE WHEN COALESCE(subtotal, 0) - COALESCE(delivery_fee, 0) > 0 THEN COALESCE(subtotal, 0) - COALESCE(delivery_fee, 0) ELSE 0 END'
        );
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['customer_coupon_id']);

            $table->dropColumn([
                'items_subtotal',
                'discount_amount',
                'customer_coupon_id',
            ]);
        });
    }
};
