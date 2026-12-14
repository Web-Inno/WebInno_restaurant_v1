<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_menu_item_with_an_uploaded_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.menus.store'), [
                'name' => 'Soup',
                'description' => 'Tomato soup',
                'price' => 6.50,
                'category' => 'Lunch',
                'is_available' => 1,
                'image' => UploadedFile::fake()->image('soup.jpg'),
            ])
            ->assertRedirect(route('admin.menus'));

        $menu = Menu::where('name', 'Soup')->firstOrFail();
        $this->assertStringStartsWith('storage/menu-images/', $menu->image_url);
        Storage::disk('public')->assertExists(substr($menu->image_url, strlen('storage/')));

        $this->actingAs($admin)
            ->get(route('admin.menus'))
            ->assertOk()
            ->assertSee($menu->image_url)
            ->assertSee('Soup');

        $this->get(route('admin.menus.create'))->assertOk()->assertSee('Menu image');
        $this->get(route('admin.menus.edit', $menu->id))->assertOk()->assertSee('Current menu image');
    }

    public function test_admin_can_crud_categories_and_rename_syncs_menus(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Appetizers'])
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseHas('categories', ['name' => 'Appetizers', 'slug' => 'appetizers']);

        $menu = Menu::create([
            'name' => 'Spring Rolls',
            'price' => 4.50,
            'category' => 'Appetizers',
        ]);

        $category = \App\Models\Category::where('name', 'Appetizers')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category->id), ['name' => 'Starters'])
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Starters', 'slug' => 'starters']);
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'category' => 'Starters']);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category->id))
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'category' => null]);
    }

    public function test_admin_can_toggle_menu_availability_from_table(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $menu = Menu::create([
            'name' => 'Iced Milk Tea',
            'price' => 2000,
            'is_available' => true,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.menus.toggle-availability', $menu->id))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_available', false);

        $this->assertFalse((bool) $menu->fresh()->is_available);

        $this->actingAs($admin)
            ->patchJson(route('admin.menus.toggle-availability', $menu->id))
            ->assertOk()
            ->assertJsonPath('is_available', true);

        $this->assertTrue((bool) $menu->fresh()->is_available);
    }
}
