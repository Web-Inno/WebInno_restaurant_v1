<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('table_sessions', 'reservation_id')) {
                $table->foreignId('reservation_id')
                    ->nullable()
                    ->after('table_id')
                    ->constrained('reservations')
                    ->nullOnDelete();
            }
        });

        if (! Schema::hasTable('table_session_tables')) {
            Schema::create('table_session_tables', function (Blueprint $table) {
                $table->id();
                $table->foreignId('table_session_id')->constrained('table_sessions')->cascadeOnDelete();
                $table->foreignId('table_id')->constrained('tables')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['table_session_id', 'table_id']);
            });
        }

        // Backfill existing sessions into table_session_tables
        $now = now();
        $sessions = DB::table('table_sessions')->select('id', 'table_id')->get();
        foreach ($sessions as $session) {
            if ($session->table_id) {
                DB::table('table_session_tables')->insertOrIgnore([
                    'table_session_id' => $session->id,
                    'table_id' => $session->table_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Backfill reservation_id on table_sessions from reservations.table_session_id
        $reservations = DB::table('reservations')
            ->whereNotNull('table_session_id')
            ->select('id', 'table_session_id')
            ->get();
        foreach ($reservations as $res) {
            DB::table('table_sessions')
                ->where('id', $res->table_session_id)
                ->whereNull('reservation_id')
                ->update(['reservation_id' => $res->id]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('table_session_tables');

        Schema::table('table_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('table_sessions', 'reservation_id')) {
                $table->dropConstrainedForeignId('reservation_id');
            }
        });
    }
};
