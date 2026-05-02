<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_access_reports(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('reports.show', 'sales'))->assertForbidden();
        $this->actingAs($cashier)->get(route('reports.export', 'sales'))->assertForbidden();
    }

    public function test_sales_report_requires_date_filter_before_showing_data(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $this->createSale($superAdmin, 'completed', '2026-05-02');

        $this->actingAs($superAdmin)
            ->get(route('reports.show', 'sales'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Show')
                ->where('report.dateMissing', true)
                ->has('rows', 0)
            );
    }

    public function test_sales_report_excludes_cancelled_transactions(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $completed = $this->createSale($superAdmin, 'completed', '2026-05-02');
        $this->createSale($superAdmin, 'cancelled', '2026-05-02');

        $this->actingAs($superAdmin)
            ->get(route('reports.show', [
                'report' => 'sales',
                'date_from' => '2026-05-02',
                'date_to' => '2026-05-02',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Show')
                ->where('report.dateMissing', false)
                ->has('rows', 1)
                ->where('rows.0.code', $completed->sale_code)
                ->where('summary.total_sales', 12000)
            );
    }

    public function test_purchase_report_can_filter_by_supplier(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $supplier = Supplier::create(['name' => 'Supplier A', 'is_active' => true]);
        $otherSupplier = Supplier::create(['name' => 'Supplier B', 'is_active' => true]);
        $this->createPurchase($superAdmin, $supplier, '2026-05-02', 50000);
        $this->createPurchase($superAdmin, $otherSupplier, '2026-05-02', 80000);

        $this->actingAs($superAdmin)
            ->get(route('reports.show', [
                'report' => 'purchases',
                'date_from' => '2026-05-02',
                'date_to' => '2026-05-02',
                'supplier_id' => $supplier->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Show')
                ->has('rows', 1)
                ->where('rows.0.supplier', 'Supplier A')
                ->where('summary.total_purchases', 50000)
            );
    }

    public function test_profit_report_uses_sale_item_price_snapshots(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct();
        $sale = $this->createSale($superAdmin, 'completed', '2026-05-02', 0, false);
        $sale->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'purchase_price_snapshot' => 7000,
            'selling_price' => 12000,
            'discount' => 1000,
            'subtotal' => 23000,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('reports.show', [
                'report' => 'profit',
                'date_from' => '2026-05-02',
                'date_to' => '2026-05-02',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Show')
                ->has('rows', 1)
                ->where('rows.0.revenue', 23000)
                ->where('rows.0.cost', 14000)
                ->where('rows.0.gross_profit', 9000)
                ->where('summary.gross_profit', 9000)
            );
    }

    public function test_report_exports_pdf_and_xlsx_and_logs_activity(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $this->createSale($superAdmin, 'completed', '2026-05-02');

        $this->actingAs($superAdmin)
            ->get(route('reports.export', [
                'report' => 'sales',
                'format' => 'pdf',
                'date_from' => '2026-05-02',
                'date_to' => '2026-05-02',
            ]))
            ->assertOk()
            ->assertDownload('sembakomart-sales-2026-05-02-2026-05-02.pdf');

        $this->actingAs($superAdmin)
            ->get(route('reports.export', [
                'report' => 'sales',
                'format' => 'xlsx',
                'date_from' => '2026-05-02',
                'date_to' => '2026-05-02',
            ]))
            ->assertOk()
            ->assertDownload('sembakomart-sales-2026-05-02-2026-05-02.xlsx');

        $this->assertDatabaseCount('activity_logs', 2);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'export_report',
            'module' => 'reports',
        ]);
    }

    public function test_stock_report_does_not_require_date_filter(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $this->createProduct(['stock' => 3, 'low_stock_threshold' => 5]);
        $this->createProduct(['stock' => 20, 'low_stock_threshold' => 5]);

        $this->actingAs($superAdmin)
            ->get(route('reports.show', 'low-stock'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Show')
                ->where('report.dateMissing', false)
                ->has('rows', 1)
                ->where('rows.0.status', 'Menipis')
            );
    }

    public function test_expense_report_summary_uses_filtered_range(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        Expense::create(['user_id' => $superAdmin->id, 'expense_date' => '2026-05-01', 'category' => 'Listrik', 'amount' => 100000]);
        Expense::create(['user_id' => $superAdmin->id, 'expense_date' => '2026-05-03', 'category' => 'Plastik', 'amount' => 50000]);

        $this->actingAs($superAdmin)
            ->get(route('reports.show', [
                'report' => 'expenses',
                'date_from' => '2026-05-01',
                'date_to' => '2026-05-01',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Show')
                ->has('rows', 1)
                ->where('summary.total_expenses', 100000)
            );
    }

    private function createSale(User $user, string $status, string $date, float $total = 12000, bool $withItem = true): Sale
    {
        $sale = Sale::create([
            'customer_id' => null,
            'user_id' => $user->id,
            'sale_code' => 'SAL-TEST-'.fake()->unique()->numerify('####'),
            'sale_date' => $date.' 10:00:00',
            'subtotal' => $total,
            'discount' => 0,
            'total_amount' => $total,
            'paid_amount' => $total,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => $status,
            'notes' => null,
        ]);

        if ($withItem) {
            $sale->items()->create([
                'product_id' => $this->createProduct()->id,
                'quantity' => 1,
                'purchase_price_snapshot' => 8000,
                'selling_price' => $total,
                'discount' => 0,
                'subtotal' => $total,
            ]);
        }

        return $sale;
    }

    private function createPurchase(User $user, Supplier $supplier, string $date, float $total): Purchase
    {
        $purchase = Purchase::create([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'purchase_code' => 'PUR-TEST-'.fake()->unique()->numerify('####'),
            'purchase_date' => $date,
            'subtotal' => $total,
            'discount' => 0,
            'total_amount' => $total,
            'status' => 'completed',
            'notes' => null,
        ]);

        $purchase->items()->create([
            'product_id' => $this->createProduct()->id,
            'quantity' => 1,
            'purchase_price' => $total,
            'subtotal' => $total,
        ]);

        return $purchase;
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::first() ?? Category::create(['name' => 'Sembako']);
        $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'code' => 'PRD-'.fake()->unique()->numerify('#####'),
            'name' => fake()->words(2, true),
            'purchase_price' => 8000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ], $overrides));
    }
}
