<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        $roleOptions = $this->availableRoles($actor);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_keys($roleOptions))],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $users = User::with(['branch', 'roleDefinition'])
            ->when(! $actor->isSuperAdmin(), fn ($query) => $query
                ->whereHas('roleDefinition', fn ($roleQuery) => $roleQuery->where('scope', Role::SCOPE_OWN)))
            ->when($actor->isBranchAdmin(), fn ($query) => $query->where('branch_id', $actor->branch_id))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when(
                ! $actor->isBranchAdmin() && ($filters['branch_id'] ?? null),
                fn ($query) => $query->where('branch_id', $filters['branch_id']),
            )
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where('is_active', $filters['status'] === 'active'),
            )
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query
                ->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('dealer.users.index', [
            'users' => $users,
            'roleOptions' => $roleOptions,
            'branches' => $actor->isBranchAdmin()
                ? Branch::whereKey($actor->branch_id)->get()
                : Branch::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $actor = $request->user();

        return view('dealer.users.create', [
            'roleOptions' => $this->availableRoles($actor),
            'branches' => $actor->isBranchAdmin()
                ? Branch::whereKey($actor->branch_id)->where('is_active', true)->get()
                : Branch::where('is_active', true)->orderBy('name')->get(),
            'user' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys($this->availableRoles($actor)))],
            'branch_id' => [
                Rule::requiredIf(fn (): bool => ! $actor->isBranchAdmin() && User::requiresBranch((string) $request->input('role'))),
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $branchId = $this->validatedBranchId($actor, $validated['role'], $validated['branch_id'] ?? null);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'branch_id' => $branchId,
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        return redirect()->route('users.index')->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeUserManagement($request->user(), $user);
        $user->loadMissing('branch');

        return view('dealer.users.edit', [
            'user' => $user,
            'roleOptions' => $this->availableRoles($request->user()),
            'branches' => $request->user()->isBranchAdmin()
                ? Branch::whereKey($request->user()->branch_id)->get()
                : Branch::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeUserManagement($actor, $user);
        $isSelf = $actor->is($user);
        $roleOptions = $this->availableRoles($actor);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => $isSelf
                ? ['prohibited']
                : ['required', Rule::in(array_keys($roleOptions))],
            'branch_id' => [
                Rule::requiredIf(fn (): bool => ! $actor->isBranchAdmin() && User::requiresBranch(
                    (string) ($request->input('role') ?: $user->role),
                )),
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $role = $isSelf ? $user->role : $validated['role'];
        $branchId = $isSelf
            ? $user->branch_id
            : $this->validatedBranchId($actor, $role, $validated['branch_id'] ?? null);

        DB::transaction(function () use ($user, $validated, $role, $branchId): void {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->ensureActiveSuperadminRemains($lockedUser, $role, $lockedUser->is_active);

            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $role,
                'branch_id' => $branchId,
            ];
            if (! empty($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }

            $lockedUser->update($attributes);
        });

        return redirect()->route('users.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeUserManagement($actor, $user);
        abort_unless(! $actor->is($user), 403, 'Akun Anda sendiri tidak dapat dinonaktifkan.');

        DB::transaction(function () use ($user): void {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->ensureActiveSuperadminRemains($lockedUser, $lockedUser->role, ! $lockedUser->is_active);
            $lockedUser->update(['is_active' => ! $lockedUser->is_active]);
        });

        $user->refresh();

        return back()->with('success', $user->is_active ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.');
    }

    /**
     * @return array<string, string>
     */
    private function availableRoles(User $actor): array
    {
        $roles = Role::query();
        if (! $actor->isSuperAdmin()) {
            $roles->where('scope', Role::SCOPE_OWN);
        }

        return $roles->orderBy('name')->pluck('name', 'slug')->all();
    }

    private function validatedBranchId(User $actor, string $role, ?int $branchId): ?int
    {
        if ($actor->isBranchAdmin()) {
            if ($branchId !== null && (int) $branchId !== (int) $actor->branch_id) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Admin cabang hanya dapat menetapkan pengguna ke cabangnya sendiri.',
                ]);
            }

            $branchId = $actor->branch_id;
        }

        if (! User::requiresBranch($role)) {
            return null;
        }

        if (! $branchId || ! Branch::whereKey($branchId)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'branch_id' => 'Pilih cabang aktif untuk role ini.',
            ]);
        }

        return $branchId;
    }

    private function authorizeUserManagement(User $actor, User $target): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        abort_unless(
            $actor->hasPermission('users.manage')
                && $target->isSales()
                && (! $actor->isBranchAdmin() || (int) $target->branch_id === (int) $actor->branch_id),
            404,
        );
    }

    private function ensureActiveSuperadminRemains(User $user, string $role, bool $isActive): void
    {
        if (
            $user->isSuperAdmin()
            && ($role !== User::ROLE_SUPERADMIN || ! $isActive)
            && User::where('role', User::ROLE_SUPERADMIN)
                ->where('is_active', true)
                ->lockForUpdate()
                ->count() <= 1
        ) {
            throw ValidationException::withMessages([
                'role' => 'Minimal harus ada satu akun superadmin yang aktif.',
            ]);
        }
    }
}
