<?php

use App\Http\Controllers\Auth\WebLoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dealer\BranchController;
use App\Http\Controllers\Dealer\BrandController;
use App\Http\Controllers\Dealer\LocationController;
use App\Http\Controllers\Dealer\MotorcycleColorController;
use App\Http\Controllers\Dealer\MotorcycleController;
use App\Http\Controllers\Dealer\MotorcycleMasterController;
use App\Http\Controllers\Dealer\MotorcycleModelController;
use App\Http\Controllers\Dealer\MotorcycleStockController;
use App\Http\Controllers\Dealer\MotorcycleVariantController;
use App\Http\Controllers\Dealer\PurchasingController;
use App\Http\Controllers\Dealer\SalesController;
use App\Http\Controllers\Dealer\SalesLeadController;
use App\Http\Controllers\Dealer\SalesRankingController;
use App\Http\Controllers\Dealer\SalesTeamController;
use App\Http\Controllers\Dealer\SalesWorkflowController;
use App\Http\Controllers\Dealer\StockTransferController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', WebLoginController::class)->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::middleware('role:admin')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('branches', BranchController::class);
        Route::resource('locations', LocationController::class);
        Route::resource('brands', BrandController::class);
        Route::resource('motorcycle-models', MotorcycleModelController::class);
        Route::resource('motorcycle-variants', MotorcycleVariantController::class);
        Route::get('motorcycle-masters', MotorcycleMasterController::class)->name('motorcycle-masters.index');
        Route::post('motorcycle-colors', [MotorcycleColorController::class, 'store'])->name('motorcycle-colors.store');
        Route::delete('motorcycle-colors/{motorcycleColor}', [MotorcycleColorController::class, 'destroy'])->name('motorcycle-colors.destroy');
        Route::resource('motorcycles', MotorcycleController::class);
        Route::get('motorcycle-stock-summary', MotorcycleStockController::class)->name('motorcycle-stock-summary');
        Route::resource('stock-transfers', StockTransferController::class)
            ->parameters(['stock-transfers' => 'stockTransfer'])
            ->except(['edit', 'update', 'destroy']);
        Route::get('stock-transfer-available-units', [StockTransferController::class, 'availableUnits'])->name('stock-transfers.available-units');
        Route::post('stock-transfers/{stockTransfer}/dispatch', [StockTransferController::class, 'dispatch'])->name('stock-transfers.dispatch');
        Route::post('stock-transfers/{stockTransfer}/receive', [StockTransferController::class, 'receive'])->name('stock-transfers.receive');
        Route::post('stock-transfers/{stockTransfer}/cancel', [StockTransferController::class, 'cancel'])->name('stock-transfers.cancel');
        Route::resource('purchasing', PurchasingController::class)->parameters(['purchasing' => 'purchaseOrder'])->except(['edit', 'update', 'destroy']);
        Route::post('purchasing/suppliers', [PurchasingController::class, 'suppliers'])->name('purchasing.suppliers');
        Route::get('purchasing/{purchaseOrder}/receipt/create', [PurchasingController::class, 'createReceipt'])->name('purchasing.receipt.create');
        Route::post('purchasing/{purchaseOrder}/receipt', [PurchasingController::class, 'storeReceipt'])->name('purchasing.receipt.store');
        Route::get('goods-receipts/{goodsReceipt}', [PurchasingController::class, 'showReceipt'])->name('purchasing.receipt.show');
        Route::post('goods-receipts/{goodsReceipt}/post', [PurchasingController::class, 'postReceipt'])->name('purchasing.receipt.post');

        Route::get('sales/team', [SalesTeamController::class, 'index'])->name('sales-team.index');
        Route::post('sales/team', [SalesTeamController::class, 'store'])->name('sales-team.store');
        Route::patch('sales/team/{user}/toggle', [SalesTeamController::class, 'toggle'])->name('sales-team.toggle');
        Route::get('sales/ranking', SalesRankingController::class)->name('sales-ranking.index');
    });

    Route::middleware('role:admin,sales')->group(function () {
        Route::get('sales/leads', [SalesLeadController::class, 'index'])->name('sales-leads.index');
        Route::get('sales/leads/create', [SalesLeadController::class, 'create'])->name('sales-leads.create');
        Route::post('sales/leads', [SalesLeadController::class, 'store'])->name('sales-leads.store');
        Route::get('sales/leads/{lead}', [SalesLeadController::class, 'show'])->name('sales-leads.show');
        Route::patch('sales/leads/{lead}', [SalesLeadController::class, 'update'])->name('sales-leads.update');
        Route::post('sales/leads/{lead}/activities', [SalesLeadController::class, 'storeActivity'])->name('sales-leads.activities.store');

        Route::resource('sales', SalesController::class)
            ->parameters(['sales' => 'sale'])
            ->except(['edit', 'update', 'destroy']);
        Route::post('sales/customers', [SalesController::class, 'customerStore'])->name('sales.customers.store');
        Route::post('sales/{sale}/documents', [SalesWorkflowController::class, 'storeDocument'])->name('sales.documents.store');
        Route::get('sales/{sale}/documents/{document}/preview', [SalesWorkflowController::class, 'previewDocument'])->name('sales.documents.preview');
        Route::get('sales/{sale}/documents/{document}/download', [SalesWorkflowController::class, 'downloadDocument'])->name('sales.documents.download');
        Route::post('sales/{sale}/surveys', [SalesWorkflowController::class, 'storeSurvey'])->name('sales.surveys.store');
        Route::post('sales/{sale}/credit-applications', [SalesWorkflowController::class, 'storeCreditApplication'])->name('sales.credit-applications.store');
        Route::post('sales/{sale}/payments', [SalesWorkflowController::class, 'storePayment'])->name('sales.payments.store');
        Route::patch('sales/{sale}/payments/{payment}/review', [SalesWorkflowController::class, 'reviewPayment'])->name('sales.payments.review');
        Route::post('sales/{sale}/delivery', [SalesWorkflowController::class, 'storeDelivery'])->name('sales.delivery.store');
        Route::post('sales/{sale}/delivery/confirm', [SalesWorkflowController::class, 'confirmDelivery'])->name('sales.delivery.confirm');
        Route::post('sales/{sale}/cancel', [SalesWorkflowController::class, 'cancel'])->name('sales.cancel');
    });

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
