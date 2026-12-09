<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_users(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.users'))
            ->assertForbidden();
    }

    public function test_admin_can_crud_users_in_admin_panel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee($admin->email);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Kitchen Staff',
                'email' => 'kitchen@example.com',
                'role' => 'user',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
            ])
            ->assertRedirect(route('admin.users'));

        $created = User::where('email', 'kitchen@example.com')->firstOrFail();
        $this->assertSame('user', $created->role);
        $this->assertTrue(Hash::check('secret1234', $created->password));

        $this->actingAs($admin)
            ->put(route('admin.users.update', $created->id), [
                'name' => 'Head Chef',
                'email' => 'kitchen@example.com',
                'role' => 'admin',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users'));

        $this->assertDatabaseHas('users', [
            'id' => $created->id,
            'name' => 'Head Chef',
            'role' => 'admin',
        ]);

        // Admin cannot delete themselves
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin->id))
            ->assertRedirect(route('admin.users'));
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Admin can delete other users
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $created->id))
            ->assertRedirect(route('admin.users'));
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }
}
