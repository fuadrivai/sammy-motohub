<?php

use App\Http\Controllers\Auth\WebLoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dealer\BranchController;
use App\Http\Controllers\Dealer\BrandController;
use App\Http\Controllers\Dealer\LocationController;
use App\Http\Controllers\Dealer\MotorcycleBuybackController;
use App\Http\Controllers\Dealer\MotorcycleColorController;
use App\Http\Controllers\Dealer\MotorcycleController;
use App\Http\Controllers\Dealer\MotorcycleMasterController;
use App\Http\Controllers\Dealer\MotorcycleModelController;
use App\Http\Controllers\Dealer\MotorcycleStockController;
use App\Http\Controllers\Dealer\MotorcycleVariantController;
use App\Http\Controllers\Dealer\PurchasingController;
use App\Http\Controllers\Dealer\RoleController;
use App\Http\Controllers\Dealer\SalesController;
use App\Http\Controllers\Dealer\SalesLeadController;
use App\Http\Controllers\Dealer\SalesPerformanceController;
use App\Http\Controllers\Dealer\SalesRankingController;
use App\Http\Controllers\Dealer\SalesTeamController;
use App\Http\Controllers\Dealer\SalesWorkflowController;
use App\Http\Controllers\Dealer\StockTransferController;
use App\Http\Controllers\Dealer\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', WebLoginController::class)->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::middleware('permission:branches.manage')->group(function () {
        Route::resource('branches', BranchController::class);
    });

    Route::middleware('permission:locations.manage')->group(function () {
        Route::resource('locations', LocationController::class);
    });

    Route::middleware('permission:motorcycle-masters.manage')->group(function () {
        Route::resource('brands', BrandController::class)->except(['index', 'show']);
        Route::resource('motorcycle-models', MotorcycleModelController::class)->except(['index', 'show']);
        Route::resource('motorcycle-variants', MotorcycleVariantController::class)->except(['index', 'show']);
        Route::post('motorcycle-colors', [MotorcycleColorController::class, 'store'])->name('motorcycle-colors.store');
        Route::delete('motorcycle-colors/{motorcycleColor}', [MotorcycleColorController::class, 'destroy'])->name('motorcycle-colors.destroy');
    });

    Route::middleware('permission:motorcycle-masters.view')->group(function () {
        Route::get('motorcycle-masters', MotorcycleMasterController::class)->name('motorcycle-masters.index');
        Route::resource('brands', BrandController::class)->only(['index', 'show']);
        Route::resource('motorcycle-models', MotorcycleModelController::class)->only(['index', 'show']);
        Route::resource('motorcycle-variants', MotorcycleVariantController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:inventory.manage')->group(function () {
        Route::get('motorcycle-buybacks/create', [MotorcycleBuybackController::class, 'create'])
            ->name('motorcycle-buybacks.create');
        Route::post('motorcycle-buybacks/lookup', [MotorcycleBuybackController::class, 'lookup'])
            ->name('motorcycle-buybacks.lookup');
        Route::post('motorcycle-buybacks', [MotorcycleBuybackController::class, 'store'])
            ->name('motorcycle-buybacks.store');
        Route::get('motorcycles/{motorcycle}/documents/{documentType}', [MotorcycleController::class, 'previewDocument'])
            ->name('motorcycles.documents.preview');
        Route::delete('motorcycles/{motorcycle}/documents/{documentType}', [MotorcycleController::class, 'destroyDocument'])
            ->name('motorcycles.documents.destroy');
        Route::resource('motorcycles', MotorcycleController::class);
        Route::get('motorcycle-stock-summary', MotorcycleStockController::class)->name('motorcycle-stock-summary');
        Route::get('motorcycle-fifo', [MotorcycleStockController::class, 'fifo'])->name('motorcycle-fifo');
    });

    Route::middleware('permission:stock-transfers.manage')->group(function () {
        Route::resource('stock-transfers', StockTransferController::class)
            ->parameters(['stock-transfers' => 'stockTransfer'])
            ->except(['edit', 'update', 'destroy']);
        Route::get('stock-transfer-available-units', [StockTransferController::class, 'availableUnits'])->name('stock-transfers.available-units');
        Route::post('stock-transfers/{stockTransfer}/dispatch', [StockTransferController::class, 'dispatch'])->name('stock-transfers.dispatch');
        Route::post('stock-transfers/{stockTransfer}/receive', [StockTransferController::class, 'receive'])->name('stock-transfers.receive');
        Route::post('stock-transfers/{stockTransfer}/cancel', [StockTransferController::class, 'cancel'])->name('stock-transfers.cancel');
    });

    Route::middleware('permission:purchasing.manage')->group(function () {
        Route::resource('purchasing', PurchasingController::class)->parameters(['purchasing' => 'purchaseOrder'])->except(['edit', 'update', 'destroy']);
        Route::get('purchasing/{purchaseOrder}/receipt/create', [PurchasingController::class, 'createReceipt'])->name('purchasing.receipt.create');
        Route::post('purchasing/{purchaseOrder}/receipt', [PurchasingController::class, 'storeReceipt'])->name('purchasing.receipt.store');
        Route::get('goods-receipts/{goodsReceipt}', [PurchasingController::class, 'showReceipt'])->name('purchasing.receipt.show');
        Route::post('goods-receipts/{goodsReceipt}/post', [PurchasingController::class, 'postReceipt'])->name('purchasing.receipt.post');
    });
    Route::post('purchasing/suppliers', [PurchasingController::class, 'suppliers'])
        ->middleware('role:superadmin')
        ->name('purchasing.suppliers');

    Route::middleware('permission:users.manage')->group(function () {
        Route::resource('users', UserController::class)->except(['destroy', 'show']);
        Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });

    Route::middleware('role:superadmin')->group(function () {
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    Route::get('sales/team', [SalesTeamController::class, 'index'])
        ->middleware('permission:sales.team.view')
        ->name('sales-team.index');

    Route::get('sales/ranking', SalesRankingController::class)
        ->middleware('permission:sales.ranking.view')
        ->name('sales-ranking.index');

    Route::get('sales/performance', [SalesPerformanceController::class, 'index'])
        ->middleware('permission:sales.performance.view')
        ->name('sales-performance.index');
    Route::post('sales/targets', [SalesPerformanceController::class, 'store'])
        ->middleware('permission:sales.targets.manage')
        ->name('sales-targets.store');
    Route::post('sales/branch-targets', [SalesPerformanceController::class, 'storeBranchTarget'])
        ->middleware('permission:sales.branch-targets.manage')
        ->name('sales-branch-targets.store');

    Route::get('sales/leads', [SalesLeadController::class, 'index'])
        ->middleware('permission:sales.leads.view')
        ->name('sales-leads.index');
    Route::get('sales/leads/create', [SalesLeadController::class, 'create'])
        ->middleware('permission:sales.leads.manage')
        ->name('sales-leads.create');
    Route::post('sales/leads', [SalesLeadController::class, 'store'])
        ->middleware('permission:sales.leads.manage')
        ->name('sales-leads.store');
    Route::get('sales/leads/{lead}', [SalesLeadController::class, 'show'])
        ->middleware('permission:sales.leads.view')
        ->name('sales-leads.show');
    Route::patch('sales/leads/{lead}', [SalesLeadController::class, 'update'])
        ->middleware('permission:sales.leads.manage')
        ->name('sales-leads.update');
    Route::post('sales/leads/{lead}/activities', [SalesLeadController::class, 'storeActivity'])
        ->middleware('permission:sales.leads.manage')
        ->name('sales-leads.activities.store');

    Route::get('sales', [SalesController::class, 'index'])
        ->middleware('permission:sales.orders.view')
        ->name('sales.index');
    Route::get('sales/create', [SalesController::class, 'create'])
        ->middleware('permission:sales.orders.create')
        ->name('sales.create');
    Route::post('sales', [SalesController::class, 'store'])
        ->middleware('permission:sales.orders.create')
        ->name('sales.store');
    Route::get('sales/{sale}', [SalesController::class, 'show'])
        ->middleware('permission:sales.orders.view')
        ->name('sales.show');
    Route::post('sales/customers', [SalesController::class, 'customerStore'])
        ->middleware('permission:sales.orders.create')
        ->name('sales.customers.store');
    Route::post('sales/{sale}/documents', [SalesWorkflowController::class, 'storeDocument'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.documents.store');
    Route::delete('sales/{sale}/documents/{document}', [SalesWorkflowController::class, 'destroyDocument'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.documents.destroy');
    Route::get('sales/{sale}/documents/{document}/preview', [SalesWorkflowController::class, 'previewDocument'])
        ->middleware('permission:sales.orders.view')
        ->name('sales.documents.preview');
    Route::get('sales/{sale}/documents/{document}/download', [SalesWorkflowController::class, 'downloadDocument'])
        ->middleware('permission:sales.orders.view')
        ->name('sales.documents.download');
    Route::post('sales/{sale}/surveys', [SalesWorkflowController::class, 'storeSurvey'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.surveys.store');
    Route::post('sales/{sale}/credit-applications', [SalesWorkflowController::class, 'storeCreditApplication'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.credit-applications.store');
    Route::post('sales/{sale}/payments', [SalesWorkflowController::class, 'storePayment'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.payments.store');
    Route::patch('sales/{sale}/payments/{payment}/review', [SalesWorkflowController::class, 'reviewPayment'])
        ->middleware(['permission:sales.manage', 'permission:sales.orders.view'])
        ->name('sales.payments.review');
    Route::post('sales/{sale}/delivery', [SalesWorkflowController::class, 'storeDelivery'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.delivery.store');
    Route::post('sales/{sale}/delivery/confirm', [SalesWorkflowController::class, 'confirmDelivery'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.delivery.confirm');
    Route::post('sales/{sale}/cancel', [SalesWorkflowController::class, 'cancel'])
        ->middleware(['permission:sales.orders.view', 'permission:sales.workflow.manage'])
        ->name('sales.cancel');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
