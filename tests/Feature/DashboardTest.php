<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dashboard_contains_full_operational_summary(): void
    {
        $users = $this->seedDashboardData();

        $this->actingAs($users['superAdmin'])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', User::ROLE_SUPER_ADMIN)
                ->has('dashboard.summary', 6)
                ->has('dashboard.lowStockProducts', 2)
                ->has('dashboard.recentTransactions', 2)
                ->has('dashboard.chart', 6)
            );
    }

    public function test_cashier_dashboard_only_contains_their_recent_sales(): void
    {
        $users = $this->seedDashboardData();

        $this->actingAs($users['cashier'])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', User::ROLE_CASHIER)
                ->has('dashboard.summary', 3)
                ->has('dashboard.lowStockProducts', 2)
                ->has('dashboard.recentTransactions', 1)
                ->where('dashboard.recentTransactions.0.cashier', $users['cashier']->name)
                ->where('dashboard.chart', [])
            );
    }

    public function test_employee_dashboard_contains_product_and_low_stock_summary_only(): void
    {
        $users = $this->seedDashboardData();

        $this->actingAs($users['employee'])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', User::ROLE_EMPLOYEE)
                ->has('dashboard.summary', 3)
                ->has('dashboard.lowStockProducts', 2)
                ->where('dashboard.recentTransactions', [])
                ->where('dashboard.chart', [])
            );
    }

    private function seedDashboardData(): array
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $now = now();

        DB::table('categories')->insert([
            'id' => 1,
            'name' => 'Beras dan Gula',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('units')->insert([
            'id' => 1,
            'name' => 'Kilogram',
            'symbol' => 'kg',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('products')->insert([
            ['id' => 1, 'category_id' => 1, 'unit_id' => 1, 'code' => 'PRD-1', 'name' => 'Beras Ramos', 'purchase_price' => 10000, 'selling_price' => 12000, 'stock' => 20, 'low_stock_threshold' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'category_id' => 1, 'unit_id' => 1, 'code' => 'PRD-2', 'name' => 'Cabai Rawit', 'purchase_price' => 30000, 'selling_price' => 40000, 'stock' => 2, 'low_stock_threshold' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'category_id' => 1, 'unit_id' => 1, 'code' => 'PRD-3', 'name' => 'Tomat', 'purchase_price' => 8000, 'selling_price' => 10000, 'stock' => 0, 'low_stock_threshold' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('sales')->insert([
            ['id' => 1, 'user_id' => $cashier->id, 'sale_code' => 'SALE-1', 'sale_date' => $now, 'subtotal' => 120000, 'discount' => 0, 'total_amount' => 120000, 'paid_amount' => 120000, 'change_amount' => 0, 'payment_method' => 'cash', 'status' => 'completed', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'user_id' => $otherCashier->id, 'sale_code' => 'SALE-2', 'sale_date' => $now, 'subtotal' => 40000, 'discount' => 0, 'total_amount' => 40000, 'paid_amount' => 40000, 'change_amount' => 0, 'payment_method' => 'cash', 'status' => 'completed', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('sale_items')->insert([
            ['id' => 1, 'sale_id' => 1, 'product_id' => 1, 'quantity' => 10, 'purchase_price_snapshot' => 10000, 'selling_price' => 12000, 'discount' => 0, 'subtotal' => 120000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'sale_id' => 2, 'product_id' => 2, 'quantity' => 1, 'purchase_price_snapshot' => 30000, 'selling_price' => 40000, 'discount' => 0, 'subtotal' => 40000, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('purchases')->insert([
            'id' => 1,
            'user_id' => $superAdmin->id,
            'purchase_code' => 'PUR-1',
            'purchase_date' => $now->toDateString(),
            'subtotal' => 100000,
            'discount' => 0,
            'total_amount' => 100000,
            'status' => 'completed',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('expenses')->insert([
            'id' => 1,
            'user_id' => $superAdmin->id,
            'expense_date' => $now->toDateString(),
            'category' => 'Listrik',
            'amount' => 50000,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return compact('superAdmin', 'cashier', 'employee');
    }
}
