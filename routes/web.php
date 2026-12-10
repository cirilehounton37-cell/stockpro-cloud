<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SuperAdmin\AuditController as SuperAdminAuditController;
use App\Http\Controllers\SuperAdmin\CompanyController as SuperAdminCompanyController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\SettingController as SuperAdminSettingController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'tenant'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'tenant'])->group(function () {

    // ---- Catégories ----
    Route::get('categories', [CategoryController::class, 'index'])
        ->middleware('permission:categories.view')->name('categories.index');

    Route::middleware('permission:categories.manage')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['index', 'show']);
    });

    Route::get('categories/{category}', [CategoryController::class, 'show'])
        ->whereNumber('category')
        ->middleware('permission:categories.view')->name('categories.show');

    // ---- Produits ----
    Route::get('products', [ProductController::class, 'index'])
        ->middleware('permission:products.view')->name('products.index');
    Route::get('products/export-excel', [ProductController::class, 'exportExcel'])
        ->middleware('permission:products.view')->name('products.export-excel');
    Route::get('products/{product}/labels', [BarcodeController::class, 'labels'])
        ->whereNumber('product')
        ->middleware('permission:products.view')->name('products.labels');

    Route::get('api/products/by-barcode', [BarcodeController::class, 'lookup'])
        ->middleware('permission:products.view|sales.create')->name('api.products.by-barcode');
    Route::post('api/products/generate-barcode', [BarcodeController::class, 'generate'])
        ->middleware('permission:products.manage')->name('api.products.generate-barcode');

    Route::middleware('permission:products.manage')->group(function () {
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::post('products/{id}/restore', [ProductController::class, 'restore'])->name('products.restore');
    });

    Route::get('products/{product}', [ProductController::class, 'show'])
        ->whereNumber('product')
        ->middleware('permission:products.view')->name('products.show');

    // ---- Ventes ----
    Route::middleware('permission:sales.create')->group(function () {
        Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
    });

    Route::middleware('permission:sales.view')->group(function () {
        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::get('sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
        Route::get('sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
    });

    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])
        ->middleware('permission:sales.cancel')->name('sales.cancel');

    // ---- Clients ----
    Route::middleware('permission:clients.create')->group(function () {
        Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create');
        Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
    });

    Route::middleware('permission:clients.view')->group(function () {
        Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::get('clients/{client}/statement', [ClientController::class, 'statement'])->name('clients.statement');
    });

    Route::middleware('permission:clients.manage')->group(function () {
        Route::get('clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
        Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
    });

    Route::post('clients/{client}/pay', [ClientController::class, 'pay'])
        ->middleware('permission:clients.collect')->name('clients.pay');

    // ---- Fournisseurs ----
    Route::middleware('permission:suppliers.manage')->group(function () {
        Route::resource('suppliers', SupplierController::class);
        Route::get('suppliers/{supplier}/statement', [SupplierController::class, 'statement'])->name('suppliers.statement');
    });

    // ---- Achats ----
    Route::middleware('permission:purchases.manage')->group(function () {
        Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::get('purchases/{purchase}/invoice', [PurchaseController::class, 'invoice'])->name('purchases.invoice');
        Route::get('purchases/{purchase}/receipt', [PurchaseController::class, 'receipt'])->name('purchases.receipt');
        Route::post('purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive');
        Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
        Route::post('purchases/{purchase}/pay', [PurchaseController::class, 'pay'])->name('purchases.pay');
    });

    // ---- Stock ----
    Route::get('stock', [StockMovementController::class, 'index'])
        ->middleware('permission:stock.view')->name('stock.index');
    Route::get('stock/{movement}/voucher', [StockMovementController::class, 'voucher'])
        ->whereNumber('movement')
        ->middleware('permission:stock.view')->name('stock.voucher');

    Route::middleware('permission:stock.adjust')->group(function () {
        Route::get('stock/adjust', [StockMovementController::class, 'adjustForm'])->name('stock.adjust');
        Route::post('stock/adjust', [StockMovementController::class, 'adjustStore'])->name('stock.adjust.store');
    });

    // ---- Dépenses ----
    Route::get('expenses', [ExpenseController::class, 'index'])
        ->middleware('permission:expenses.view')->name('expenses.index');

    Route::middleware('permission:expenses.manage')->group(function () {
        Route::resource('expenses', ExpenseController::class)->except(['index', 'show']);
    });

    // ---- Dettes, Crédits et Reçus de paiement ----
    Route::get('debts', [DebtController::class, 'index'])
        ->middleware('permission:clients.view')->name('debts.index');
    Route::post('debts/client', [DebtController::class, 'storeClientDebt'])
        ->middleware('permission:clients.collect')->name('debts.client.store');
    Route::get('payments/{payment}/receipt', [DebtController::class, 'paymentReceipt'])
        ->middleware('permission:clients.view')->name('payments.receipt');

    // ---- Import Excel (Clients & Ventes) ----
    Route::get('imports', [ImportController::class, 'index'])
        ->middleware('permission:clients.create|sales.create|products.manage')->name('imports.index');
    Route::get('imports/templates/products', [ImportController::class, 'downloadProductTemplate'])
        ->middleware('permission:products.manage')->name('imports.templates.products');
    Route::post('imports/products', [ImportController::class, 'importProducts'])
        ->middleware('permission:products.manage')->name('imports.products');
    Route::get('imports/templates/clients', [ImportController::class, 'downloadClientTemplate'])
        ->middleware('permission:clients.create')->name('imports.templates.clients');
    Route::get('imports/templates/sales', [ImportController::class, 'downloadSaleTemplate'])
        ->middleware('permission:sales.create')->name('imports.templates.sales');
    Route::post('imports/clients', [ImportController::class, 'importClients'])
        ->middleware('permission:clients.create')->name('imports.clients');
    Route::post('imports/sales', [ImportController::class, 'importSales'])
        ->middleware('permission:sales.create')->name('imports.sales');

    // ---- Rapports & Exports ----
    Route::get('reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')->name('reports.index');
    Route::middleware('permission:reports.export')->group(function () {
        Route::get('reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');
        Route::get('reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export-excel');
    });

    // ---- Journal d'activité de l'entreprise ----
    Route::get('audit', [AuditController::class, 'index'])
        ->middleware('permission:audit.view')->name('audit.index');

    // ---- Paramètres : administrateur uniquement ----
    Route::middleware('role:admin')->group(function () {
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/payment-methods', [SettingController::class, 'storePaymentMethod'])->name('settings.payment-methods.store');
        Route::post('settings/payment-methods/{paymentMethod}/toggle', [SettingController::class, 'togglePaymentMethod'])->name('settings.payment-methods.toggle');
        Route::post('settings/payment-methods/{paymentMethod}/default', [SettingController::class, 'setDefaultPaymentMethod'])->name('settings.payment-methods.default');
        Route::get('settings/backup', [SettingController::class, 'backup'])->name('settings.backup');
        Route::post('settings/restore', [SettingController::class, 'restore'])->name('settings.restore');
    });
});

// ---- Utilisateurs et droits d'accès : administrateur uniquement ----
Route::middleware(['auth', 'tenant', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->except(['show']);

    Route::get('roles', [RolePermissionController::class, 'index'])->name('roles.index');
    Route::put('roles', [RolePermissionController::class, 'update'])->name('roles.update');
});

// ---- Super Administrateur de la plateforme STOCKPRO CLOUD ----
Route::middleware(['auth', 'super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('companies', [SuperAdminCompanyController::class, 'index'])->name('companies.index');
    Route::get('companies/{company}', [SuperAdminCompanyController::class, 'show'])->name('companies.show');
    Route::post('companies/{company}/toggle-status', [SuperAdminCompanyController::class, 'toggleStatus'])->name('companies.toggle-status');
    Route::put('companies/{company}/plan', [SuperAdminCompanyController::class, 'updatePlan'])->name('companies.update-plan');
    Route::post('companies/{company}/support-access', [SuperAdminCompanyController::class, 'requestSupportAccess'])->name('companies.support-access');

    Route::get('users', [SuperAdminUserController::class, 'index'])->name('users.index');
    Route::post('users/{user}/toggle-active', [SuperAdminUserController::class, 'toggleActive'])->name('users.toggle-active');

    Route::get('settings', [SuperAdminSettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SuperAdminSettingController::class, 'update'])->name('settings.update');

    Route::get('audit', [SuperAdminAuditController::class, 'index'])->name('audit.index');
});

require __DIR__.'/auth.php';