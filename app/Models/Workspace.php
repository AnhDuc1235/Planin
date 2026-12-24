<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workspace extends Model
{
    use HasFactory, SoftDeletes;

    public const ROLES = ['admin', 'member', 'viewer'];
    public const VISIBILITIES = ['private', 'public'];

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'color',
        'visibility',
    ];

    /** Cache vai trò theo user trong vòng đời của instance để tránh truy vấn lặp. */
    private array $roleCache = [];

    protected function visibilityLabel(): Attribute
    {
        return Attribute::get(fn () => config('planin.enums.workspace_visibility.' . $this->visibility));
    }

    public static function roleOptions(): array
    {
        return config('planin.enums.workspace_member_role', []);
    }

    public static function visibilityOptions(): array
    {
        return config('planin.enums.workspace_visibility', []);
    }

    public static function roleLabel(?string $role): ?string
    {
        return $role ? config('planin.enums.workspace_member_role.' . $role, $role) : null;
    }

    public static function canManageRole(?string $role): bool
    {
        return $role === 'admin';
    }

    public static function canEditRole(?string $role): bool
    {
        return in_array($role, ['admin', 'member'], true);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->getKey();
    }

    /** Vai trò của $user trong workspace ('admin', 'member', 'viewer' hoặc null nếu không phải thành viên). */
    public function roleOf(User $user): ?string
    {
        $key = $user->getKey();

        if (! array_key_exists($key, $this->roleCache)) {
            $role = $this->members()->wherePivot('user_id', $key)->first()?->pivot?->role;
            $this->roleCache[$key] = in_array($role, self::ROLES, true) ? $role : null;
        }

        return $this->roleCache[$key];
    }

    public function forgetRoleCache(): void
    {
        $this->roleCache = [];
    }

    public function isMember(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function boards(): HasMany
    {
        return $this->hasMany(Board::class)->whereNull('archived_at')->latest();
    }

    public function archivedBoards(): HasMany
    {
        return $this->hasMany(Board::class)->whereNotNull('archived_at')->latest('archived_at');
    }

    public function labels(): HasManyThrough
    {
        return $this->hasManyThrough(Label::class, Board::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
