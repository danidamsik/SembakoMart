<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StockManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_can_view_product_stock_page_but_only_super_admin_can_adjust_stock(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->createProduct();

        $this->actingAs($cashier)->get(route('products.index'))->assertOk();
        $this->actingAs($employee)->get(route('products.index', ['stock_status' => 'attention']))->assertOk();
        $this->actingAs($employee)->get(route('stock.index'))->assertRedirect(route('products.index'));
        $this->actingAs($employee)->get(route('stock.low'))->assertRedirect(route('products.index', ['stock_status' => 'attention']));
        $this->actingAs($employee)->get(route('stock.movements'))->assertOk();

        $this->actingAs($cashier)
            ->get(route('stock.adjustments.create'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('stock.adjustments.store'), [])
            ->assertForbidden();
    }

    public function test_product_stock_page_can_filter_low_stock_with_stock_less_than_or_equal_threshold_rule(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->createProduct(['code' => 'SAFE-001', 'name' => 'Produk Aman', 'stock' => 12, 'low_stock_threshold' => 5]);
        $this->createProduct(['code' => 'LOW-001', 'name' => 'Produk Menipis', 'stock' => 5, 'low_stock_threshold' => 5]);
        $this->createProduct(['code' => 'OUT-001', 'name' => 'Produk Habis', 'stock' => 0, 'low_stock_threshold' => 3]);

        $this->actingAs($employee)
            ->get(route('products.index', ['stock_status' => 'attention']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->where('filters.stock_status', 'attention')
                ->has('products.data', 2)
                ->where('products.data.0.name', 'Produk Habis')
                ->where('products.data.1.name', 'Produk Menipis')
            );
    }

    public function test_super_admin_can_adjust_stock_and_creates_stock_movement(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 10]);

        $this->actingAs($superAdmin)
            ->post(route('stock.adjustments.store'), [
                'product_id' => $product->id,
                'mode' => 'decrease',
                'quantity' => 3,
                'reason' => 'Koreksi hasil stock opname',
            ])
            ->assertRedirect(route('stock.movements'));

        $product->refresh();
        $this->assertSame(7.0, (float) $product->stock);

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('adjustment', $movement->type);
        $this->assertSame('manual_adjustment', $movement->reference_type);
        $this->assertSame(0.0, (float) $movement->quantity_in);
        $this->assertSame(3.0, (float) $movement->quantity_out);
        $this->assertSame(10.0, (float) $movement->stock_before);
        $this->assertSame(7.0, (float) $movement->stock_after);
        $this->assertSame('Koreksi hasil stock opname', $movement->notes);
    }

    public function test_stock_adjustment_can_set_final_stock(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 4]);

        $this->actingAs($superAdmin)
            ->post(route('stock.adjustments.store'), [
                'product_id' => $product->id,
                'mode' => 'set',
                'quantity' => 9,
                'reason' => 'Set stok setelah pengecekan gudang',
            ])
            ->assertRedirect(route('stock.movements'));

        $product->refresh();
        $this->assertSame(9.0, (float) $product->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'reference_type' => 'manual_adjustment',
        ]);
    }

    public function test_stock_adjustment_requires_reason(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 10]);

        $this->actingAs($superAdmin)
            ->post(route('stock.adjustments.store'), [
                'product_id' => $product->id,
                'mode' => 'increase',
                'quantity' => 2,
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(10.0, (float) $product->fresh()->stock);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $product->id]);
    }

    public function test_stock_adjustment_can_not_make_stock_negative(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 2]);

        $this->actingAs($superAdmin)
            ->post(route('stock.adjustments.store'), [
                'product_id' => $product->id,
                'mode' => 'decrease',
                'quantity' => 3,
                'reason' => 'Koreksi barang rusak',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(2.0, (float) $product->fresh()->stock);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $product->id]);
    }

    public function test_product_update_can_change_stock_and_creates_stock_movement(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 8]);

        $this->actingAs($superAdmin)
            ->put(route('products.update', $product), [
                'category_id' => $product->category_id,
                'unit_id' => $product->unit_id,
                'code' => $product->code,
                'name' => $product->name,
                'description' => $product->description,
                'purchase_price' => $product->purchase_price,
                'selling_price' => $product->selling_price,
                'stock' => 99,
                'low_stock_threshold' => $product->low_stock_threshold,
                'is_active' => true,
            ])
            ->assertRedirect(route('products.index'));

        $this->assertSame(99.0, (float) $product->fresh()->stock);

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('adjustment', $movement->type);
        $this->assertSame('product_update', $movement->reference_type);
        $this->assertSame(91.0, (float) $movement->quantity_in);
        $this->assertSame(0.0, (float) $movement->quantity_out);
        $this->assertSame(8.0, (float) $movement->stock_before);
        $this->assertSame(99.0, (float) $movement->stock_after);
        $this->assertSame('Stok diperbarui dari form produk', $movement->notes);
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
