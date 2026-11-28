<?php

use App\Http\Controllers\AssetDiagnosticsController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CashBoxController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryCountController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/brand/logo', [BusinessController::class, 'logo'])->name('business.logo');
Route::get('/brand/icon', [BusinessController::class, 'icon'])->name('business.icon');
Route::post('/diagnostics/assets', [AssetDiagnosticsController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('diagnostics.assets');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'module:dashboard'])
    ->name('dashboard');

Route::get('/components-demo', function () {
    return view('components-demo');
})->middleware(['auth', 'module:business'])->name('components.demo');

Route::middleware('auth')->group(function () {
    Route::post('/session/keep-alive', [AuthenticatedSessionController::class, 'keepAlive'])
        ->name('session.keep-alive');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('module:business')->group(function () {
        Route::get('/business', [BusinessController::class, 'edit'])->name('business.edit');
        Route::put('/business', [BusinessController::class, 'update'])->name('business.update');
    });

    Route::middleware('module:audit')->group(function () {
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
    });

    Route::middleware('module:products')->group(function () {
        Route::get('/products/low-stock/pdf', [ProductController::class, 'lowStockPdf'])->name('products.low-stock.pdf');
        Route::resource('products', ProductController::class);
        Route::get('/api/products/intake-search', [ProductController::class, 'intakeSearch'])->name('api.products.intake-search');
    });

    Route::middleware('module:tickets')->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets/pdf', [TicketController::class, 'exportPdf'])->name('tickets.pdf');
    });

    Route::middleware('module:reports')->group(function () {
        Route::get('/reports/sales/pdf', [ReportController::class, 'salesPdf'])->name('reports.sales.pdf');
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    });

    Route::middleware('module:cash')->group(function () {
        Route::resource('cash-boxes', CashBoxController::class);
        Route::post('/cash-boxes/{cashBox}/close', [CashBoxController::class, 'close'])->name('cash-boxes.close');
        Route::post('/cash-boxes/register-entry', [CashBoxController::class, 'registerEntry'])->name('cash-boxes.register-entry');
        Route::post('/cash-boxes/register-exit', [CashBoxController::class, 'registerExit'])->name('cash-boxes.register-exit');
    });

    Route::middleware('module:expenses')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    });

    Route::middleware('module:sales')->group(function () {
        Route::get('/sales/{sale}/print', [SalesController::class, 'printReceipt'])->name('sales.print');
        Route::resource('sales', SalesController::class);
        Route::get('/api/search-customers', [SalesController::class, 'searchCustomers'])->name('api.search-customers');
        Route::get('/api/search-products', [SalesController::class, 'searchProducts'])->name('api.search-products');
    });

    Route::middleware('module:users')->group(function () {
        Route::resource('users', UserController::class)->except('show');
    });

    Route::middleware('module:inventory')->group(function () {
        Route::resource('inventory-counts', InventoryCountController::class)->except('destroy');
        Route::post('/inventory-counts/{inventoryCount}/complete', [InventoryCountController::class, 'complete'])
            ->name('inventory-counts.complete');
    });
});

require __DIR__.'/auth.php';
