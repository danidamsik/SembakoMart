<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_product_search_stays_under_one_second_for_mvp_dataset(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $this->seedProducts(150);

        $start = microtime(true);
        $this->actingAs($cashier)
            ->getJson(route('pos.products', ['search' => 'Produk 1']))
            ->assertOk();
        $duration = microtime(true) - $start;

        $this->assertLessThan(1.0, $duration);
    }

    public function test_report_filter_stays_under_three_seconds_for_paginated_dataset(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $this->seedSalesReportData(80);

        $start = microtime(true);
        $this->actingAs($superAdmin)
            ->get(route('reports.show', ['report' => 'sales', 'date_from' => now()->subDays(7)->toDateString(), 'date_to' => now()->toDateString()]))
            ->assertOk();
        $duration = microtime(true) - $start;

        $this->assertLessThan(3.0, $duration);
    }

    public function test_report_export_stays_under_five_seconds_for_filtered_dataset(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $this->seedSalesReportData(80);

        $start = microtime(true);
        $this->actingAs($superAdmin)
            ->get(route('reports.export', ['report' => 'sales', 'format' => 'xlsx', 'date_from' => now()->subDays(7)->toDateString(), 'date_to' => now()->toDateString()]))
            ->assertOk();
        $duration = microtime(true) - $start;

        $this->assertLessThan(5.0, $duration);
    }

    private function seedProducts(int $count): void
    {
        $category = Category::first() ?? Category::create(['name' => 'Sembako']);
        $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        for ($i = 1; $i <= $count; $i++) {
            Product::create([
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'code' => 'PERF-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'name' => 'Produk '.$i,
                'purchase_price' => 10000 + $i,
                'selling_price' => 12000 + $i,
                'stock' => 10 + $i,
                'low_stock_threshold' => 3,
                'is_active' => true,
            ]);
        }
    }

    private function seedSalesReportData(int $count): void
    {
        $this->seedProducts(10);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = Product::firstOrFail();
        $supplier = Supplier::first() ?? Supplier::create(['name' => 'Supplier Perf', 'is_active' => true]);

        Purchase::create([
            'supplier_id' => $supplier->id,
            'user_id' => $cashier->id,
            'purchase_code' => 'PUR-PERF-0001',
            'purchase_date' => now()->toDateString(),
            'subtotal' => 100000,
            'discount' => 0,
            'total_amount' => 100000,
            'status' => 'completed',
        ]);

        for ($i = 1; $i <= $count; $i++) {
            $sale = Sale::create([
                'user_id' => $cashier->id,
                'sale_code' => 'SAL-PERF-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'sale_date' => now()->subDays($i % 7),
                'subtotal' => 12000,
                'discount' => 0,
                'total_amount' => 12000,
                'paid_amount' => 12000,
                'change_amount' => 0,
                'payment_method' => 'cash',
                'status' => 'completed',
            ]);

            $sale->items()->create([
                'product_id' => $product->id,
                'quantity' => 1,
                'purchase_price_snapshot' => 10000,
                'selling_price' => 12000,
                'discount' => 0,
                'subtotal' => 12000,
            ]);
        }
    }
}
