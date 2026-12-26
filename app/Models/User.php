<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'branch_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_BRANCH_ADMIN = 'branch_admin';

    public const ROLE_SALES = 'sales';

    public const ROLE_DIRECTOR = 'director';

    public const ROLE_OWNER = 'owner';

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function roleDefinition(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function salesLeads(): HasMany
    {
        return $this->hasMany(SalesLead::class, 'sales_person_id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'sales_person_id');
    }

    public function salesTargets(): HasMany
    {
        return $this->hasMany(SalesTarget::class, 'sales_person_id');
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return Role::orderBy('name')->pluck('name', 'slug')->all();
    }

    public static function requiresBranch(string $role): bool
    {
        return Role::where('slug', $role)->value('scope') !== Role::SCOPE_GLOBAL;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $role = $this->roleDefinition;
        if (! $role) {
            return false;
        }

        $role->loadMissing('permissions');

        return $role->permissions->contains(
            fn (Permission $permission): bool => $permission->slug === $permissionSlug
                && $role->canUsePermission($permission),
        );
    }

    public function hasGlobalRoleScope(): bool
    {
        return $this->roleDefinition?->scope === Role::SCOPE_GLOBAL;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isBranchAdmin(): bool
    {
        return $this->roleDefinition?->scope === Role::SCOPE_BRANCH;
    }

    public function isSales(): bool
    {
        return $this->roleDefinition?->scope === Role::SCOPE_OWN;
    }

    public function isSalesManager(): bool
    {
        return $this->hasPermission('sales.manage');
    }

    public function isExecutive(): bool
    {
        return in_array($this->role, [self::ROLE_DIRECTOR, self::ROLE_OWNER], true);
    }

    public function landingRouteName(): string
    {
        $routesByPermission = [
            'dashboard.view' => 'dashboard',
            'sales.leads.view' => 'sales-leads.index',
            'sales.leads.manage' => 'sales-leads.create',
            'sales.orders.view' => 'sales.index',
            'sales.orders.create' => 'sales.create',
            'users.manage' => 'users.index',
            'branches.manage' => 'branches.index',
            'locations.manage' => 'locations.index',
            'motorcycle-masters.manage' => 'motorcycle-masters.index',
            'inventory.manage' => 'motorcycles.index',
            'purchasing.manage' => 'purchasing.index',
            'stock-transfers.manage' => 'stock-transfers.index',
            'sales.team.view' => 'sales-team.index',
            'sales.ranking.view' => 'sales-ranking.index',
            'sales.performance.view' => 'sales-performance.index',
        ];

        foreach ($routesByPermission as $permission => $routeName) {
            if ($this->hasPermission($permission)) {
                return $routeName;
            }
        }

        return 'dashboard';
    }

    public function roleLabel(): string
    {
        return $this->roleDefinition?->name ?? $this->role;
    }
}
