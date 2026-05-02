<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'active', 'verified', 'can:view-dashboard'])
    ->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/products', [ProductController::class, 'index'])->middleware('can:view-products')->name('products.index');
    Route::get('/categories', [CategoryController::class, 'index'])->middleware('can:view-categories')->name('categories.index');
    Route::get('/units', [UnitController::class, 'index'])->middleware('can:view-units')->name('units.index');
    Route::get('/suppliers', [SupplierController::class, 'index'])->middleware('can:view-suppliers')->name('suppliers.index');
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('can:view-customers')->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('can:create-customers')->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('can:create-customers')->name('customers.store');

    Route::get('/stock', [StockController::class, 'index'])->middleware('can:view-stock')->name('stock.index');
    Route::get('/stock/low', [StockController::class, 'low'])->middleware('can:view-stock')->name('stock.low');
    Route::get('/stock/movements', [StockController::class, 'movements'])->middleware('can:view-stock')->name('stock.movements');
    Route::get('/stock/adjustments/create', [StockController::class, 'createAdjustment'])->middleware('can:adjust-stock')->name('stock.adjustments.create');
    Route::post('/stock/adjustments', [StockController::class, 'storeAdjustment'])->middleware('can:adjust-stock')->name('stock.adjustments.store');

    Route::get('/purchases/drafts', [PurchaseController::class, 'drafts'])->middleware('can:create-draft-purchases')->name('purchases.drafts');
    Route::get('/purchases', [PurchaseController::class, 'index'])->middleware('can:view-purchases')->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->middleware('can:create-draft-purchases')->name('purchases.create');
    Route::post('/purchases', [PurchaseController::class, 'store'])->middleware('can:create-draft-purchases')->name('purchases.store');
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->middleware('can:view-purchases')->name('purchases.show');
    Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->middleware('can:cancel-purchases')->name('purchases.cancel');

    Route::get('/pos', [SaleController::class, 'pos'])->middleware('can:create-sales')->name('pos.index');
    Route::get('/pos/products', [SaleController::class, 'products'])->middleware('can:create-sales')->name('pos.products');
    Route::post('/sales', [SaleController::class, 'store'])->middleware('can:create-sales')->name('sales.store');
    Route::get('/sales', [SaleController::class, 'index'])->middleware('can:view-own-sales')->name('sales.index');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->middleware('can:view-own-sales')->name('sales.show');
    Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->middleware('can:cancel-sales')->name('sales.cancel');

    Route::get('/receipts', [ReceiptController::class, 'index'])->middleware('can:view-own-sales')->name('receipts.index');
    Route::get('/sales/{sale}/receipt', [ReceiptController::class, 'show'])->middleware('can:view-own-sales')->name('sales.receipt');
});

Route::middleware(['auth', 'active', 'role:super_admin'])->group(function () {
    Route::resource('users', UserManagementController::class)->except(['show']);
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::resource('products', ProductController::class)->except(['index', 'show']);
    Route::resource('categories', CategoryController::class)->except(['index', 'show']);
    Route::resource('units', UnitController::class)->except(['index', 'show']);
    Route::resource('suppliers', SupplierController::class)->except(['index', 'show']);
    Route::resource('customers', CustomerController::class)->except(['index', 'create', 'store', 'show']);
    Route::resource('expenses', ExpenseController::class)->except(['show']);
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
});

require __DIR__.'/auth.php';
