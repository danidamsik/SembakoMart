<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReceiptController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Sale::query()
            ->with(['customer:id,name', 'user:id,name'])
            ->withCount('items')
            ->where('status', 'completed')
            ->when(! $request->user()->isSuperAdmin(), fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->date_from, fn ($query, $date) => $query->whereDate('sale_date', '>=', $date))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('sale_date', '<=', $date))
            ->latest('sale_date')
            ->latest('id');

        return Inertia::render('Receipts/Index', [
            'sales' => $query->paginate(20)->withQueryString()->through(fn (Sale $sale): array => $this->serializeSale($sale)),
            'filters' => $request->only(['date_from', 'date_to']),
        ]);
    }

    public function show(Sale $sale): Response
    {
        if (! request()->user()->isSuperAdmin() && $sale->user_id !== request()->user()->id) {
            abort(403);
        }

        if ($sale->status !== 'completed') {
            abort(404);
        }

        $sale->load(['customer:id,name,phone', 'user:id,name', 'items.product:id,code,name,unit_id', 'items.product.unit:id,symbol']);

        return Inertia::render('Receipts/Show', [
            'sale' => $this->serializeSale($sale, true),
            'store' => $this->storeSettings(),
        ]);
    }

    private function serializeSale(Sale $sale, bool $withItems = false): array
    {
        $data = [
            'id' => $sale->id,
            'sale_code' => $sale->sale_code,
            'sale_date' => optional($sale->sale_date)->timezone(config('app.timezone'))->format('d M Y H:i'),
            'customer' => $sale->customer?->name ?? 'Umum',
            'customer_phone' => $sale->customer?->phone,
            'user' => $sale->user?->name ?? '-',
            'subtotal' => (float) $sale->subtotal,
            'discount' => (float) $sale->discount,
            'total_amount' => (float) $sale->total_amount,
            'paid_amount' => (float) $sale->paid_amount,
            'change_amount' => (float) $sale->change_amount,
            'payment_method' => $sale->payment_method,
            'items_count' => $sale->items_count ?? $sale->items->count(),
        ];

        if ($withItems) {
            $data['items'] = $sale->items->map(fn ($item): array => [
                'id' => $item->id,
                'product' => $item->product?->name ?? '-',
                'code' => $item->product?->code,
                'unit' => $item->product?->unit?->symbol,
                'quantity' => (float) $item->quantity,
                'selling_price' => (float) $item->selling_price,
                'discount' => (float) $item->discount,
                'subtotal' => (float) $item->subtotal,
            ]);
        }

        return $data;
    }

    private function storeSettings(): array
    {
        $settings = Setting::whereIn('key', [
            'store_name',
            'store_address',
            'store_phone',
            'receipt_footer',
        ])->pluck('value', 'key');

        return [
            'name' => $settings->get('store_name', 'SembakoMart'),
            'address' => $settings->get('store_address'),
            'phone' => $settings->get('store_phone'),
            'footer' => $settings->get('receipt_footer'),
        ];
    }
}
