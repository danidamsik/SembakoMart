<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;
use App\Support\SaleCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function pos(Request $request): Response
    {
        return Inertia::render('Pos/Index', [
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->where('is_active', true)
            ->with('unit:id,symbol')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('code', 'like', "%$search%")
                    ->orWhere('name', 'like', "%$search%");
            }))
            ->orderByRaw('stock <= 0')
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'unit_id', 'code', 'name', 'purchase_price', 'selling_price', 'stock'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'label' => $product->code.' - '.$product->name,
                'unit' => $product->unit?->symbol,
                'selling_price' => (float) $product->selling_price,
                'stock' => (float) $product->stock,
                'can_sell' => (float) $product->stock > 0,
            ]);

        return response()->json(['products' => $products]);
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $sale = DB::transaction(function () use ($request, $data): Sale {
            $items = collect($data['items'])->map(function (array $item): array {
                return [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (float) $item['quantity'],
                    'discount' => (float) ($item['discount'] ?? 0),
                ];
            });

            $productIds = $items->pluck('product_id')->all();
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
            $saleItems = [];
            $subtotal = 0.0;

            foreach ($items as $index => $item) {
                $product = $products->get($item['product_id']);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        "items.$index.product_id" => 'Produk tidak tersedia untuk transaksi.',
                    ]);
                }

                $quantity = (float) $item['quantity'];
                $stockBefore = (float) $product->stock;

                if ($stockBefore <= 0 || $quantity > $stockBefore) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => 'Stok produk '.$product->name.' tidak mencukupi.',
                    ]);
                }

                $sellingPrice = (float) $product->selling_price;
                $itemGross = $quantity * $sellingPrice;
                $itemDiscount = (float) $item['discount'];

                if ($itemDiscount > $itemGross) {
                    throw ValidationException::withMessages([
                        "items.$index.discount" => 'Diskon item tidak boleh lebih besar dari subtotal item.',
                    ]);
                }

                $itemSubtotal = $itemGross - $itemDiscount;
                $subtotal += $itemSubtotal;

                $saleItems[] = [
                    'product' => $product,
                    'data' => [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'purchase_price_snapshot' => (float) $product->purchase_price,
                        'selling_price' => $sellingPrice,
                        'discount' => $itemDiscount,
                        'subtotal' => $itemSubtotal,
                    ],
                ];
            }

            $paymentMethod = $data['payment_method'];
            $summary = SaleCalculator::summarize(
                array_map(fn (array $item): array => $item['data'], $saleItems),
                (float) ($data['discount'] ?? 0),
                $paymentMethod,
                (float) $data['paid_amount'],
            );

            $sale = Sale::create([
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => $request->user()->id,
                'sale_code' => $this->generateCode(),
                'sale_date' => now(),
                'subtotal' => $summary['subtotal'],
                'discount' => $summary['discount'],
                'total_amount' => $summary['total_amount'],
                'paid_amount' => $summary['paid_amount'],
                'change_amount' => $summary['change_amount'],
                'payment_method' => $paymentMethod,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($saleItems as $item) {
                $product = $item['product'];
                $stockBefore = (float) $product->stock;
                $quantity = (float) $item['data']['quantity'];
                $stockAfter = $stockBefore - $quantity;

                $sale->items()->create($item['data']);
                $product->update(['stock' => $stockAfter]);

                $product->stockMovements()->create([
                    'user_id' => $request->user()->id,
                    'type' => 'sale',
                    'reference_type' => 'sales',
                    'reference_id' => $sale->id,
                    'quantity_in' => 0,
                    'quantity_out' => $quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'notes' => 'Penjualan '.$sale->sale_code,
                ]);
            }

            return $sale;
        });

        ActivityLogger::log($request, 'complete_sale', 'sales', 'Penjualan completed disimpan.', 'sales', $sale->id, [
            'sale_code' => $sale->sale_code,
            'total_amount' => (float) $sale->total_amount,
            'payment_method' => $sale->payment_method,
            'items_count' => $sale->items()->count(),
        ]);

        return redirect()->route('sales.show', $sale)->with('success', 'Penjualan berhasil disimpan.');
    }

    public function index(Request $request): Response
    {
        $query = Sale::query()
            ->with(['customer:id,name', 'user:id,name'])
            ->withCount('items')
            ->when(! $request->user()->isSuperAdmin(), fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->payment_method, fn ($query, $method) => $query->where('payment_method', $method))
            ->when($request->date_from, fn ($query, $date) => $query->whereDate('sale_date', '>=', $date))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('sale_date', '<=', $date))
            ->latest('sale_date')
            ->latest('id');

        return Inertia::render('Sales/Index', [
            'sales' => $query->paginate(20)->withQueryString()->through(fn (Sale $sale): array => $this->serializeSale($sale)),
            'filters' => $request->only(['status', 'payment_method', 'date_from', 'date_to']),
            'canCancel' => $request->user()->can('cancel-sales'),
        ]);
    }

    public function show(Sale $sale): Response
    {
        if (! request()->user()->isSuperAdmin() && $sale->user_id !== request()->user()->id) {
            abort(403);
        }

        $sale->load(['customer:id,name,phone', 'user:id,name', 'items.product:id,code,name,unit_id', 'items.product.unit:id,symbol']);

        return Inertia::render('Sales/Show', [
            'sale' => $this->serializeSale($sale, true),
            'canCancel' => request()->user()->can('cancel-sales') && $sale->status !== 'cancelled',
        ]);
    }

    public function cancel(Sale $sale): RedirectResponse
    {
        abort_unless(request()->user()->can('cancel-sales'), 403);

        $sale = DB::transaction(function () use ($sale): Sale {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'sale' => 'Penjualan sudah dibatalkan.',
                ]);
            }

            $sale->load('items');

            foreach ($sale->items as $item) {
                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                $stockBefore = (float) $product->stock;
                $quantity = (float) $item->quantity;
                $stockAfter = $stockBefore + $quantity;

                $product->update(['stock' => $stockAfter]);

                $product->stockMovements()->create([
                    'user_id' => request()->user()->id,
                    'type' => 'cancel_sale',
                    'reference_type' => 'sales',
                    'reference_id' => $sale->id,
                    'quantity_in' => $quantity,
                    'quantity_out' => 0,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'notes' => 'Pembatalan penjualan '.$sale->sale_code,
                ]);
            }

            $sale->update(['status' => 'cancelled']);

            return $sale;
        });

        ActivityLogger::log(request(), 'cancel_sale', 'sales', 'Penjualan dibatalkan.', 'sales', $sale->id, [
            'sale_code' => $sale->sale_code,
            'total_amount' => (float) $sale->total_amount,
            'payment_method' => $sale->payment_method,
            'items_count' => $sale->items()->count(),
        ]);

        return redirect()->route('sales.show', $sale)->with('success', 'Penjualan berhasil dibatalkan.');
    }

    private function serializeSale(Sale $sale, bool $withItems = false): array
    {
        $data = [
            'id' => $sale->id,
            'sale_code' => $sale->sale_code,
            'sale_date' => optional($sale->sale_date)->timezone(config('app.timezone'))->format('d M Y H:i'),
            'customer' => $sale->customer?->name ?? 'Umum',
            'user' => $sale->user?->name ?? '-',
            'subtotal' => (float) $sale->subtotal,
            'discount' => (float) $sale->discount,
            'total_amount' => (float) $sale->total_amount,
            'paid_amount' => (float) $sale->paid_amount,
            'change_amount' => (float) $sale->change_amount,
            'payment_method' => $sale->payment_method,
            'status' => $sale->status,
            'notes' => $sale->notes,
            'items_count' => $sale->items_count ?? $sale->items->count(),
        ];

        if ($withItems) {
            $data['items'] = $sale->items->map(fn ($item): array => [
                'id' => $item->id,
                'product' => trim(($item->product?->code ? $item->product->code.' - ' : '').($item->product?->name ?? '-')),
                'unit' => $item->product?->unit?->symbol,
                'quantity' => (float) $item->quantity,
                'purchase_price_snapshot' => (float) $item->purchase_price_snapshot,
                'selling_price' => (float) $item->selling_price,
                'discount' => (float) $item->discount,
                'subtotal' => (float) $item->subtotal,
            ]);
        }

        return $data;
    }

    private function generateCode(): string
    {
        $prefix = 'SAL-'.now()->format('Ymd').'-';
        $lastCode = Sale::where('sale_code', 'like', "$prefix%")->max('sale_code');

        return CodeGenerator::next($prefix, $lastCode);
    }
}
