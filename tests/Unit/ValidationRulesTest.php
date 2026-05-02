<?php

namespace Tests\Unit;

use App\Http\Requests\ExpenseRequest;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\PurchaseRequest;
use App\Http\Requests\SaleRequest;
use App\Http\Requests\StockAdjustmentRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidationRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_request_rejects_negative_discount_and_quantity(): void
    {
        $product = $this->createProduct();

        $validator = Validator::make([
            'paid_amount' => 10000,
            'payment_method' => 'cash',
            'discount' => -1,
            'items' => [
                ['product_id' => $product->id, 'quantity' => -1, 'discount' => 0],
            ],
        ], (new SaleRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('discount', $validator->errors()->messages());
        $this->assertArrayHasKey('items.0.quantity', $validator->errors()->messages());
    }

    public function test_purchase_request_rejects_negative_quantity_and_price(): void
    {
        $product = $this->createProduct();

        $validator = Validator::make([
            'purchase_date' => now()->toDateString(),
            'status' => 'draft',
            'discount' => 0,
            'items' => [
                ['product_id' => $product->id, 'quantity' => -1, 'purchase_price' => -5000],
            ],
        ], (new PurchaseRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('items.0.quantity', $validator->errors()->messages());
        $this->assertArrayHasKey('items.0.purchase_price', $validator->errors()->messages());
    }

    public function test_product_request_rejects_negative_prices_and_stock(): void
    {
        $category = Category::create(['name' => 'Beras']);
        $unit = Unit::create(['name' => 'Kg', 'symbol' => 'kg']);

        $validator = Validator::make([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Produk',
            'purchase_price' => -1,
            'selling_price' => -1,
            'stock' => -1,
            'low_stock_threshold' => -1,
            'is_active' => true,
        ], (new ProductRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('purchase_price', $validator->errors()->messages());
        $this->assertArrayHasKey('selling_price', $validator->errors()->messages());
        $this->assertArrayHasKey('stock', $validator->errors()->messages());
        $this->assertArrayHasKey('low_stock_threshold', $validator->errors()->messages());
    }

    public function test_expense_request_rejects_negative_amount(): void
    {
        $validator = Validator::make([
            'expense_date' => now()->toDateString(),
            'category' => 'Operasional',
            'amount' => -1000,
        ], (new ExpenseRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('amount', $validator->errors()->messages());
    }

    public function test_stock_adjustment_request_rejects_negative_quantity(): void
    {
        $request = StockAdjustmentRequest::create('/stock/adjustments', 'POST', [
            'product_id' => $this->createProduct()->id,
            'mode' => 'set',
            'quantity' => -1,
            'reason' => 'Koreksi stok',
        ]);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('quantity', $validator->errors()->messages());
    }

    private function createProduct(): Product
    {
        $category = Category::first() ?? Category::create(['name' => 'Sembako']);
        $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        return Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'code' => 'VAL-'.fake()->unique()->numerify('#####'),
            'name' => 'Produk Validasi',
            'purchase_price' => 10000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
    }
}
