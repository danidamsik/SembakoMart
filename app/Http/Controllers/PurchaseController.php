<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;
use App\Support\PurchaseCalculator;
use App\Support\StockCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->purchaseList($request, false);
    }

    public function drafts(Request $request): Response
    {
        return $this->purchaseList($request, true);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Purchases/Form', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()
                ->where('is_active', true)
                ->with('unit:id,symbol')
                ->orderBy('name')
                ->get(['id', 'unit_id', 'code', 'name', 'purchase_price', 'stock'])
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'label' => $product->code.' - '.$product->name,
                    'purchase_price' => (float) $product->purchase_price,
                    'stock' => (float) $product->stock,
                    'unit' => $product->unit?->symbol,
                ]),
            'canComplete' => $request->user()->can('complete-purchases'),
        ]);
    }

    public function store(PurchaseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $status = $data['status'];

        if ($status === 'completed' && ! $request->user()->can('complete-purchases')) {
            throw ValidationException::withMessages([
                'status' => 'Role Anda hanya dapat membuat draft pembelian.',
            ]);
        }

        $purchase = DB::transaction(function () use ($request, $data, $status): Purchase {
            $calculation = PurchaseCalculator::calculate($data['items'], (float) ($data['discount'] ?? 0));
            $items = collect($calculation['items']);

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'] ?? null,
                'user_id' => $request->user()->id,
                'purchase_code' => $this->generateCode(),
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $calculation['subtotal'],
                'discount' => $calculation['discount'],
                'total_amount' => $calculation['total_amount'],
                'status' => $status,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $purchase->items()->create($item);

                if ($status === 'completed') {
                    $product = Product::whereKey($item['product_id'])->lockForUpdate()->firstOrFail();
                    $stockBefore = (float) $product->stock;
                    $purchasePriceBefore = (float) $product->purchase_price;
                    $stockAfter = StockCalculator::adjust($stockBefore, 'increase', (float) $item['quantity'])['stock_after'];

                    $product->update([
                        'stock' => $stockAfter,
                        'purchase_price' => $item['purchase_price'],
                    ]);

                    $product->stockMovements()->create([
                        'user_id' => $request->user()->id,
                        'type' => 'purchase',
                        'reference_type' => 'purchases',
                        'reference_id' => $purchase->id,
                        'quantity_in' => $item['quantity'],
                        'quantity_out' => 0,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'notes' => 'Pembelian '.$purchase->purchase_code,
                    ]);

                    if ($purchasePriceBefore !== (float) $product->purchase_price) {
                        ActivityLogger::log($request, 'change_product_price', 'products', 'Harga beli produk berubah dari pembelian.', 'products', $product->id, [
                            'code' => $product->code,
                            'name' => $product->name,
                            'source' => 'purchase',
                            'purchase_code' => $purchase->purchase_code,
                            'before' => [
                                'purchase_price' => $purchasePriceBefore,
                                'selling_price' => (float) $product->selling_price,
                            ],
                            'after' => [
                                'purchase_price' => (float) $product->purchase_price,
                                'selling_price' => (float) $product->selling_price,
                            ],
                        ]);
                    }
                }
            }

            return $purchase;
        });

        if ($purchase->status === 'completed') {
            ActivityLogger::log($request, 'complete_purchase', 'purchases', 'Pembelian completed disimpan.', 'purchases', $purchase->id, [
                'purchase_code' => $purchase->purchase_code,
                'total_amount' => (float) $purchase->total_amount,
                'items_count' => $purchase->items()->count(),
            ]);
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Pembelian berhasil disimpan.');
    }

    public function show(Purchase $purchase): Response
    {
        if (! request()->user()->isSuperAdmin() && ($purchase->user_id !== request()->user()->id || $purchase->status !== 'draft')) {
            abort(403);
        }

        $purchase->load(['supplier:id,name', 'user:id,name', 'items.product:id,code,name,unit_id', 'items.product.unit:id,symbol']);

        return Inertia::render('Purchases/Show', [
            'purchase' => $this->serializePurchase($purchase, true),
            'canCancel' => request()->user()->can('cancel-purchases') && $purchase->status !== 'cancelled',
        ]);
    }

    public function cancel(Purchase $purchase): RedirectResponse
    {
        abort_unless(request()->user()->can('cancel-purchases'), 403);

        $purchase = DB::transaction(function () use ($purchase): Purchase {
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($purchase->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'purchase' => 'Pembelian sudah dibatalkan.',
                ]);
            }

            $purchase->load('items');

            if ($purchase->status === 'completed') {
                foreach ($purchase->items as $item) {
                    $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                    $stockBefore = (float) $product->stock;
                    $quantity = (float) $item->quantity;
                    $stockAfter = $stockBefore - $quantity;

                    if ($stockAfter < 0) {
                        throw ValidationException::withMessages([
                            'purchase' => 'Pembatalan ditolak karena stok produk '.$product->name.' tidak mencukupi.',
                        ]);
                    }

                    $product->update(['stock' => $stockAfter]);

                    $product->stockMovements()->create([
                        'user_id' => request()->user()->id,
                        'type' => 'cancel_purchase',
                        'reference_type' => 'purchases',
                        'reference_id' => $purchase->id,
                        'quantity_in' => 0,
                        'quantity_out' => $quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'notes' => 'Pembatalan pembelian '.$purchase->purchase_code,
                    ]);
                }
            }

            $purchase->update(['status' => 'cancelled']);

            return $purchase;
        });

        ActivityLogger::log(request(), 'cancel_purchase', 'purchases', 'Pembelian dibatalkan.', 'purchases', $purchase->id, [
            'purchase_code' => $purchase->purchase_code,
            'total_amount' => (float) $purchase->total_amount,
            'items_count' => $purchase->items()->count(),
        ]);

        return redirect()->route('purchases.show', $purchase)->with('success', 'Pembelian berhasil dibatalkan.');
    }

    private function purchaseList(Request $request, bool $draftOnly): Response
    {
        $query = Purchase::query()
            ->with(['supplier:id,name', 'user:id,name'])
            ->withCount('items')
            ->when(! $request->user()->isSuperAdmin(), fn ($query) => $query
                ->where('user_id', $request->user()->id)
                ->where('status', 'draft'))
            ->when($draftOnly, fn ($query) => $query->where('status', 'draft'))
            ->when($request->status && ! $draftOnly, fn ($query, $status) => $query->where('status', $status))
            ->when($request->supplier_id, fn ($query, $supplierId) => $query->where('supplier_id', $supplierId))
            ->when($request->date_from, fn ($query, $date) => $query->whereDate('purchase_date', '>=', $date))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('purchase_date', '<=', $date))
            ->latest('purchase_date')
            ->latest('id');

        return Inertia::render('Purchases/Index', [
            'purchases' => $query->paginate(20)->withQueryString()->through(fn (Purchase $purchase): array => $this->serializePurchase($purchase)),
            'filters' => $request->only(['status', 'supplier_id', 'date_from', 'date_to']),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'draftOnly' => $draftOnly,
            'canCancel' => $request->user()->can('cancel-purchases'),
            'canComplete' => $request->user()->can('complete-purchases'),
        ]);
    }

    private function serializePurchase(Purchase $purchase, bool $withItems = false): array
    {
        $data = [
            'id' => $purchase->id,
            'purchase_code' => $purchase->purchase_code,
            'purchase_date' => optional($purchase->purchase_date)->format('Y-m-d'),
            'supplier' => $purchase->supplier?->name ?? '-',
            'user' => $purchase->user?->name ?? '-',
            'subtotal' => (float) $purchase->subtotal,
            'discount' => (float) $purchase->discount,
            'total_amount' => (float) $purchase->total_amount,
            'status' => $purchase->status,
            'notes' => $purchase->notes,
            'items_count' => $purchase->items_count ?? $purchase->items->count(),
        ];

        if ($withItems) {
            $data['items'] = $purchase->items->map(fn ($item): array => [
                'id' => $item->id,
                'product' => trim(($item->product?->code ? $item->product->code.' - ' : '').($item->product?->name ?? '-')),
                'unit' => $item->product?->unit?->symbol,
                'quantity' => (float) $item->quantity,
                'purchase_price' => (float) $item->purchase_price,
                'subtotal' => (float) $item->subtotal,
            ]);
        }

        return $data;
    }

    private function generateCode(): string
    {
        $prefix = 'PUR-'.now()->format('Ymd').'-';
        $lastCode = Purchase::where('purchase_code', 'like', "$prefix%")->max('purchase_code');

        return CodeGenerator::next($prefix, $lastCode);
    }
}
