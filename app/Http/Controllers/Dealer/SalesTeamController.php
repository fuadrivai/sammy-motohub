<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesTeamController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('sales.team.view'), 403);

        return view('dealer.sales.team.index', [
            'salesPeople' => User::with('branch')
                ->whereHas('roleDefinition', fn ($query) => $query->where('scope', Role::SCOPE_OWN))
                ->when($request->user()->isBranchAdmin(), fn ($query) => $query->where('branch_id', $request->user()->branch_id))
                ->orderBy('name')
                ->paginate(15),
            'branches' => $request->user()->isBranchAdmin()
                ? Branch::whereKey($request->user()->branch_id)->get()
                : Branch::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
