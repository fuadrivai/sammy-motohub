<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MotorcycleService;

class MotorcycleController extends Controller
{
    public function __construct(private readonly MotorcycleService $motorcycleService) {}

    public function index()
    {
        return response()->json($this->motorcycleService->apiPaginate());
    }
}
