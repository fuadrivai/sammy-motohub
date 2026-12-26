<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MotorcycleController;
use App\Http\Controllers\Api\MotorcycleModelController;
use App\Http\Controllers\Api\MotorcycleVariantController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'role:superadmin'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::apiResource('branches', BranchController::class)->names([
            'index' => 'api.branches.index',
            'store' => 'api.branches.store',
            'show' => 'api.branches.show',
            'update' => 'api.branches.update',
            'destroy' => 'api.branches.destroy',
        ]);
        Route::apiResource('locations', LocationController::class)->names([
            'index' => 'api.locations.index',
            'store' => 'api.locations.store',
            'show' => 'api.locations.show',
            'update' => 'api.locations.update',
            'destroy' => 'api.locations.destroy',
        ]);
        Route::apiResource('brands', BrandController::class)->names([
            'index' => 'api.brands.index',
            'store' => 'api.brands.store',
            'show' => 'api.brands.show',
            'update' => 'api.brands.update',
            'destroy' => 'api.brands.destroy',
        ]);
        Route::apiResource('motorcycle-models', MotorcycleModelController::class)->parameters(['motorcycle_models' => 'motorcycleModel'])->names([
            'index' => 'api.motorcycle-models.index',
            'store' => 'api.motorcycle-models.store',
            'show' => 'api.motorcycle-models.show',
            'update' => 'api.motorcycle-models.update',
            'destroy' => 'api.motorcycle-models.destroy',
        ]);
        Route::apiResource('motorcycle-variants', MotorcycleVariantController::class)->parameters(['motorcycle_variants' => 'motorcycleVariant'])->names([
            'index' => 'api.motorcycle-variants.index',
            'store' => 'api.motorcycle-variants.store',
            'show' => 'api.motorcycle-variants.show',
            'update' => 'api.motorcycle-variants.update',
            'destroy' => 'api.motorcycle-variants.destroy',
        ]);
        Route::get('/motorcycles', [MotorcycleController::class, 'index']);
    });
});
