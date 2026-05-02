<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchaseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_completed_purchase_that_adds_stock_and_movements(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $supplier = Supplier::create(['name' => 'Supplier Utama', 'is_active' => true]);
        $product = $this->createProduct(['stock' => 5, 'purchase_price' => 10000]);

        $this->actingAs($superAdmin)
            ->post(route('purchases.store'), [
                'supplier_id' => $supplier->id,
                'purchase_date' => '2026-05-02',
                'status' => 'completed',
                'discount' => 1000,
                'notes' => 'Restock mingguan',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 4, 'purchase_price' => 12000],
                ],
            ])
            ->assertRedirect();

        $purchase = Purchase::with('items')->firstOrFail();
        $product->refresh();

        $this->assertSame('completed', $purchase->status);
        $this->assertStringStartsWith('PUR-'.now()->format('Ymd').'-', $purchase->purchase_code);
        $this->assertSame(48000.0, (float) $purchase->subtotal);
        $this->assertSame(47000.0, (float) $purchase->total_amount);
        $this->assertSame(9.0, (float) $product->stock);
        $this->assertSame(12000.0, (float) $purchase->items->first()->purchase_price);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'purchase',
            'reference_type' => 'purchases',
            'reference_id' => $purchase->id,
        ]);
    }

    public function test_employee_can_create_draft_purchase_without_changing_stock(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $product = $this->createProduct(['stock' => 5]);

        $this->actingAs($employee)
            ->post(route('purchases.store'), [
                'supplier_id' => null,
                'purchase_date' => '2026-05-02',
                'status' => 'draft',
                'discount' => 0,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 3, 'purchase_price' => 11000],
                ],
            ])
            ->assertRedirect();

        $purchase = Purchase::firstOrFail();

        $this->assertSame('draft', $purchase->status);
        $this->assertSame(5.0, (float) $product->fresh()->stock);
        $this->assertDatabaseMissing('stock_movements', ['reference_id' => $purchase->id, 'reference_type' => 'purchases']);

        $this->actingAs($employee)
            ->get(route('purchases.drafts'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Index')
                ->where('draftOnly', true)
                ->has('purchases.data', 1)
            );
    }

    public function test_employee_can_not_create_completed_purchase(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $product = $this->createProduct(['stock' => 5]);

        $this->actingAs($employee)
            ->post(route('purchases.store'), [
                'supplier_id' => null,
                'purchase_date' => '2026-05-02',
                'status' => 'completed',
                'discount' => 0,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 3, 'purchase_price' => 11000],
                ],
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('purchases', 0);
        $this->assertSame(5.0, (float) $product->fresh()->stock);
    }

    public function test_discount_can_not_exceed_purchase_subtotal(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 5]);

        $this->actingAs($superAdmin)
            ->post(route('purchases.store'), [
                'supplier_id' => null,
                'purchase_date' => '2026-05-02',
                'status' => 'completed',
                'discount' => 50000,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'purchase_price' => 10000],
                ],
            ])
            ->assertSessionHasErrors('discount');

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_super_admin_can_cancel_completed_purchase_and_reverse_stock(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 5]);
        $purchase = $this->createCompletedPurchase($superAdmin, $product, 4);

        $this->assertSame(9.0, (float) $product->fresh()->stock);

        $this->actingAs($superAdmin)
            ->post(route('purchases.cancel', $purchase))
            ->assertRedirect(route('purchases.show', $purchase));

        $this->assertSame('cancelled', $purchase->fresh()->status);
        $this->assertSame(5.0, (float) $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'cancel_purchase',
            'reference_type' => 'purchases',
            'reference_id' => $purchase->id,
        ]);
    }

    public function test_completed_purchase_cancellation_is_rejected_when_stock_is_not_enough(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 1]);
        $purchase = $this->createCompletedPurchase($superAdmin, $product, 4);

        $product->update(['stock' => 2]);

        $this->actingAs($superAdmin)
            ->post(route('purchases.cancel', $purchase))
            ->assertSessionHasErrors('purchase');

        $this->assertSame('completed', $purchase->fresh()->status);
        $this->assertSame(2.0, (float) $product->fresh()->stock);
    }

    public function test_employee_can_not_view_other_users_purchase_detail(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $otherEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $product = $this->createProduct();
        $purchase = $this->createDraftPurchase($otherEmployee, $product);

        $this->actingAs($employee)
            ->get(route('purchases.show', $purchase))
            ->assertForbidden();
    }

    private function createCompletedPurchase(User $user, Product $product, float $quantity): Purchase
    {
        $this->actingAs($user)->post(route('purchases.store'), [
            'supplier_id' => null,
            'purchase_date' => '2026-05-02',
            'status' => 'completed',
            'discount' => 0,
            'items' => [
                ['product_id' => $product->id, 'quantity' => $quantity, 'purchase_price' => 10000],
            ],
        ]);

        return Purchase::latest('id')->firstOrFail();
    }

    private function createDraftPurchase(User $user, Product $product): Purchase
    {
        $purchase = Purchase::create([
            'supplier_id' => null,
            'user_id' => $user->id,
            'purchase_code' => 'PUR-TEST-'.fake()->unique()->numerify('####'),
            'purchase_date' => '2026-05-02',
            'subtotal' => 10000,
            'discount' => 0,
            'total_amount' => 10000,
            'status' => 'draft',
            'notes' => null,
        ]);

        $purchase->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'purchase_price' => 10000,
            'subtotal' => 10000,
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
            'purchase_price' => 10000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ], $overrides));
    }
}
