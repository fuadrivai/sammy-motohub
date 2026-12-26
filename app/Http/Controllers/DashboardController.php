<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $canFilterBranches = $user->isSuperAdmin() || $user->hasGlobalRoleScope();
        $branchId = null;

        if ($canFilterBranches) {
            $filters = $request->validate([
                'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            ]);
            $branchId = isset($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        } else {
            $branchId = (int) ($user->branch_id ?? 0);
        }

        $branches = $canFilterBranches
            ? Branch::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : ($user->branch_id
                ? Branch::query()->whereKey($user->branch_id)->get(['id', 'name'])
                : collect());

        return view('dealer.dashboard', [
            ...$this->dashboardService->summary($branchId),
            'branches' => $branches,
            'branchId' => $branchId,
            'canFilterBranches' => $canFilterBranches,
            'selectedBranchName' => $branches->firstWhere('id', $branchId)?->name,
        ]);
    }
}
