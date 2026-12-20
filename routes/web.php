<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InventorySessionController;
use App\Http\Controllers\NotificationAndSearchController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockLossController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TenantFileController;
use App\Http\Controllers\TrackingController;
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

    // ---- Fichiers média isolés par entreprise (S3 / R2 / B2 / Local) ----
    Route::get('tenant/files', [TenantFileController::class, 'show'])->name('tenant.files.show');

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
    Route::get('products/labels/batch', [BarcodeController::class, 'batchLabels'])
        ->middleware('permission:products.view')->name('products.labels.batch');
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
    Route::post('sales/{sale}/returns', [SaleController::class, 'storeReturn'])
        ->middleware('permission:sales.cancel|sales.create')->name('sales.returns.store');
    Route::get('sales/returns/{saleReturn}/pdf', [SaleController::class, 'returnPdf'])
        ->middleware('permission:sales.view')->name('sales.returns.pdf');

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
        Route::post('purchases/{purchase}/returns', [PurchaseController::class, 'storeReturn'])->name('purchases.returns.store');
        Route::get('purchases/returns/{supplierReturn}/pdf', [PurchaseController::class, 'returnPdf'])->name('purchases.returns.pdf');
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

        Route::get('inventory', [InventorySessionController::class, 'index'])->name('inventory.index');
        Route::post('inventory', [InventorySessionController::class, 'store'])->name('inventory.store');
        Route::get('inventory/{inventorySession}', [InventorySessionController::class, 'show'])->name('inventory.show');
        Route::post('inventory/{inventorySession}/counts', [InventorySessionController::class, 'updateCounts'])->name('inventory.counts');
        Route::post('inventory/{inventorySession}/finalize', [InventorySessionController::class, 'finalize'])->name('inventory.finalize');
        Route::get('inventory/{inventorySession}/pdf', [InventorySessionController::class, 'pdf'])->name('inventory.pdf');

        Route::get('losses', [StockLossController::class, 'index'])->name('losses.index');
        Route::post('losses', [StockLossController::class, 'store'])->name('losses.store');
    });

    // ---- Caisse (Ouverture / Fermeture / Écarts) ----
    Route::middleware('permission:sales.create|sales.view')->group(function () {
        Route::get('cash', [CashSessionController::class, 'index'])->name('cash.index');
        Route::post('cash/open', [CashSessionController::class, 'open'])->name('cash.open');
        Route::get('cash/{cashSession}', [CashSessionController::class, 'show'])->name('cash.show');
        Route::post('cash/{cashSession}/close', [CashSessionController::class, 'close'])->name('cash.close');
        Route::get('cash/{cashSession}/pdf', [CashSessionController::class, 'reportPdf'])->name('cash.pdf');

        Route::get('quotes', [QuoteController::class, 'index'])->name('quotes.index');
        Route::get('quotes/create', [QuoteController::class, 'create'])->name('quotes.create');
        Route::post('quotes', [QuoteController::class, 'store'])->name('quotes.store');
        Route::get('quotes/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
        Route::get('quotes/{quote}/pdf', [QuoteController::class, 'pdf'])->name('quotes.pdf');
        Route::post('quotes/{quote}/convert', [QuoteController::class, 'convertToSale'])->name('quotes.convert');

        Route::get('orders', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [CustomerOrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [CustomerOrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/deliver', [CustomerOrderController::class, 'deliver'])->name('orders.deliver');
    });

    // ---- Multi-magasins & Transferts ----
    Route::middleware('permission:stock.adjust')->group(function () {
        Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
        Route::post('stores', [StoreController::class, 'store'])->name('stores.store');
        Route::post('stores/transfer', [StoreController::class, 'transfer'])->name('stores.transfer');
        Route::get('stores/transfers/{stockTransfer}/pdf', [StoreController::class, 'transferPdf'])->name('stores.transfers.pdf');
    });

    // ---- N° Série / IMEI, Garanties, Péremptions & Promotions ----
    Route::middleware('permission:products.view|products.manage')->group(function () {
        Route::get('tracking/serials', [TrackingController::class, 'serials'])->name('tracking.serials');
        Route::post('tracking/serials', [TrackingController::class, 'storeSerial'])->name('tracking.serials.store');
        Route::post('tracking/serials/{serial}/status', [TrackingController::class, 'updateSerialStatus'])->name('tracking.serials.status');

        Route::get('tracking/batches', [TrackingController::class, 'batches'])->name('tracking.batches');
        Route::post('tracking/batches', [TrackingController::class, 'storeBatch'])->name('tracking.batches.store');

        Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::post('promotions', [PromotionController::class, 'store'])->name('promotions.store');
        Route::post('promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('promotions.toggle');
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

    // ---- Recherche globale & Notifications ----
    Route::get('api/search', [NotificationAndSearchController::class, 'search'])->name('api.search');
    Route::get('api/notifications', [NotificationAndSearchController::class, 'notifications'])->name('api.notifications');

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
        Route::post('settings/backups/snapshot', [SettingController::class, 'createSnapshot'])->name('settings.backups.snapshot');
        Route::get('settings/backups/{filename}/download', [SettingController::class, 'downloadSnapshot'])
            ->where('filename', '[A-Za-z0-9._-]+')->name('settings.backups.download');
        Route::post('settings/backups/{filename}/restore', [SettingController::class, 'restoreSnapshot'])
            ->where('filename', '[A-Za-z0-9._-]+')->name('settings.backups.restore');
        Route::delete('settings/backups/{filename}', [SettingController::class, 'deleteSnapshot'])
            ->where('filename', '[A-Za-z0-9._-]+')->name('settings.backups.destroy');
    });
});

// ---- Utilisateurs et droits d'accès : administrateur uniquement ----
Route::middleware(['auth', 'tenant', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->except(['show']);

    Route::get('roles', [RolePermissionController::class, 'index'])->name('roles.index');
    Route::post('roles', [RolePermissionController::class, 'store'])->name('roles.store');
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