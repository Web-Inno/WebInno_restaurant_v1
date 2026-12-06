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
}
