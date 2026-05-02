<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SalesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_create_completed_sale_that_reduces_stock_and_creates_movement(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $customer = Customer::create(['name' => 'Pelanggan Tetap']);
        $product = $this->createProduct([
            'stock' => 10,
            'purchase_price' => 9000,
            'selling_price' => 15000,
        ]);

        $this->actingAs($cashier)
            ->post(route('sales.store'), [
                'customer_id' => $customer->id,
                'discount' => 2000,
                'paid_amount' => 30000,
                'payment_method' => 'cash',
                'notes' => 'Belanja harian',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'discount' => 1000],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::with('items')->firstOrFail();
        $product->refresh();

        $this->assertSame('completed', $sale->status);
        $this->assertStringStartsWith('SAL-'.now()->format('Ymd').'-', $sale->sale_code);
        $this->assertSame(29000.0, (float) $sale->subtotal);
        $this->assertSame(27000.0, (float) $sale->total_amount);
        $this->assertSame(3000.0, (float) $sale->change_amount);
        $this->assertSame(8.0, (float) $product->stock);

        $item = $sale->items->first();
        $this->assertSame(9000.0, (float) $item->purchase_price_snapshot);
        $this->assertSame(15000.0, (float) $item->selling_price);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'reference_type' => 'sales',
            'reference_id' => $sale->id,
        ]);
    }

    public function test_sale_is_rejected_when_stock_is_not_enough_or_zero(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct(['stock' => 1]);

        $this->actingAs($cashier)
            ->post(route('sales.store'), [
                'customer_id' => null,
                'discount' => 0,
                'paid_amount' => 20000,
                'payment_method' => 'cash',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'discount' => 0],
                ],
            ])
            ->assertSessionHasErrors('items.0.quantity');

        $product->update(['stock' => 0]);

        $this->actingAs($cashier)
            ->post(route('sales.store'), [
                'customer_id' => null,
                'discount' => 0,
                'paid_amount' => 20000,
                'payment_method' => 'cash',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'discount' => 0],
                ],
            ])
            ->assertSessionHasErrors('items.0.quantity');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_cash_payment_must_cover_backend_total(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct(['stock' => 5, 'selling_price' => 15000]);

        $this->actingAs($cashier)
            ->post(route('sales.store'), [
                'customer_id' => null,
                'discount' => 0,
                'paid_amount' => 10000,
                'payment_method' => 'cash',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'discount' => 0],
                ],
            ])
            ->assertSessionHasErrors('paid_amount');

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(5.0, (float) $product->fresh()->stock);
    }

    public function test_non_cash_payment_sets_paid_amount_to_total(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct(['stock' => 5, 'selling_price' => 15000]);

        $this->actingAs($cashier)
            ->post(route('sales.store'), [
                'customer_id' => null,
                'discount' => 1000,
                'paid_amount' => 0,
                'payment_method' => 'qris',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'discount' => 0],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->assertSame(14000.0, (float) $sale->total_amount);
        $this->assertSame(14000.0, (float) $sale->paid_amount);
        $this->assertSame(0.0, (float) $sale->change_amount);
    }

    public function test_pos_product_search_excludes_inactive_products_and_marks_zero_stock(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $active = $this->createProduct(['code' => 'AKTIF-001', 'name' => 'Produk Aktif', 'stock' => 3, 'is_active' => true]);
        $zero = $this->createProduct(['code' => 'AKTIF-002', 'name' => 'Produk Aktif Habis', 'stock' => 0, 'is_active' => true]);
        $inactive = $this->createProduct(['code' => 'NON-001', 'name' => 'Produk Nonaktif', 'stock' => 5, 'is_active' => false]);

        $response = $this->actingAs($cashier)
            ->getJson(route('pos.products', ['search' => 'Produk']))
            ->assertOk();

        $ids = collect($response->json('products'))->pluck('id');

        $this->assertTrue($ids->contains($active->id));
        $this->assertTrue($ids->contains($zero->id));
        $this->assertFalse($ids->contains($inactive->id));
        $this->assertFalse(collect($response->json('products'))->firstWhere('id', $zero->id)['can_sell']);
    }

    public function test_cashier_only_sees_own_sales_and_can_not_view_other_sale_detail(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $otherCashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $ownSale = $this->createManualSale($cashier);
        $otherSale = $this->createManualSale($otherCashier);

        $this->actingAs($cashier)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Index')
                ->has('sales.data', 1)
                ->where('sales.data.0.id', $ownSale->id)
            );

        $this->actingAs($cashier)
            ->get(route('sales.show', $otherSale))
            ->assertForbidden();
    }

    public function test_employee_can_not_access_pos_or_sales(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)->get(route('pos.index'))->assertForbidden();
        $this->actingAs($employee)->post(route('sales.store'), [])->assertForbidden();
        $this->actingAs($employee)->get(route('sales.index'))->assertForbidden();
    }

    public function test_super_admin_can_cancel_sale_and_restore_stock(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 10]);

        $this->actingAs($cashier)->post(route('sales.store'), [
            'customer_id' => null,
            'discount' => 0,
            'paid_amount' => 40000,
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3, 'discount' => 0],
            ],
        ]);

        $sale = Sale::firstOrFail();
        $this->assertSame(7.0, (float) $product->fresh()->stock);

        $this->actingAs($superAdmin)
            ->post(route('sales.cancel', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $this->assertSame('cancelled', $sale->fresh()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'cancel_sale',
            'reference_type' => 'sales',
            'reference_id' => $sale->id,
        ]);
    }

    public function test_cashier_can_not_cancel_sale(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $sale = $this->createManualSale($cashier);

        $this->actingAs($cashier)
            ->post(route('sales.cancel', $sale))
            ->assertForbidden();
    }

    private function createManualSale(User $user): Sale
    {
        return Sale::create([
            'customer_id' => null,
            'user_id' => $user->id,
            'sale_code' => 'SAL-TEST-'.fake()->unique()->numerify('####'),
            'sale_date' => now(),
            'subtotal' => 12000,
            'discount' => 0,
            'total_amount' => 12000,
            'paid_amount' => 12000,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => 'completed',
            'notes' => null,
        ]);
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
            'purchase_price' => 10000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ], $overrides));
    }
}
