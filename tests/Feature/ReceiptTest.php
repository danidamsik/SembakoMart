<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_view_receipt_for_own_completed_sale(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $sale = $this->createSale($cashier, 'completed');

        Setting::create(['key' => 'store_name', 'value' => 'SembakoMart']);
        Setting::create(['key' => 'store_address', 'value' => 'Jl. Pasar Segar']);
        Setting::create(['key' => 'store_phone', 'value' => '081234567890']);
        Setting::create(['key' => 'receipt_footer', 'value' => 'Terima kasih']);
        Setting::create(['key' => 'secret_token', 'value' => 'not-for-receipt']);

        $this->actingAs($cashier)
            ->get(route('sales.receipt', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Receipts/Show')
                ->where('sale.id', $sale->id)
                ->where('sale.sale_code', $sale->sale_code)
                ->where('store.name', 'SembakoMart')
                ->where('store.address', 'Jl. Pasar Segar')
                ->where('store.phone', '081234567890')
                ->where('store.footer', 'Terima kasih')
                ->missing('store.secret_token')
                ->has('sale.items', 1)
            );
    }

    public function test_receipt_is_not_available_for_cancelled_sale(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $sale = $this->createSale($cashier, 'cancelled');

        $this->actingAs($cashier)
            ->get(route('sales.receipt', $sale))
            ->assertNotFound();
    }

    public function test_cashier_can_not_view_other_cashiers_receipt(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $sale = $this->createSale($otherCashier, 'completed');

        $this->actingAs($cashier)
            ->get(route('sales.receipt', $sale))
            ->assertForbidden();
    }

    public function test_receipts_index_only_lists_completed_sales_visible_to_user(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $ownCompleted = $this->createSale($cashier, 'completed');
        $this->createSale($cashier, 'cancelled');
        $this->createSale($otherCashier, 'completed');

        $this->actingAs($cashier)
            ->get(route('receipts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Receipts/Index')
                ->has('sales.data', 1)
                ->where('sales.data.0.id', $ownCompleted->id)
            );
    }

    public function test_employee_can_not_access_receipts(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $sale = $this->createSale($cashier, 'completed');

        $this->actingAs($employee)->get(route('receipts.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('sales.receipt', $sale))->assertForbidden();
    }

    private function createSale(User $user, string $status): Sale
    {
        $sale = Sale::create([
            'customer_id' => null,
            'user_id' => $user->id,
            'sale_code' => 'SAL-TEST-'.fake()->unique()->numerify('####'),
            'sale_date' => now(),
            'subtotal' => 12000,
            'discount' => 0,
            'total_amount' => 12000,
            'paid_amount' => 15000,
            'change_amount' => 3000,
            'payment_method' => 'cash',
            'status' => $status,
            'notes' => null,
        ]);

        $sale->items()->create([
            'product_id' => $this->createProduct()->id,
            'quantity' => 1,
            'purchase_price_snapshot' => 8000,
            'selling_price' => 12000,
            'discount' => 0,
            'subtotal' => 12000,
        ]);

        return $sale;
    }

    private function createProduct(): Product
    {
        $category = Category::first() ?? Category::create(['name' => 'Sembako']);
        $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        return Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'code' => 'PRD-'.fake()->unique()->numerify('#####'),
            'name' => fake()->words(2, true),
            'purchase_price' => 8000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
    }
}
