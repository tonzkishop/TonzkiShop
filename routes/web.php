<?php

use App\Http\Controllers\Api\ProductController as ApiProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeletedSaleController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductPhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// The customer website is a separate app (CUSTOMER_URL); here "/" is the staff entry point.
// Guests are sent on to the login page by the dashboard's auth middleware.
Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'can:access-shop'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // API Search Routes (Used for Sales and global search)
    Route::get('/api/search', [SearchController::class, 'search'])->name('api.search');
    Route::get('/api/products/search', [ApiProductController::class, 'search'])->name('api.products.search');

    // Inventory
    Route::get('/product-photos/{filename}', ProductPhotoController::class);
    Route::delete('/inventory/{product}/permanent', [ProductController::class, 'permanentlyDelete'])->middleware('can:manage-shop')->name('inventory.delete');
    Route::patch('/inventory/{product}/reactivate', [ProductController::class, 'reactivate'])->middleware('can:manage-shop')->name('inventory.reactivate');
    Route::patch('/inventory/{product}/archive', [ProductController::class, 'archive'])->middleware('can:manage-shop')->name('inventory.archive');
    Route::patch('/inventory/{product}/restore', [ProductController::class, 'restore'])->middleware('can:manage-shop')->name('inventory.restore');
    Route::resource('inventory', ProductController::class)->parameters([
        'inventory' => 'product',
    ])->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:manage-shop');
    Route::get('/inventory/export/csv', [ProductController::class, 'export'])->middleware('can:manage-shop')->name('inventory.export');

    // Sales (export is registered before the resource so "export" isn't read as a sale ID)
    Route::get('/sales/export', [SaleController::class, 'export'])->middleware('can:manage-shop')->name('sales.export');
    Route::get('/sales/returns/create', [SaleController::class, 'createReturn'])->name('sales.returns.create');
    Route::post('/sales/returns', [SaleController::class, 'storeReturn'])->name('sales.returns.store');
    Route::prefix('sales/deleted')->name('sales.deleted.')->middleware('can:manage-shop')->group(function () {
        Route::get('/', [DeletedSaleController::class, 'index'])->name('index');
        Route::patch('/restore', [DeletedSaleController::class, 'restoreAll'])->name('restore-all');
        Route::delete('/', [DeletedSaleController::class, 'purgeAll'])->name('purge-all');
        Route::patch('/{sale}/restore', [DeletedSaleController::class, 'restore'])->withTrashed()->name('restore');
        Route::delete('/{sale}', [DeletedSaleController::class, 'purge'])->withTrashed()->name('purge');
    });
    Route::resource('sales', SaleController::class)->except(['edit', 'update'])
        ->middlewareFor('destroy', 'can:manage-shop');

    Route::middleware('can:manage-shop')->group(function () {
        // Services (labor) offered by the shop
        Route::resource('services', ServiceController::class)->except(['show']);

        // Suppliers (destroy deactivates; reactivate brings one back)
        Route::patch('/suppliers/{supplier}/reactivate', [SupplierController::class, 'reactivate'])->name('suppliers.reactivate');
        Route::delete('/suppliers/{supplier}/remove', [SupplierController::class, 'remove'])->name('suppliers.remove');
        Route::resource('suppliers', SupplierController::class);

        // Employees and their pay (payroll before the resource, same reason as sales export)
        Route::get('/employees/payroll', [EmployeeController::class, 'payroll'])->name('employees.payroll');
        Route::post('/employees/{employee}/absences', [EmployeeController::class, 'markAbsent'])->name('employees.absences.store');
        Route::delete('/employees/{employee}/absences', [EmployeeController::class, 'clearAbsence'])->name('employees.absences.destroy');
        Route::patch('/employees/{employee}/reactivate', [EmployeeController::class, 'reactivate'])->name('employees.reactivate');
        Route::delete('/employees/{employee}/remove', [EmployeeController::class, 'remove'])->name('employees.remove');
        Route::resource('employees', EmployeeController::class);

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        // User management (the Users page in the sidebar; accounts are created via the register route)
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::patch('/{user}', [UserController::class, 'update'])->name('update');
            Route::patch('/{user}/status', [UserController::class, 'toggleStatus'])->name('status');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        });
    });

    // Settings (staff can only update their own preferences and appearance)
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/appearance', [ProfileController::class, 'updateAppearance'])->name('profile.appearance');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
