<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // Backfill distinct existing menu categories into the categories table.
        if (Schema::hasTable('menus')) {
            $existing = DB::table('menus')
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->pluck('category');

            $now = now();
            foreach ($existing as $name) {
                $clean = trim((string) $name);
                if ($clean === '') {
                    continue;
                }
                DB::table('categories')->insertOrIgnore([
                    'name' => $clean,
                    'slug' => Str::slug($clean) ?: Str::lower($clean),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
