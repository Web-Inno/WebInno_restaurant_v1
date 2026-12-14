<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_deposit_rules', function (Blueprint $table) {
            $table->unsignedSmallInteger('min_duration_minutes')->nullable()->after('duration_minutes');
            $table->unsignedSmallInteger('max_duration_minutes')->nullable()->after('min_duration_minutes');
        });

        DB::table('reservation_deposit_rules')
            ->whereNull('min_duration_minutes')
            ->update([
                'min_duration_minutes' => DB::raw('duration_minutes'),
                'max_duration_minutes' => DB::raw('duration_minutes'),
            ]);

        Schema::table('reservation_deposit_rules', function (Blueprint $table) {
            $table->unsignedSmallInteger('min_duration_minutes')->nullable(false)->change();
            $table->unsignedSmallInteger('max_duration_minutes')->nullable(false)->change();
            $table->index(
                ['is_active', 'min_duration_minutes', 'max_duration_minutes', 'min_party_size', 'max_party_size'],
                'res_dep_rules_range_lookup_idx'
            );
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->decimal('deposit_paid_amount', 10, 2)->default(0)->after('deposit_amount');
            $table->timestamp('deposit_payment_verified_at')->nullable()->after('deposit_status');
            $table->foreignId('deposit_payment_verified_by')
                ->nullable()
                ->after('deposit_payment_verified_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->decimal('deposit_refunded_amount', 10, 2)->nullable()->after('refunded_at');
            $table->string('refund_notes', 500)->nullable()->after('deposit_refunded_amount');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deposit_payment_verified_by');
            $table->dropColumn([
                'deposit_paid_amount',
                'deposit_payment_verified_at',
                'deposit_refunded_amount',
                'refund_notes',
            ]);
        });

        Schema::table('reservation_deposit_rules', function (Blueprint $table) {
            $table->dropIndex('res_dep_rules_range_lookup_idx');
            $table->dropColumn(['min_duration_minutes', 'max_duration_minutes']);
        });
    }
};
