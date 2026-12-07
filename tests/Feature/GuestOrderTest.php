<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GuestOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_place_an_order_for_their_table_with_server_calculated_prices(): void
    {
        $table = Table::create(['name' => 'A1', 'capacity' => 2]);
        $menu = Menu::create(['name' => 'Tea', 'price' => 2.50, 'is_available' => true]);

        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 2],
            ],
            'notes' => 'No sugar',
        ])->assertCreated()
            ->assertJsonPath('table_id', $table->id)
            ->assertJsonPath('subtotal', '5.00');

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame('5.00', $order->subtotal);
        $this->assertSame(2, $order->items->first()->quantity);
        $this->assertSame('2.50', $order->items->first()->unit_price);
        $this->assertStringStartsWith('ORD-', $order->order_number);
    }

    public function test_admin_can_manage_orders_but_cannot_create_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.orders'))
            ->assertOk()
            ->assertDontSee('Create Order');

        $this->assertFalse(Route::has('admin.orders.create'));
    }
}
