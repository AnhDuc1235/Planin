<?php

namespace App\Models;

use App\Policies\BoardPolicy;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

class Board extends Model
{
    use HasFactory, SoftDeletes;

    public const VISIBILITIES = ['private', 'workspace', 'public'];
    private const RECENT_SESSION_KEY = 'planin.recent_boards';
    private const RECENT_LIMIT = 5;

    protected $table = 'boards';
    protected $fillable = [
        'workspace_id',
        'user_id',
        'name',
        'background',
        'visibility',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------------------
    // Quyền xem & Phông nền (dùng chung cho Controller, View, Validation)
    // ------------------------------------------------------------------

    public static function visibilityOptions(): array
    {
        return config('planin.enums.board_visibility', []);
    }

    public static function backgroundPresets(): array
    {
        return config('planin.board_backgrounds', []);
    }

    public static function defaultBackground(): string
    {
        $first = array_key_first(self::backgroundPresets());

        return is_string($first) ? $first : '#0079BF';
    }

    /** Chỉ chấp nhận phông nền trong danh sách preset hoặc mã màu hex (#RGB / #RRGGBB). */
    public static function isValidBackground(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        if (array_key_exists($value, self::backgroundPresets())) {
            return true;
        }

        return (bool) preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value);
    }

    public static function safeBackground(?string $value): string
    {
        return self::isValidBackground($value) ? $value : self::defaultBackground();
    }

    public static function backgroundRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! self::isValidBackground($value)) {
                $fail('Phông nền của bảng không hợp lệ.');
            }
        };
    }

    // ------------------------------------------------------------------
    // Query Scopes & Quan hệ
    // ------------------------------------------------------------------

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function scopeVisibleTo(Builder $query, User $user, ?string $role): Builder
    {
        if (Workspace::canManageRole($role)) {
            return $query;
        }

        if ($role === null) {
            return $query->where('boards.visibility', 'public');
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->whereIn('boards.visibility', ['workspace', 'public'])
                ->orWhere(function (Builder $own) use ($user) {
                    $own->where('boards.visibility', 'private')
                        ->where('boards.user_id', $user->getKey());
                });
        });
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $userId = $user->getKey();

        return $query
            ->whereNull('boards.archived_at')
            ->whereHas('workspace')
            ->where(function (Builder $q) use ($userId) {
                $q->where('boards.visibility', 'public')
                    ->orWhereExists(function ($sub) use ($userId) {
                        $sub->selectRaw('1')
                            ->from('workspace_members as wm')
                            ->whereColumn('wm.workspace_id', 'boards.workspace_id')
                            ->where('wm.user_id', $userId)
                            ->where(function ($m) use ($userId) {
                                $m->where('wm.role', 'admin')
                                    ->orWhere('boards.visibility', 'workspace')
                                    ->orWhere(function ($p) use ($userId) {
                                        $p->where('boards.visibility', 'private')
                                            ->where('boards.user_id', $userId);
                                    });
                            });
                    });
            });
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    protected function visibilityLabel(): Attribute
    {
        return Attribute::get(fn () => config('planin.enums.board_visibility.' . $this->visibility));
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function taskLists(): HasMany
    {
        return $this->hasMany(TaskList::class)->orderBy('position');
    }

    public function activeTaskLists(): HasMany
    {
        return $this->hasMany(TaskList::class)->whereNull('archived_at')->orderBy('position');
    }

    public function archivedTaskLists(): HasMany
    {
        return $this->hasMany(TaskList::class)->whereNotNull('archived_at')->orderBy('position');
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function stars(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'board_stars')->withTimestamps();
    }

    // ------------------------------------------------------------------
    // Tiện ích trang Kanban, Gắn sao & Gần đây
    // ------------------------------------------------------------------

    public function loadKanban(): self
    {
        $this->load([
            'activeTaskLists.activeTasks' => fn ($tasks) => $tasks
                ->with(['labels', 'assignees'])
                ->withCount([
                    'comments',
                    'attachments',
                    'checklists',
                    'checklistItems',
                    'checklistItems as completed_checklist_items_count' => fn ($items) => $items
                        ->where('checklist_items.is_completed', true),
                ]),
        ]);

        return $this->loadMissing(['labels' => fn ($labels) => $labels->orderBy('id')]);
    }

    public function assignableMembers(): BaseCollection
    {
        $this->loadMissing('workspace.members');
        $workspace = $this->workspace;
        if (! $workspace) {
            return collect();
        }

        $policy = new BoardPolicy();

        return $workspace->members
            ->filter(fn (User $member) => $policy->assignableAs($this, $member->pivot->role, (int) $member->getKey()))
            ->sortBy(fn (User $member) => mb_strtolower((string) $member->name))
            ->values();
    }

    public function pruneIneligibleAssignees(): int
    {
        $eligible = $this->assignableMembers()->pluck('id')->all();

        $taskIds = Task::withTrashed()
            ->select('tasks.id')
            ->whereIn('task_list_id', TaskList::withTrashed()->select('id')->where('board_id', $this->getKey()));

        return DB::table('task_assignees')
            ->whereIn('task_id', $taskIds)
            ->whereNotIn('user_id', $eligible)
            ->delete();
    }

    public function recordRecent(): void
    {
        $ids = collect(session(self::RECENT_SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === (int) $this->getKey())
            ->prepend((int) $this->getKey())
            ->take(self::RECENT_LIMIT)
            ->values()
            ->all();

        session([self::RECENT_SESSION_KEY => $ids]);
    }

    public static function recentFor(User $user): Collection
    {
        $ids = array_map('intval', (array) session(self::RECENT_SESSION_KEY, []));
        if ($ids === []) {
            return new Collection();
        }

        return self::query()
            ->accessibleBy($user)
            ->whereIn('boards.id', $ids)
            ->get()
            ->sortBy(fn (self $board) => array_search((int) $board->getKey(), $ids, true))
            ->values();
    }

    public static function starredFor(User $user, int $limit = 8): Collection
    {
        return $user->starredBoards()
            ->accessibleBy($user)
            ->orderByDesc('board_stars.created_at')
            ->limit($limit)
            ->get();
    }

    public static function starredIdsAmong(User $user, iterable $boards): array
    {
        $ids = collect($boards)->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        return DB::table('board_stars')
            ->where('user_id', $user->getKey())
            ->whereIn('board_id', $ids)
            ->pluck('board_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
