<?php

namespace App\Providers;

use App\Services\AuthService;
use App\Services\BranchService;
use App\Services\BrandService;
use App\Services\DashboardService;
use App\Services\implement\AuthImplement;
use App\Services\implement\BranchImplement;
use App\Services\implement\BrandImplement;
use App\Services\implement\DashboardImplement;
use App\Services\implement\LocationImplement;
use App\Services\implement\MotorcycleColorImplement;
use App\Services\implement\MotorcycleImplement;
use App\Services\implement\MotorcycleModelImplement;
use App\Services\implement\MotorcycleVariantImplement;
use App\Services\implement\PurchasingImplement;
use App\Services\implement\StockTransferImplement;
use App\Services\LocationService;
use App\Services\MotorcycleColorService;
use App\Services\MotorcycleModelService;
use App\Services\MotorcycleService;
use App\Services\MotorcycleVariantService;
use App\Services\PurchasingService;
use App\Services\StockTransferService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $singletons = [
        AuthService::class => AuthImplement::class,
        BranchService::class => BranchImplement::class,
        BrandService::class => BrandImplement::class,
        DashboardService::class => DashboardImplement::class,
        LocationService::class => LocationImplement::class,
        MotorcycleColorService::class => MotorcycleColorImplement::class,
        MotorcycleService::class => MotorcycleImplement::class,
        MotorcycleModelService::class => MotorcycleModelImplement::class,
        MotorcycleVariantService::class => MotorcycleVariantImplement::class,
        PurchasingService::class => PurchasingImplement::class,
        StockTransferService::class => StockTransferImplement::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach ($this->singletons as $abstract => $concrete) {
            $this->app->singleton($abstract, $concrete);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
