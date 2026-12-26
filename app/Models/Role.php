<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const SCOPE_GLOBAL = 'global';

    public const SCOPE_BRANCH = 'branch';

    public const SCOPE_OWN = 'own';

    /**
     * @var array<string, int>
     */
    private const SCOPE_LEVELS = [
        self::SCOPE_OWN => 1,
        self::SCOPE_BRANCH => 2,
        self::SCOPE_GLOBAL => 3,
    ];

    protected $fillable = [
        'name',
        'slug',
        'scope',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public static function scopes(): array
    {
        return [
            self::SCOPE_GLOBAL => 'Semua cabang',
            self::SCOPE_BRANCH => 'Cabang pengguna',
            self::SCOPE_OWN => 'Data milik sendiri',
        ];
    }

    public function canUsePermission(Permission $permission): bool
    {
        return (self::SCOPE_LEVELS[$this->scope] ?? 0)
            >= (self::SCOPE_LEVELS[$permission->minimum_scope] ?? PHP_INT_MAX);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }
}
