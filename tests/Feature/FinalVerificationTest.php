<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FinalVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'settings',
            'activity_logs',
            'expenses',
            'stock_movements',
            'sale_items',
            'sales',
            'purchase_items',
            'purchases',
            'products',
            'suppliers',
            'units',
            'categories',
            'users',
        ] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();

        parent::tearDown();
    }

    public function test_demo_seed_data_matches_db_seed_document(): void
    {
        $this->assertSame(5, User::count());
        $this->assertSame(6, Category::count());
        $this->assertSame(8, Unit::count());
        $this->assertSame(4, Supplier::count());
        $this->assertFalse(Schema::hasTable('customers'));
        $this->assertSame(20, Product::count());
        $this->assertSame(4, Purchase::count());
        $this->assertSame(4, Sale::count());
        $this->assertSame(34, StockMovement::count());
        $this->assertSame(5, Expense::count());
        $this->assertSame(11, Setting::count());

        $this->assertDatabaseHas('users', [
            'email' => 'superadmin@sembakomart.test',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'inactive@sembakomart.test',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => false,
        ]);
    }

    public function test_seeded_active_accounts_can_login_and_inactive_account_is_blocked(): void
    {
        foreach ([
            'superadmin@sembakomart.test',
            'sari@sembakomart.test',
            'wawan@sembakomart.test',
        ] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->post('/login', [
                'email' => $email,
                'password' => 'password',
            ])->assertRedirect('/dashboard');

            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }

        $this->post('/login', [
            'email' => 'inactive@sembakomart.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_role_access_and_seeded_low_stock_pages_are_correct(): void
    {
        $cashier = User::where('email', 'sari@sembakomart.test')->firstOrFail();
        $employee = User::where('email', 'wawan@sembakomart.test')->firstOrFail();

        $this->actingAs($cashier)->get('/settings')->assertForbidden();
        $this->actingAs($employee)->get(route('pos.index'))->assertForbidden();

        $lowStockNames = Product::query()
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->orderBy('stock')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $this->assertSame([
            'Tomat',
            'Cabai Rawit',
            'Bawang Merah',
            'Gas LPG 3kg',
            'Kangkung',
        ], $lowStockNames);

        $this->actingAs($employee)
            ->get(route('products.index', ['stock_status' => 'attention']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->where('filters.stock_status', 'attention')
                ->has('products.data', 5)
            );
    }

    public function test_seeded_stock_movements_match_final_product_stock(): void
    {
        Product::query()->each(function (Product $product): void {
            $latestMovement = StockMovement::where('product_id', $product->id)->latest('id')->first();

            if ($latestMovement) {
                $this->assertSame((float) $latestMovement->stock_after, (float) $product->stock);
            }
        });

        $this->assertDatabaseHas('stock_movements', ['type' => 'purchase', 'reference_type' => 'purchases', 'reference_id' => 1]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'sale', 'reference_type' => 'sales', 'reference_id' => 1]);
        $this->assertDatabaseMissing('stock_movements', ['type' => 'cancel_sale']);
        $this->assertDatabaseMissing('stock_movements', ['type' => 'cancel_purchase']);
        $this->assertDatabaseMissing('sales', ['status' => 'cancelled']);
        $this->assertDatabaseMissing('purchases', ['status' => 'cancelled']);
    }

    public function test_zero_stock_product_is_marked_unsellable_and_seeded_receipt_can_be_opened(): void
    {
        $cashier = User::where('email', 'sari@sembakomart.test')->firstOrFail();
        $sale = Sale::where('status', 'completed')->firstOrFail();

        $this->actingAs($cashier)
            ->getJson(route('pos.products', ['search' => 'Tomat']))
            ->assertOk()
            ->assertJsonPath('products.0.name', 'Tomat')
            ->assertJsonPath('products.0.stock', 0)
            ->assertJsonPath('products.0.can_sell', false);

        $this->actingAs($cashier)
            ->get(route('sales.receipt', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Receipts/Show')
                ->where('sale.sale_code', $sale->sale_code)
                ->has('sale.items')
            );
    }

    public function test_seeded_reports_and_exports_are_available_with_expected_filters(): void
    {
        $superAdmin = User::where('email', 'superadmin@sembakomart.test')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('reports.show', ['report' => 'sales', 'date_from' => '2026-04-30', 'date_to' => '2026-04-30']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Show')
                ->where('summary.total_sales', 630000)
            );

        foreach (['sales', 'purchases', 'expenses', 'stock', 'low-stock', 'profit'] as $report) {
            $params = ['report' => $report, 'date_from' => '2026-04-30', 'date_to' => '2026-04-30'];
            if ($report === 'purchases') {
                $params['date_from'] = '2026-04-25';
            }

            $this->actingAs($superAdmin)
                ->get(route('reports.show', $params))
                ->assertOk();
        }

        $this->actingAs($superAdmin)
            ->get(route('reports.export', [
                'report' => 'sales',
                'format' => 'pdf',
                'date_from' => '2026-04-30',
                'date_to' => '2026-04-30',
            ]))
            ->assertOk()
            ->assertDownload('sembakomart-sales-2026-04-30-2026-04-30.pdf');

        $this->actingAs($superAdmin)
            ->get(route('reports.export', [
                'report' => 'sales',
                'format' => 'xlsx',
                'date_from' => '2026-04-30',
                'date_to' => '2026-04-30',
            ]))
            ->assertOk()
            ->assertDownload('sembakomart-sales-2026-04-30-2026-04-30.xlsx');
    }

    public function test_hard_delete_restrictions_protect_seeded_related_data(): void
    {
        $superAdmin = User::where('email', 'superadmin@sembakomart.test')->firstOrFail();
        $product = Product::where('name', 'Beras Ramos')->firstOrFail();
        $supplier = Supplier::where('name', 'CV Sumber Beras')->firstOrFail();

        $this->actingAs($superAdmin)
            ->delete(route('products.destroy', $product))
            ->assertSessionHasErrors('product');

        $this->actingAs($superAdmin)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertSessionHasErrors('item');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }
}
