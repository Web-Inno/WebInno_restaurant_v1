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

    public function test_guest_can_place_an_order_without_table_token(): void
    {
        $menu = Menu::create(['name' => 'Coffee', 'price' => 3.50, 'is_available' => true]);

        $this->postJson(route('orders.store'), [
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 1],
            ],
        ])->assertCreated()
            ->assertJsonPath('table_id', null)
            ->assertJsonPath('subtotal', '3.50');
    }

    public function test_admin_can_quick_update_table_and_order_statuses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => 'C1', 'capacity' => 4, 'status' => 'available']);
        $order = Order::create([
            'table_id' => $table->id,
            'order_number' => 'ORD-TEST12345',
            'status' => 'pending',
            'subtotal' => 10.00,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.tables.status', $table->id), ['status' => 'occupied'])
            ->assertRedirect(route('admin.tables'));

        $this->assertDatabaseHas('tables', ['id' => $table->id, 'status' => 'occupied']);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->id), ['status' => 'in_progress'])
            ->assertRedirect(route('admin.orders'));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'in_progress']);
    }

    public function test_guest_can_poll_order_status_by_order_number(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::create([
            'order_number' => 'ORD-TRACK9999',
            'status' => 'pending',
            'subtotal' => 12.00,
        ]);

        $this->getJson(route('orders.status', $order->order_number))
            ->assertOk()
            ->assertJsonPath('order_number', 'ORD-TRACK9999')
            ->assertJsonPath('status', 'pending');

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->id), ['status' => 'in_progress'])
            ->assertRedirect(route('admin.orders'));

        $this->getJson(route('orders.status', $order->order_number))
            ->assertOk()
            ->assertJsonPath('status', 'in_progress');
    }
}
