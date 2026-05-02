<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_access_expenses(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($cashier)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($employee)->post(route('expenses.store'), [])->assertForbidden();
    }

    public function test_super_admin_can_view_expense_index_with_filters(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        Expense::create([
            'user_id' => $superAdmin->id,
            'expense_date' => '2026-05-01',
            'category' => 'Listrik',
            'description' => 'Tagihan bulanan',
            'amount' => 250000,
        ]);
        Expense::create([
            'user_id' => $superAdmin->id,
            'expense_date' => '2026-05-02',
            'category' => 'Plastik',
            'description' => 'Kantong belanja',
            'amount' => 50000,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('expenses.index', ['category' => 'Listrik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Expenses/Index')
                ->has('expenses.data', 1)
                ->where('expenses.data.0.category', 'Listrik')
                ->has('categories', 2)
            );
    }

    public function test_super_admin_can_create_expense_and_activity_log(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)
            ->post(route('expenses.store'), [
                'expense_date' => '2026-05-02',
                'category' => 'Transportasi',
                'description' => 'Ongkir restock',
                'amount' => 75000,
            ])
            ->assertRedirect(route('expenses.index'));

        $expense = Expense::firstOrFail();

        $this->assertSame('Transportasi', $expense->category);
        $this->assertSame(75000.0, (float) $expense->amount);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'create_expense',
            'module' => 'expenses',
            'reference_type' => 'expenses',
            'reference_id' => $expense->id,
        ]);
    }

    public function test_expense_amount_must_be_greater_than_zero(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)
            ->post(route('expenses.store'), [
                'expense_date' => '2026-05-02',
                'category' => 'Listrik',
                'description' => null,
                'amount' => 0,
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_super_admin_can_update_expense_and_activity_log(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $expense = Expense::create([
            'user_id' => $superAdmin->id,
            'expense_date' => '2026-05-01',
            'category' => 'Listrik',
            'description' => 'Tagihan awal',
            'amount' => 200000,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('expenses.update', $expense), [
                'expense_date' => '2026-05-02',
                'category' => 'Listrik',
                'description' => 'Tagihan final',
                'amount' => 225000,
            ])
            ->assertRedirect(route('expenses.index'));

        $expense->refresh();

        $this->assertSame('Tagihan final', $expense->description);
        $this->assertSame(225000.0, (float) $expense->amount);

        $log = ActivityLog::where('action', 'update_expense')->firstOrFail();
        $this->assertSame($expense->id, $log->reference_id);
        $this->assertSame(200000.0, (float) $log->payload['before']['amount']);
        $this->assertSame(225000.0, (float) $log->payload['after']['amount']);
    }

    public function test_super_admin_can_delete_expense_and_activity_log(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $expense = Expense::create([
            'user_id' => $superAdmin->id,
            'expense_date' => '2026-05-01',
            'category' => 'Plastik',
            'description' => 'Kantong belanja',
            'amount' => 50000,
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'delete_expense',
            'module' => 'expenses',
            'reference_type' => 'expenses',
            'reference_id' => $expense->id,
        ]);
    }
}
