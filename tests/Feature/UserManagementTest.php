<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_access_user_management(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)
            ->get('/users')
            ->assertForbidden();
    }

    public function test_super_admin_can_create_user(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)
            ->post('/users', [
                'name' => 'Kasir Baru',
                'email' => 'kasirbaru@sembakomart.test',
                'role' => User::ROLE_CASHIER,
                'is_active' => true,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'kasirbaru@sembakomart.test')->firstOrFail();

        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertSame(User::ROLE_CASHIER, $user->role);
    }

    public function test_super_admin_can_view_user_index(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($superAdmin)
            ->get('/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Index')
                ->has('users.data', 2)
            );
    }

    public function test_last_active_super_admin_can_not_be_deactivated(): void
    {
        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('users.update', $superAdmin), [
                'name' => $superAdmin->name,
                'email' => $superAdmin->email,
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => false,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasErrors('is_active');
    }

    public function test_user_with_operational_data_can_not_be_deleted(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        DB::table('sales')->insert([
            'user_id' => $cashier->id,
            'sale_code' => 'SALE-TEST-1',
            'sale_date' => now(),
            'subtotal' => 10000,
            'discount' => 0,
            'total_amount' => 10000,
            'paid_amount' => 10000,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('users.destroy', $cashier))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $cashier->id]);
    }

    public function test_user_without_operational_data_can_be_deleted(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($superAdmin)
            ->delete(route('users.destroy', $employee))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $employee->id]);
    }
}
