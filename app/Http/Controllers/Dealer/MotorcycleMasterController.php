<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Services\BrandService;
use App\Services\MotorcycleColorService;
use App\Services\MotorcycleModelService;
use App\Services\MotorcycleVariantService;

class MotorcycleMasterController extends Controller
{
    public function __construct(
        private readonly BrandService $brandService,
        private readonly MotorcycleModelService $modelService,
        private readonly MotorcycleVariantService $variantService,
        private readonly MotorcycleColorService $colorService,
    ) {}

    public function __invoke()
    {
        return view('dealer.motorcycle-masters.index', [
            'brands' => $this->brandService->all(),
            'models' => $this->modelService->all(),
            'variants' => $this->variantService->all(),
            'colors' => $this->colorService->all(),
        ]);
    }
}
