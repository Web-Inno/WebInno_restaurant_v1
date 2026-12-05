<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_table_menu_is_available_through_its_public_token(): void
    {
        $table = Table::create(['name' => 'A1', 'capacity' => 2]);
        Menu::create(['name' => 'Tea', 'price' => 2.50, 'is_available' => true]);

        $this->get(route('guest.menu', $table->public_token))
            ->assertOk()
            ->assertSee('Table A1')
            ->assertSee('Tea');
    }

    public function test_menu_listing_can_be_filtered_by_category_and_defaults_to_all(): void
    {
        Menu::create(['name' => 'Green Tea', 'price' => 2.50, 'category' => 'Drinks']);
        Menu::create(['name' => 'Noodles', 'price' => 8.00, 'category' => 'Main']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Green Tea')
            ->assertSee('Noodles');

        $this->get('/?category=Drinks')
            ->assertOk()
            ->assertSee('Green Tea')
            ->assertDontSee('Noodles');
    }

    public function test_creating_a_table_saves_a_downloadable_png_qr_code(): void
    {
        Storage::fake('public');

        $response = $this->actingAs(User::factory()->create())->postJson('/tables', [
            'name' => 'B2',
            'capacity' => 4,
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', 'B2')
            ->assertJsonPath('qr_code_url', route('tables.qr', $response->json('public_token')));

        $table = Table::where('public_token', $response->json('public_token'))->firstOrFail();
        Storage::disk('public')->assertExists($table->qr_code_path);

        $this->actingAs(User::factory()->create())
            ->get($response->json('qr_code_url'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }
}
