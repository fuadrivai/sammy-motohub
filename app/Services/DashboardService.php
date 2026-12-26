<?php

namespace App\Services;

interface DashboardService
{
    public function summary(?int $branchId = null): array;
}
