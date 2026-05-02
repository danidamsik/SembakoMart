<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockAdjustmentRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\ActivityLogger;
use App\Support\StockCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->stockPage($request, false);
    }

    public function low(Request $request): Response
    {
        return $this->stockPage($request, true);
    }

    public function movements(Request $request): Response
    {
        $movements = StockMovement::query()
            ->with(['product:id,code,name,unit_id', 'product.unit:id,symbol', 'user:id,name'])
            ->when($request->product_id, fn ($query, $productId) => $query->where('product_id', $productId))
            ->when($request->type, fn ($query, $type) => $query->where('type', $type))
            ->when($request->date_from, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (StockMovement $movement): array => [
                'id' => $movement->id,
                'product' => trim(($movement->product?->code ? $movement->product->code.' - ' : '').($movement->product?->name ?? '-')),
                'unit' => $movement->product?->unit?->symbol,
                'user' => $movement->user?->name ?? '-',
                'type' => $movement->type,
                'reference_type' => $movement->reference_type,
                'quantity_in' => (float) $movement->quantity_in,
                'quantity_out' => (float) $movement->quantity_out,
                'stock_before' => (float) $movement->stock_before,
                'stock_after' => (float) $movement->stock_after,
                'notes' => $movement->notes,
                'created_at' => optional($movement->created_at)->timezone(config('app.timezone'))->format('d M Y H:i'),
            ]);

        return Inertia::render('Stock/Movements', [
            'movements' => $movements,
            'filters' => $request->only(['product_id', 'type', 'date_from', 'date_to']),
            'products' => Product::orderBy('name')->get(['id', 'code', 'name']),
            'canAdjust' => $request->user()->can('adjust-stock'),
        ]);
    }

    public function createAdjustment(): Response
    {
        return Inertia::render('Stock/Adjustment', [
            'products' => Product::query()
                ->with('unit:id,symbol')
                ->orderBy('name')
                ->get(['id', 'unit_id', 'code', 'name', 'stock'])
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'label' => $product->code.' - '.$product->name,
                    'stock' => (float) $product->stock,
                    'unit' => $product->unit?->symbol,
                ]),
        ]);
    }

    public function storeAdjustment(StockAdjustmentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $movement = DB::transaction(function () use ($request, $data): StockMovement {
            $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $stockBefore = (float) $product->stock;
            $adjustment = StockCalculator::adjust($stockBefore, $data['mode'], (float) $data['quantity']);

            $product->update(['stock' => $adjustment['stock_after']]);

            return StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => 'adjustment',
                'reference_type' => 'manual_adjustment',
                'reference_id' => null,
                'quantity_in' => $adjustment['quantity_in'],
                'quantity_out' => $adjustment['quantity_out'],
                'stock_before' => $adjustment['stock_before'],
                'stock_after' => $adjustment['stock_after'],
                'notes' => $data['reason'],
            ]);
        });

        ActivityLogger::log($request, 'stock_adjustment', 'stock', 'Penyesuaian stok manual dicatat.', 'stock_movements', $movement->id, [
            'product_id' => $movement->product_id,
            'mode' => $data['mode'],
            'quantity_in' => (float) $movement->quantity_in,
            'quantity_out' => (float) $movement->quantity_out,
            'stock_before' => (float) $movement->stock_before,
            'stock_after' => (float) $movement->stock_after,
            'reason' => $movement->notes,
        ]);

        return redirect()->route('stock.movements')->with('success', 'Penyesuaian stok berhasil dicatat.');
    }

    private function stockPage(Request $request, bool $lowOnly): Response
    {
        $query = Product::query()
            ->with(['category:id,name', 'unit:id,symbol'])
            ->when($lowOnly, fn ($query) => $query->whereColumn('stock', '<=', 'low_stock_threshold'))
            ->when($request->search, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('code', 'like', "%$search%")
                    ->orWhere('name', 'like', "%$search%");
            }))
            ->when($request->category_id, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when(! $lowOnly && $request->stock_status, function ($query) use ($request) {
                if ($request->stock_status === 'safe') {
                    $query->whereColumn('stock', '>', 'low_stock_threshold');
                }

                if ($request->stock_status === 'low') {
                    $query->whereColumn('stock', '<=', 'low_stock_threshold')->where('stock', '>', 0);
                }

                if ($request->stock_status === 'out') {
                    $query->where('stock', 0);
                }
            })
            ->orderBy('stock')
            ->orderBy('name');

        return Inertia::render('Stock/Index', [
            'products' => $query->paginate(20)->withQueryString()->through(fn (Product $product): array => $this->serializeStockProduct($product)),
            'filters' => $request->only(['search', 'category_id', 'stock_status']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'lowOnly' => $lowOnly,
            'canAdjust' => $request->user()->can('adjust-stock'),
        ]);
    }

    private function serializeStockProduct(Product $product): array
    {
        $stock = (float) $product->stock;
        $threshold = (float) $product->low_stock_threshold;

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'category' => $product->category?->name,
            'unit' => $product->unit?->symbol,
            'stock' => $stock,
            'low_stock_threshold' => $threshold,
            'is_active' => $product->is_active,
            'stock_status' => $stock <= 0 ? 'Habis' : ($stock <= $threshold ? 'Menipis' : 'Aman'),
        ];
    }
}
