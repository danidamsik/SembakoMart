<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Support\AppSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'dashboard' => match ($user->role) {
                User::ROLE_SUPER_ADMIN => $this->superAdminDashboard(),
                User::ROLE_CASHIER => $this->cashierDashboard($user),
                User::ROLE_EMPLOYEE => $this->employeeDashboard(),
                default => abort(403),
            },
        ]);
    }

    private function superAdminDashboard(): array
    {
        $today = CarbonImmutable::today();
        $monthStart = $today->startOfMonth();
        $monthEnd = $today->endOfMonth();

        return [
            'role' => User::ROLE_SUPER_ADMIN,
            'title' => 'Dashboard Super Admin',
            'description' => 'Ringkasan performa toko dan aktivitas operasional.',
            'summary' => [
                ['key' => 'products', 'label' => 'Total Produk', 'value' => Product::count(), 'format' => 'number', 'meta' => 'Seluruh produk terdaftar'],
                ['key' => 'low_stock', 'label' => 'Stok Menipis', 'value' => $this->lowStockQuery()->count(), 'format' => 'number', 'meta' => 'Stok <= batas minimum'],
                ['key' => 'sales_today', 'label' => 'Penjualan Hari Ini', 'value' => $this->completedSales()->whereDate('sale_date', $today)->sum('total_amount'), 'format' => 'currency', 'meta' => $today->format('d M Y')],
                ['key' => 'purchases_month', 'label' => 'Pembelian Bulan Ini', 'value' => $this->completedPurchases()->whereBetween('purchase_date', [$monthStart, $monthEnd])->sum('total_amount'), 'format' => 'currency', 'meta' => $today->format('F Y')],
                ['key' => 'expenses_month', 'label' => 'Pengeluaran Bulan Ini', 'value' => Expense::whereBetween('expense_date', [$monthStart, $monthEnd])->sum('amount'), 'format' => 'currency', 'meta' => $today->format('F Y')],
                ['key' => 'estimated_profit', 'label' => 'Estimasi Laba', 'value' => $this->estimatedProfit($monthStart, $monthEnd), 'format' => 'currency', 'meta' => 'Laba kotor bulan berjalan'],
            ],
            'lowStockProducts' => $this->lowStockProducts(),
            'recentTransactions' => $this->recentTransactions(),
            'chart' => $this->monthlyChart($today),
        ];
    }

    private function cashierDashboard(User $user): array
    {
        $today = CarbonImmutable::today();

        $salesToday = $this->completedSales()
            ->where('user_id', $user->id)
            ->whereDate('sale_date', $today);

        return [
            'role' => User::ROLE_CASHIER,
            'title' => 'Dashboard Admin / Kasir',
            'description' => 'Ringkasan transaksi hari ini dan produk yang perlu diperhatikan.',
            'summary' => [
                ['key' => 'transactions_today', 'label' => 'Transaksi Hari Ini', 'value' => (clone $salesToday)->count(), 'format' => 'number', 'meta' => 'Transaksi milik Anda'],
                ['key' => 'sales_today', 'label' => 'Penjualan Hari Ini', 'value' => (clone $salesToday)->sum('total_amount'), 'format' => 'currency', 'meta' => $today->format('d M Y')],
                ['key' => 'low_stock', 'label' => 'Produk Perlu Perhatian', 'value' => $this->lowStockQuery()->count(), 'format' => 'number', 'meta' => 'Stok menipis atau habis'],
            ],
            'lowStockProducts' => $this->lowStockProducts(),
            'recentTransactions' => $this->recentTransactions($user),
            'chart' => [],
        ];
    }

    private function employeeDashboard(): array
    {
        return [
            'role' => User::ROLE_EMPLOYEE,
            'title' => 'Dashboard Karyawan',
            'description' => 'Ringkasan produk dan stok menipis untuk pengecekan barang.',
            'summary' => [
                ['key' => 'products', 'label' => 'Total Produk', 'value' => Product::count(), 'format' => 'number', 'meta' => 'Produk aktif dan nonaktif'],
                ['key' => 'active_products', 'label' => 'Produk Aktif', 'value' => Product::where('is_active', true)->count(), 'format' => 'number', 'meta' => 'Tersedia untuk operasional'],
                ['key' => 'low_stock', 'label' => 'Stok Menipis', 'value' => $this->lowStockQuery()->count(), 'format' => 'number', 'meta' => 'Perlu pengecekan'],
            ],
            'lowStockProducts' => $this->lowStockProducts(),
            'recentTransactions' => [],
            'chart' => [],
        ];
    }

    private function lowStockQuery()
    {
        return Product::query()
            ->whereColumn('stock', '<=', 'low_stock_threshold');
    }

    private function lowStockProducts(): array
    {
        return $this->lowStockQuery()
            ->with(['category:id,name', 'unit:id,symbol'])
            ->orderBy('stock')
            ->limit(AppSettings::dashboardTableLimit())
            ->get(['id', 'category_id', 'unit_id', 'code', 'name', 'stock', 'low_stock_threshold'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'category' => $product->category?->name,
                'stock' => (float) $product->stock,
                'threshold' => (float) $product->low_stock_threshold,
                'unit' => $product->unit?->symbol,
                'status' => (float) $product->stock <= 0 ? 'Habis' : 'Menipis',
            ])
            ->all();
    }

    private function recentTransactions(?User $user = null): array
    {
        $query = Sale::query()
            ->with('user:id,name')
            ->latest('sale_date')
            ->limit(AppSettings::dashboardTableLimit());

        if ($user?->isCashier()) {
            $query->where('user_id', $user->id);
        }

        return $query->get(['id', 'user_id', 'sale_code', 'sale_date', 'total_amount', 'status'])
            ->map(fn (Sale $sale): array => [
                'id' => $sale->id,
                'code' => $sale->sale_code,
                'date' => $sale->sale_date->format('d M Y H:i'),
                'cashier' => $sale->user?->name,
                'total' => (float) $sale->total_amount,
                'status' => $sale->status,
            ])
            ->all();
    }

    private function monthlyChart(CarbonImmutable $today): array
    {
        return collect(range(5, 0))
            ->map(function (int $monthsAgo) use ($today): array {
                $date = $today->subMonths($monthsAgo);
                $start = $date->startOfMonth();
                $end = $date->endOfMonth();

                return [
                    'label' => $date->format('M Y'),
                    'sales' => (float) $this->completedSales()->whereBetween('sale_date', [$start, $end])->sum('total_amount'),
                    'purchases' => (float) $this->completedPurchases()->whereBetween('purchase_date', [$start, $end])->sum('total_amount'),
                ];
            })
            ->all();
    }

    private function estimatedProfit(CarbonImmutable $start, CarbonImmutable $end): float
    {
        $grossProfit = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$start, $end])
            ->sum(DB::raw('sale_items.subtotal - (sale_items.quantity * sale_items.purchase_price_snapshot)'));

        $transactionDiscounts = $this->completedSales()
            ->whereBetween('sale_date', [$start, $end])
            ->sum('discount');

        return (float) $grossProfit - (float) $transactionDiscounts;
    }

    private function completedSales()
    {
        return Sale::query()->where('status', 'completed');
    }

    private function completedPurchases()
    {
        return Purchase::query()->where('status', 'completed');
    }
}
