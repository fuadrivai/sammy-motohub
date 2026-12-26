<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function __invoke()
    {
        return view('dealer.dashboard', $this->dashboardService->summary());
    }
}
