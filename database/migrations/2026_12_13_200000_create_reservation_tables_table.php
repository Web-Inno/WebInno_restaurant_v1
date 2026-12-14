<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->foreignId('table_id')->constrained('tables')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['reservation_id', 'table_id'], 'reservation_table_unique');
            $table->index(['table_id', 'reservation_id'], 'reservation_table_lookup_idx');
        });

        // Backfill existing single-table reservations into the pivot table
        $existing = DB::table('reservations')
            ->whereNotNull('table_id')
            ->get(['id', 'table_id']);

        $now = now();
        $rows = $existing->map(fn ($r) => [
            'reservation_id' => $r->id,
            'table_id' => $r->table_id,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if (! empty($rows)) {
            DB::table('reservation_tables')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_tables');
    }
};
