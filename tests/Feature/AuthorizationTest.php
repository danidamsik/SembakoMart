<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_access_super_admin_route(): void
    {
        Route::middleware(['web', 'auth', 'active', 'role:super_admin'])
            ->get('/test-only/super-admin', fn () => response('ok'));

        $user = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->actingAs($user)
            ->get('/test-only/super-admin')
            ->assertOk();
    }

    public function test_cashier_receives_403_for_super_admin_route(): void
    {
        Route::middleware(['web', 'auth', 'active', 'role:super_admin'])
            ->get('/test-only/super-admin-denied', fn () => response('ok'));

        $user = User::factory()->create([
            'role' => User::ROLE_CASHIER,
        ]);

        $this->actingAs($user)
            ->get('/test-only/super-admin-denied')
            ->assertForbidden();
    }

    public function test_employee_can_not_create_draft_purchases_or_sales(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('create-draft-purchases'));
        $this->assertFalse(Gate::forUser($user)->allows('view-purchases'));
        $this->assertFalse(Gate::forUser($user)->allows('create-sales'));
    }

    public function test_cashier_can_create_sales_and_draft_purchases_but_not_manage_settings(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_CASHIER,
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('create-sales'));
        $this->assertTrue(Gate::forUser($user)->allows('create-draft-purchases'));
        $this->assertTrue(Gate::forUser($user)->allows('view-purchases'));
        $this->assertFalse(Gate::forUser($user)->allows('manage-settings'));
    }

    public function test_inactive_authenticated_user_receives_403(): void
    {
        Route::middleware(['web', 'auth', 'active'])
            ->get('/test-only/active-account', fn () => response('ok'));

        $user = User::factory()->create([
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get('/test-only/active-account')
            ->assertForbidden();

        $this->assertGuest();
    }
}
