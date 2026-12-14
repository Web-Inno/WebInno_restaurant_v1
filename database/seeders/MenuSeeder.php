<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        if (Menu::query()->doesntExist()) {
            Menu::factory()->count(12)->create();
        }

        $categories = Menu::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category');

        foreach ($categories as $name) {
            $clean = trim((string) $name);
            if ($clean === '') {
                continue;
            }
            Category::firstOrCreate(
                ['name' => $clean],
                ['slug' => Str::slug($clean) ?: Str::lower(preg_replace('/\s+/', '-', $clean))]
            );
        }
    }
}
