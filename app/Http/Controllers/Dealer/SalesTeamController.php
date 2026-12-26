<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesTeamController extends Controller
{
    public function index(): View
    {
        return view('dealer.sales.team.index', [
            'salesPeople' => User::with('branch')
                ->where('role', 'sales')
                ->orderBy('name')
                ->paginate(15),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'branch_id' => ['required', 'exists:branches,id,is_active,1'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'branch_id' => $validated['branch_id'],
            'role' => 'sales',
            'is_active' => true,
        ]);

        return redirect()->route('sales-team.index')->with('success', 'Akun sales berhasil dibuat.');
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_unless($user->role === 'sales', 404);

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'Akun sales diaktifkan.' : 'Akun sales dinonaktifkan.');
    }
}
