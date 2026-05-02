<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendTamperingSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_request_ignores_forged_frontend_totals_and_prices(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);
        $product = $this->createProduct(['selling_price' => 15000, 'purchase_price' => 9000, 'stock' => 10]);

        $this->actingAs($cashier)
            ->post(route('sales.store'), [
                'subtotal' => 1,
                'total_amount' => 1,
                'paid_amount' => 30000,
                'discount' => 0,
                'payment_method' => 'cash',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'discount' => 0,
                        'selling_price' => 1,
                        'subtotal' => 1,
                    ],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::with('items')->firstOrFail();

        $this->assertSame(30000.0, (float) $sale->subtotal);
        $this->assertSame(30000.0, (float) $sale->total_amount);
        $this->assertSame(15000.0, (float) $sale->items->first()->selling_price);
    }

    public function test_purchase_request_ignores_forged_frontend_subtotals(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $supplier = Supplier::create(['name' => 'Supplier Test', 'is_active' => true]);
        $product = $this->createProduct(['purchase_price' => 10000, 'stock' => 2]);

        $this->actingAs($superAdmin)
            ->post(route('purchases.store'), [
                'supplier_id' => $supplier->id,
                'purchase_date' => now()->toDateString(),
                'status' => 'completed',
                'discount' => 1000,
                'subtotal' => 1,
                'total_amount' => 1,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 3,
                        'purchase_price' => 12000,
                        'subtotal' => 1,
                    ],
                ],
            ])
            ->assertRedirect();

        $purchase = \App\Models\Purchase::with('items')->firstOrFail();

        $this->assertSame(36000.0, (float) $purchase->subtotal);
        $this->assertSame(35000.0, (float) $purchase->total_amount);
        $this->assertSame(36000.0, (float) $purchase->items->first()->subtotal);
    }

    public function test_cashier_cannot_escalate_role_by_accessing_user_management(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_CASHIER]);

        $this->actingAs($cashier)
            ->post(route('users.store'), [
                'name' => 'Hacker',
                'email' => 'hacker@example.test',
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertForbidden();
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::first() ?? Category::create(['name' => 'Sembako']);
        $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'code' => 'SEC-'.fake()->unique()->numerify('#####'),
            'name' => 'Produk Security',
            'purchase_price' => 10000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ], $overrides));
    }
}
