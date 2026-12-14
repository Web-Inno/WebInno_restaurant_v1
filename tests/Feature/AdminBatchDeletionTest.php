<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBatchDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_batch_delete_records(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $cat = Category::create(['name' => 'Drinks', 'slug' => 'drinks']);

        $this->delete(route('admin.categories.batch-destroy'), ['ids' => [$cat->id]])
            ->assertRedirect(route('login'));

        $this->actingAs($staff)
            ->delete(route('admin.categories.batch-destroy'), ['ids' => [$cat->id]])
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $cat->id]);
    }

    public function test_admin_can_batch_delete_menus_categories_tables_and_orders_with_file_cleanup(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $cat1 = Category::create(['name' => 'Mains', 'slug' => 'mains']);
        $cat2 = Category::create(['name' => 'Sides', 'slug' => 'sides']);

        $img1 = UploadedFile::fake()->image('m1.png')->store('menu-images', 'public');
        $img2 = UploadedFile::fake()->image('m2.png')->store('menu-images', 'public');
        $m1 = Menu::create(['name' => 'Burger', 'category' => 'Mains', 'price' => 5000, 'image_url' => 'storage/'.$img1, 'is_available' => true]);
        $m2 = Menu::create(['name' => 'Fries', 'category' => 'Sides', 'price' => 2000, 'image_url' => 'storage/'.$img2, 'is_available' => true]);
        $m3 = Menu::create(['name' => 'Soup', 'category' => 'Mains', 'price' => 3000, 'is_available' => true]);

        // Batch delete menus m1 & m2 -> images deleted, m3 remains
        $this->actingAs($admin)
            ->delete(route('admin.menus.batch-destroy'), ['ids' => [$m1->id, $m2->id]])
            ->assertRedirect(route('admin.menus'));

        $this->assertDatabaseMissing('menus', ['id' => $m1->id]);
        $this->assertDatabaseMissing('menus', ['id' => $m2->id]);
        $this->assertDatabaseHas('menus', ['id' => $m3->id]);
        Storage::disk('public')->assertMissing($img1);
        Storage::disk('public')->assertMissing($img2);

        // Batch delete categories -> m3.category becomes null
        $this->actingAs($admin)
            ->delete(route('admin.categories.batch-destroy'), ['ids' => [$cat1->id, $cat2->id]])
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseMissing('categories', ['id' => $cat1->id]);
        $this->assertNull($m3->fresh()->category);

        // Batch delete tables -> QR cleaned up
        $t1 = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $qr1 = $t1->qr_code_path;
        $t2 = Table::create(['name' => '2', 'capacity' => 4, 'status' => 'available']);

        $this->actingAs($admin)
            ->delete(route('admin.tables.batch-destroy'), ['ids' => [$t1->id, $t2->id]])
            ->assertRedirect(route('admin.tables'));

        $this->assertDatabaseMissing('tables', ['id' => $t1->id]);
        $this->assertDatabaseMissing('tables', ['id' => $t2->id]);
        if ($qr1) {
            Storage::disk('public')->assertMissing($qr1);
        }

        // Batch delete orders -> proof cleaned up
        $proof = UploadedFile::fake()->image('p1.png')->store('payment-proofs', 'public');
        $o1 = Order::create([
            'order_number' => 'ORD-TEST01',
            'order_type' => 'pickup',
            'customer_name' => 'A',
            'customer_phone' => '09111',
            'status' => 'completed',
            'payment_method' => 'mmqr',
            'payment_status' => 'verified',
            'payment_proof_path' => $proof,
            'subtotal' => 5000,
        ]);
        $o2 = Order::create([
            'order_number' => 'ORD-TEST02',
            'order_type' => 'pickup',
            'customer_name' => 'B',
            'customer_phone' => '09222',
            'status' => 'cancelled',
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'subtotal' => 2000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.orders.batch-destroy'), ['ids' => [$o1->id, $o2->id]])
            ->assertRedirect(route('admin.orders'));

        $this->assertDatabaseMissing('orders', ['id' => $o1->id]);
        $this->assertDatabaseMissing('orders', ['id' => $o2->id]);
        Storage::disk('public')->assertMissing($proof);
    }

    public function test_admin_batch_delete_users_never_deletes_self_and_reservations_skips_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $u1 = User::factory()->create(['role' => 'staff']);
        $u2 = User::factory()->create(['role' => 'staff']);

        $this->actingAs($admin)
            ->delete(route('admin.users.batch-destroy'), ['ids' => [$admin->id, $u1->id, $u2->id]])
            ->assertRedirect(route('admin.users'));

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseMissing('users', ['id' => $u1->id]);
        $this->assertDatabaseMissing('users', ['id' => $u2->id]);

        $table = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $start = now()->addDays(1)->setTime(18, 0);

        $cancelled = Reservation::create([
            'table_id' => $table->id,
            'customer_name' => 'Cancelled Guest',
            'customer_phone' => '09111',
            'party_size' => 2,
            'reservation_date' => $start->toDateString(),
            'start_time' => $start,
            'end_time' => $start->copy()->addMinutes(60),
            'duration_minutes' => 60,
            'buffer_minutes' => 15,
            'status' => Reservation::STATUS_CANCELLED,
            'deposit_amount' => 10000,
            'deposit_status' => Reservation::DEPOSIT_UNPAID,
        ]);

        $confirmed = Reservation::create([
            'table_id' => $table->id,
            'customer_name' => 'Confirmed Guest',
            'customer_phone' => '09222',
            'party_size' => 2,
            'reservation_date' => $start->toDateString(),
            'start_time' => $start->copy()->addHours(2),
            'end_time' => $start->copy()->addHours(3),
            'duration_minutes' => 60,
            'buffer_minutes' => 15,
            'status' => Reservation::STATUS_CONFIRMED,
            'deposit_amount' => 10000,
            'deposit_status' => Reservation::DEPOSIT_PAID,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.reservations.batch-destroy'), ['ids' => [$cancelled->id, $confirmed->id]])
            ->assertRedirect(route('admin.reservations.index'));

        $this->assertDatabaseMissing('reservations', ['id' => $cancelled->id]);
        $this->assertDatabaseHas('reservations', ['id' => $confirmed->id]);
    }
}
