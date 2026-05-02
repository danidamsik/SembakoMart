<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Product::query()
            ->with(['category:id,name', 'unit:id,symbol'])
            ->withCount(['purchaseItems', 'saleItems', 'stockMovements'])
            ->when($request->search, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('code', 'like', "%$search%")
                    ->orWhere('name', 'like', "%$search%");
            }))
            ->when($request->category_id, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($request->stock_status, function ($query, $status) {
                if ($status === 'low') {
                    $query->whereColumn('stock', '<=', 'low_stock_threshold')->where('stock', '>', 0);
                }

                if ($status === 'out') {
                    $query->where('stock', 0);
                }
            })
            ->latest();

        return Inertia::render('Products/Index', [
            'products' => $query->paginate(20)->withQueryString()->through(fn (Product $product): array => $this->serializeProduct($product)),
            'filters' => $request->only(['search', 'category_id', 'stock_status']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->can('manage-products'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Form', [
            'product' => null,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'symbol']),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $product = DB::transaction(function () use ($request, $data): Product {
            $initialStock = (float) $data['stock'];
            $data['code'] = $data['code'] ?: $this->generateCode();

            if ($request->hasFile('image')) {
                $data['image_path'] = $request->file('image')->store('products');
            }

            unset($data['image']);

            $product = Product::create($data);

            if ($initialStock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'adjustment',
                    'reference_type' => 'opening_stock',
                    'reference_id' => null,
                    'quantity_in' => $initialStock,
                    'quantity_out' => 0,
                    'stock_before' => 0,
                    'stock_after' => $initialStock,
                    'notes' => 'Stok awal produk',
                ]);
            }

            return $product;
        });

        ActivityLogger::log($request, 'create_product', 'products', 'Produk dibuat.', 'products', $product->id, [
            'code' => $product->code,
            'name' => $product->name,
            'purchase_price' => (float) $product->purchase_price,
            'selling_price' => (float) $product->selling_price,
            'stock' => (float) $product->stock,
            'is_active' => (bool) $product->is_active,
        ]);

        return redirect()->route('products.index')->with('success', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Products/Form', [
            'product' => $this->serializeProduct($product->load(['category:id,name', 'unit:id,symbol'])),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'symbol']),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $before = $product->only(['code', 'name', 'purchase_price', 'selling_price', 'low_stock_threshold', 'is_active']);

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::delete($product->image_path);
            }

            $data['image_path'] = $request->file('image')->store('products');
        }

        unset($data['image'], $data['stock']);

        $product->update($data);

        ActivityLogger::log($request, 'update_product', 'products', 'Produk diperbarui.', 'products', $product->id, [
            'before' => $before,
            'after' => [
                'code' => $product->code,
                'name' => $product->name,
                'purchase_price' => (float) $product->purchase_price,
                'selling_price' => (float) $product->selling_price,
                'low_stock_threshold' => (float) $product->low_stock_threshold,
                'is_active' => (bool) $product->is_active,
            ],
        ]);

        if ((float) $before['purchase_price'] !== (float) $product->purchase_price || (float) $before['selling_price'] !== (float) $product->selling_price) {
            ActivityLogger::log($request, 'change_product_price', 'products', 'Harga produk berubah.', 'products', $product->id, [
                'code' => $product->code,
                'name' => $product->name,
                'before' => [
                    'purchase_price' => (float) $before['purchase_price'],
                    'selling_price' => (float) $before['selling_price'],
                ],
                'after' => [
                    'purchase_price' => (float) $product->purchase_price,
                    'selling_price' => (float) $product->selling_price,
                ],
            ]);
        }

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->purchaseItems()->exists() || $product->saleItems()->exists() || $product->stockMovements()->exists()) {
            throw ValidationException::withMessages(['product' => 'Produk yang sudah terkait transaksi atau stock movement tidak dapat dihapus.']);
        }

        if ($product->image_path) {
            Storage::delete($product->image_path);
        }

        ActivityLogger::log(request(), 'delete_product', 'products', 'Produk dihapus.', 'products', $product->id, [
            'code' => $product->code,
            'name' => $product->name,
            'purchase_price' => (float) $product->purchase_price,
            'selling_price' => (float) $product->selling_price,
        ]);

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    private function serializeProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'category_id' => $product->category_id,
            'unit_id' => $product->unit_id,
            'code' => $product->code,
            'name' => $product->name,
            'description' => $product->description,
            'category' => $product->category?->name,
            'unit' => $product->unit?->symbol,
            'purchase_price' => (float) $product->purchase_price,
            'selling_price' => (float) $product->selling_price,
            'stock' => (float) $product->stock,
            'low_stock_threshold' => (float) $product->low_stock_threshold,
            'image_path' => $product->image_path,
            'is_active' => $product->is_active,
            'stock_status' => $product->stock <= 0 ? 'Habis' : ($product->stock <= $product->low_stock_threshold ? 'Menipis' : 'Aman'),
            'can_delete' => (($product->purchase_items_count ?? 0) + ($product->sale_items_count ?? 0) + ($product->stock_movements_count ?? 0)) === 0,
        ];
    }

    private function generateCode(): string
    {
        $prefix = 'PRD-'.now()->format('Ymd').'-';
        $lastCode = Product::where('code', 'like', "$prefix%")->max('code');

        return CodeGenerator::next($prefix, $lastCode);
    }
}
