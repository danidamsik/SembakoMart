<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MasterDataProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_product_with_auto_code_and_opening_stock_movement(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $category = Category::create(['name' => 'Beras']);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $this->actingAs($superAdmin)
            ->post(route('products.store'), [
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'code' => '',
                'name' => 'Beras Premium',
                'description' => 'Beras pulen kemasan 5kg.',
                'purchase_price' => 60000,
                'selling_price' => 70000,
                'stock' => 12,
                'low_stock_threshold' => 3,
                'is_active' => true,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Beras Premium')->firstOrFail();

        $this->assertStringStartsWith('PRD-'.now()->format('Ymd').'-', $product->code);
        $this->assertSame(12.0, (float) $product->stock);

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('adjustment', $movement->type);
        $this->assertSame('opening_stock', $movement->reference_type);
        $this->assertSame(12.0, (float) $movement->quantity_in);
        $this->assertSame(12.0, (float) $movement->stock_after);
    }

    public function test_new_product_without_initial_stock_is_saved_with_zero_stock_without_movement(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $category = Category::create(['name' => 'Minyak']);
        $unit = Unit::create(['name' => 'Botol', 'symbol' => 'btl']);

        $this->actingAs($superAdmin)
            ->post(route('products.store'), [
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'code' => 'MNY-001',
                'name' => 'Minyak Goreng',
                'purchase_price' => 15000,
                'selling_price' => 18000,
                'stock' => 0,
                'low_stock_threshold' => 5,
                'is_active' => true,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('code', 'MNY-001')->firstOrFail();

        $this->assertSame(0.0, (float) $product->stock);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $product->id]);
    }

    public function test_product_with_stock_movement_can_not_be_deleted(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct();

        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $superAdmin->id,
            'type' => 'adjustment',
            'reference_type' => 'opening_stock',
            'quantity_in' => 5,
            'quantity_out' => 0,
            'stock_before' => 0,
            'stock_after' => 5,
            'notes' => 'Stok awal',
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('products.destroy', $product))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_cashier_can_view_products_and_create_simple_customer_but_can_not_manage_products(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $this->createProduct();

        $this->actingAs($cashier)
            ->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->where('canManage', false)
            );

        $this->actingAs($cashier)
            ->get(route('products.create'))
            ->assertForbidden();

        $this->actingAs($cashier)
            ->post(route('customers.store'), [
                'name' => 'Pelanggan Baru',
                'phone' => '08123456789',
                'address' => 'Jl. Pasar 1',
            ])
            ->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', ['name' => 'Pelanggan Baru']);
    }

    public function test_employee_can_view_master_product_data_but_can_not_view_customers(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $this->createProduct();

        $this->actingAs($employee)->get(route('products.index'))->assertOk();
        $this->actingAs($employee)->get(route('categories.index'))->assertOk();
        $this->actingAs($employee)->get(route('units.index'))->assertOk();
        $this->actingAs($employee)->get(route('suppliers.index'))->assertOk();
        $this->actingAs($employee)->get(route('customers.index'))->assertForbidden();
    }

    public function test_customer_with_sales_can_not_be_deleted(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $customer = Customer::create(['name' => 'Pelanggan Tetap']);

        $customer->sales()->create([
            'user_id' => $superAdmin->id,
            'sale_code' => 'SALE-TEST-DELETE',
            'sale_date' => now(),
            'subtotal' => 10000,
            'discount' => 0,
            'total_amount' => 10000,
            'paid_amount' => 10000,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('customers.destroy', $customer))
            ->assertSessionHasErrors('item');

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::first() ?? Category::create(['name' => 'Sembako']);
        $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'code' => 'PRD-TEST-001',
            'name' => 'Produk Test',
            'purchase_price' => 10000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ], $overrides));
    }
}
