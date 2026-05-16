<?php

use App\Http\Controllers\AccountReceivableController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('dashboard'));

Route::middleware(['auth', 'company'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Inventario
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/',          [InventoryController::class, 'index'])->name('index');
        Route::get('/movements', [InventoryController::class, 'movements'])->name('movements');
        Route::get('/alerts',    [InventoryController::class, 'alerts'])->name('alerts');
        Route::post('/adjust',   [InventoryController::class, 'adjust'])->name('adjust');
    });

    // Categorías de productos
    Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show']);

    // Categorías de gastos
    Route::resource('expense-categories', ExpenseCategoryController::class)->except(['create', 'edit', 'show']);

    // Productos
    Route::resource('products', ProductController::class);
    Route::post('products/{product}/primary-image', [ProductController::class, 'setPrimaryImage'])->name('products.primary-image');
    Route::delete('products/image/{image}', [ProductController::class, 'deleteImage'])->name('products.delete-image');
    Route::post('products/{product}/adjust-stock', [ProductController::class, 'adjustStock'])->name('products.adjust-stock');

    // Clientes
    Route::resource('customers', CustomerController::class);
    Route::get('customers/search/json', [CustomerController::class, 'search'])->name('customers.search');

    // Facturas
    Route::resource('invoices', InvoiceController::class)->except(['edit', 'update']);
    Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
    Route::post('invoices/{invoice}/payment', [InvoiceController::class, 'addPayment'])->name('invoices.payment');
    Route::get('invoices/{invoice}/ticket', [InvoiceController::class, 'ticket'])->name('invoices.ticket');

    // Devoluciones
    Route::get('returns', [ReturnController::class, 'index'])->name('returns.index');
    Route::get('invoices/{invoice}/returns/create', [ReturnController::class, 'create'])->name('returns.create');
    Route::post('invoices/{invoice}/returns', [ReturnController::class, 'store'])->name('returns.store');
    Route::get('returns/{return}', [ReturnController::class, 'show'])->name('returns.show');
    Route::post('returns/{return}/approve', [ReturnController::class, 'approve'])->name('returns.approve');
    Route::post('returns/{return}/reject', [ReturnController::class, 'reject'])->name('returns.reject');

    // Cuentas por cobrar
    Route::get('accounts-receivable', [AccountReceivableController::class, 'index'])->name('accounts-receivable.index');
    Route::get('accounts-receivable/{accountReceivable}', [AccountReceivableController::class, 'show'])->name('accounts-receivable.show');
    Route::post('accounts-receivable/{accountReceivable}/payment', [AccountReceivableController::class, 'addPayment'])->name('accounts-receivable.payment');
    Route::get('customers/{customer}/statement', [AccountReceivableController::class, 'customerStatement'])->name('customers.statement');

    // Gastos
    Route::resource('expenses', ExpenseController::class)->except(['show']);

    // POS
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('/session/open', [PosController::class, 'openSession'])->name('open-session');
        Route::get('/terminal/{session}', [PosController::class, 'terminal'])->name('terminal');
        Route::post('/terminal/{session}/sale', [PosController::class, 'processSale'])->name('process-sale');
        Route::post('/session/{session}/close', [PosController::class, 'closeSession'])->name('close-session');
        Route::get('/sessions', [PosController::class, 'sessions'])->name('sessions');
    });

    // Usuarios y Roles
    Route::resource('users', UserController::class)->except(['show']);
    Route::resource('roles', RoleController::class);

    // Configuración de empresa
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::delete('settings/logo', [SettingsController::class, 'deleteLogo'])->name('settings.delete-logo');

    // Reportes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/products', [ReportController::class, 'products'])->name('products');
        Route::get('/expenses', [ReportController::class, 'expenses'])->name('expenses');
        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/receivables', [ReportController::class, 'receivables'])->name('receivables');
    });

    // Contactos y compartir
    Route::prefix('contacts')->name('contacts.')->group(function () {
        Route::get('/', [ContactController::class, 'index'])->name('index');
        Route::get('/products', [ContactController::class, 'products'])->name('products');
        Route::get('/invoices/{invoice}/whatsapp', [ContactController::class, 'whatsappInvoice'])->name('whatsapp-invoice');
    });
});

require __DIR__ . '/auth.php';
