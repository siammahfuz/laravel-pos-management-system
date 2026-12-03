<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductTypeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:5,1');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:5,1');
});

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('global.search');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    /*
    | POS
    */
    Route::prefix('pos')->name('pos.')->middleware('permission:pos.access')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/products', [PosController::class, 'products'])->name('products');
        Route::get('/barcode', [PosController::class, 'barcode'])->name('barcode');
        Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout')->middleware('throttle:60,1');
        Route::post('/hold', [PosController::class, 'hold'])->name('hold');
        Route::get('/held/{heldSale}', [PosController::class, 'held'])->name('held');
        Route::delete('/held/{heldSale}', [PosController::class, 'destroyHeld'])->name('held.destroy');
        Route::post('/quick-customer', [PosController::class, 'quickCustomer'])->name('quick-customer');
    });

    /*
    | Sales
    */
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->middleware('permission:sales.view')->name('index');
        Route::get('/export', [SaleController::class, 'export'])->middleware('permission:sales.view')->name('export');
        Route::get('/{sale}', [SaleController::class, 'show'])->middleware('permission:sales.view')->name('show');
        Route::get('/{sale}/invoice', [SaleController::class, 'invoice'])->middleware('permission:sales.view')->name('invoice');
        Route::get('/{sale}/receipt', [SaleController::class, 'receipt'])->middleware('permission:sales.view')->name('receipt');
        Route::get('/{sale}/pdf', [SaleController::class, 'pdf'])->middleware('permission:sales.view')->name('pdf');
        Route::post('/{sale}/payment', [SaleController::class, 'recordPayment'])->middleware('permission:sales.payments')->name('payment');
        Route::post('/{sale}/cancel', [SaleController::class, 'cancel'])->middleware('permission:sales.cancel')->name('cancel');
    });

    /*
    | Sale returns
    */
    Route::prefix('sale-returns')->name('sale-returns.')->middleware('permission:sales.returns')->group(function () {
        Route::get('/', [SaleReturnController::class, 'index'])->name('index');
        Route::get('/create', [SaleReturnController::class, 'create'])->name('create');
        Route::post('/', [SaleReturnController::class, 'store'])->name('store');
        Route::get('/export', [SaleReturnController::class, 'export'])->name('export');
        Route::get('/{saleReturn}', [SaleReturnController::class, 'show'])->name('show');
    });

    /*
    | Purchases
    */
    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->middleware('permission:purchases.create')->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->middleware('permission:purchases.create')->name('store');
        Route::get('/export', [PurchaseController::class, 'export'])->middleware('permission:purchases.view')->name('export');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->middleware('permission:purchases.view')->name('show');
        Route::get('/{purchase}/pdf', [PurchaseController::class, 'pdf'])->middleware('permission:purchases.view')->name('pdf');
        Route::post('/{purchase}/payment', [PurchaseController::class, 'recordPayment'])->middleware('permission:purchases.payments')->name('payment');
    });

    /*
    | Purchase returns
    */
    Route::prefix('purchase-returns')->name('purchase-returns.')->middleware('permission:purchases.returns')->group(function () {
        Route::get('/', [PurchaseReturnController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseReturnController::class, 'create'])->name('create');
        Route::post('/', [PurchaseReturnController::class, 'store'])->name('store');
        Route::get('/export', [PurchaseReturnController::class, 'export'])->name('export');
        Route::get('/{purchaseReturn}', [PurchaseReturnController::class, 'show'])->name('show');
    });

    /*
    | Catalog
    */
    Route::get('products', [ProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
    Route::get('products/create', [ProductController::class, 'create'])->middleware('permission:products.create')->name('products.create');
    Route::post('products', [ProductController::class, 'store'])->middleware('permission:products.create')->name('products.store');
    Route::get('products/{product}', [ProductController::class, 'show'])->middleware('permission:products.view')->name('products.show');
    Route::get('products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.edit')->name('products.edit');
    Route::put('products/{product}', [ProductController::class, 'update'])->middleware('permission:products.edit')->name('products.update');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('permission:products.delete')->name('products.destroy');
    Route::get('products/{product}/barcode', [ProductController::class, 'barcode'])->middleware('permission:products.view')->name('products.barcode');
    Route::get('product-import', [ProductController::class, 'importForm'])->middleware('permission:products.import')->name('products.import.form');
    Route::post('product-import', [ProductController::class, 'import'])->middleware('permission:products.import')->name('products.import');
    Route::get('product-import-template', [ProductController::class, 'importTemplate'])->middleware('permission:products.import')->name('products.import.template');
    Route::get('product-export', [ProductController::class, 'export'])->middleware('permission:products.export')->name('products.export');

    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:categories.manage');
    Route::resource('brands', BrandController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:brands.manage');
    Route::resource('units', UnitController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:units.manage');
    Route::resource('product-types', ProductTypeController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:product-types.manage');

    /*
    | Inventory
    */
    Route::prefix('inventory')->name('inventory.')->middleware('permission:inventory.view')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/movements', [InventoryController::class, 'movements'])->name('movements');
        Route::get('/lookup', [InventoryController::class, 'stockLookup'])->name('lookup');
        Route::get('/adjust', [InventoryController::class, 'adjustForm'])->middleware('permission:inventory.adjust')->name('adjust.form');
        Route::post('/adjust', [InventoryController::class, 'adjust'])->middleware('permission:inventory.adjust')->name('adjust');
    });

    Route::resource('warehouses', WarehouseController::class)->except(['show'])->middleware('permission:warehouses.manage');

    Route::resource('stock-transfers', StockTransferController::class)->only(['index', 'create', 'store', 'show', 'destroy'])->middleware('permission:inventory.transfer');

    /*
    | People
    */
    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->middleware('permission:customers.create')->name('create');
        Route::post('/', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('store');
        Route::get('/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customers.edit')->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.edit')->name('update');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('destroy');
        Route::post('/{customer}/payment', [CustomerController::class, 'recordPayment'])->middleware('permission:customers.payments')->name('payment');
        Route::get('/{customer}/ledger', [CustomerController::class, 'ledger'])->middleware('permission:customers.view')->name('ledger');
    });

    Route::prefix('suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->middleware('permission:suppliers.view')->name('index');
        Route::get('/create', [SupplierController::class, 'create'])->middleware('permission:suppliers.create')->name('create');
        Route::post('/', [SupplierController::class, 'store'])->middleware('permission:suppliers.create')->name('store');
        Route::get('/{supplier}', [SupplierController::class, 'show'])->middleware('permission:suppliers.view')->name('show');
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->middleware('permission:suppliers.edit')->name('edit');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->middleware('permission:suppliers.edit')->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->middleware('permission:suppliers.delete')->name('destroy');
        Route::post('/{supplier}/payment', [SupplierController::class, 'recordPayment'])->middleware('permission:suppliers.payments')->name('payment');
        Route::get('/{supplier}/ledger', [SupplierController::class, 'ledger'])->middleware('permission:suppliers.view')->name('ledger');
    });

    /*
    | Finance
    */
    Route::prefix('expenses')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('index');
        Route::get('/create', [ExpenseController::class, 'create'])->middleware('permission:expenses.create')->name('create');
        Route::post('/', [ExpenseController::class, 'store'])->middleware('permission:expenses.create')->name('store');
        Route::get('/export', [ExpenseController::class, 'export'])->middleware('permission:expenses.view')->name('export');
        Route::get('/{expense}/edit', [ExpenseController::class, 'edit'])->middleware('permission:expenses.create')->name('edit');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->middleware('permission:expenses.create')->name('update');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->middleware('permission:expenses.delete')->name('destroy');
    });

    Route::resource('expense-categories', ExpenseCategoryController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:expense-categories.manage');

    Route::prefix('incomes')->name('incomes.')->group(function () {
        Route::get('/', [IncomeController::class, 'index'])->middleware('permission:incomes.view')->name('index');
        Route::get('/create', [IncomeController::class, 'create'])->middleware('permission:incomes.create')->name('create');
        Route::post('/', [IncomeController::class, 'store'])->middleware('permission:incomes.create')->name('store');
        Route::get('/export', [IncomeController::class, 'export'])->middleware('permission:incomes.view')->name('export');
        Route::delete('/{income}', [IncomeController::class, 'destroy'])->middleware('permission:incomes.delete')->name('destroy');
    });

    Route::prefix('cash-registers')->name('cash-registers.')->middleware('permission:cash-register.view')->group(function () {
        Route::get('/', [CashRegisterController::class, 'index'])->name('index');
        Route::post('/', [CashRegisterController::class, 'store'])->middleware('permission:cash-register.manage')->name('store');
        Route::get('/{cashRegister}', [CashRegisterController::class, 'show'])->name('show');
        Route::post('/{cashRegister}/close', [CashRegisterController::class, 'close'])->middleware('permission:cash-register.manage')->name('close');
        Route::post('/{cashRegister}/movement', [CashRegisterController::class, 'movement'])->middleware('permission:cash-register.manage')->name('movement');
    });

    Route::resource('payment-methods', PaymentMethodController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:payment-methods.manage');

    /*
    | Reports
    */
    Route::prefix('reports')->name('reports.')->middleware('permission:reports.view')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export', [ReportController::class, 'export'])->name('export');
        Route::get('/pdf', [ReportController::class, 'pdf'])->name('pdf');
    });

    /*
    | Administration
    */
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->middleware('permission:users.create')->name('users.create');
    Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.edit')->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.edit')->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');
    Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('permission:users.edit')->name('users.toggle-status');

    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->middleware('permission:roles.manage')->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.manage')->name('roles.store');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:roles.manage')->name('roles.edit');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage')->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.manage')->name('roles.destroy');

    Route::get('settings', [SettingController::class, 'index'])->middleware('permission:settings.manage')->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

    Route::get('activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:activity-logs.view')->name('activity-logs.index');
});
