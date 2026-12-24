<?php

namespace App\Models;

use App\Policies\BoardPolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_logs';
    protected $fillable = [
        'workspace_id',
        'board_id',
        'task_list_id',
        'task_id',
        'user_id',
        'action',
        'description',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    protected function actionLabel(): Attribute
    {
        return Attribute::get(fn () => config('planin.activity_actions.' . $this->action, $this->action));
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function taskList(): BelongsTo
    {
        return $this->belongsTo(TaskList::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ------------------------------------------------------------------
    // Hàm ghi nhật ký hoạt động (dùng chung cho các Controller)
    // ------------------------------------------------------------------

    public static function recordWorkspace(User $actor, Workspace $workspace, string $action, string $description, array $properties = []): self
    {
        return self::create([
            'workspace_id' => $workspace->getKey(),
            'user_id' => $actor->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
        ]);
    }

    public static function recordBoard(User $actor, Board $board, string $action, string $description, array $properties = []): self
    {
        $log = self::create([
            'workspace_id' => $board->workspace_id,
            'board_id' => $board->getKey(),
            'user_id' => $actor->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
        ]);

        $message = $actor->name . ': ' . $description . ' (Bảng "' . $board->name . '")';
        self::notifyBoardMembers($actor, $board, $message, null, [], $action !== 'deleted');

        return $log;
    }

    public static function recordTaskList(User $actor, TaskList $list, string $action, string $description, array $properties = []): self
    {
        $list->loadMissing('board');
        $board = $list->board;

        $log = self::create([
            'workspace_id' => $board->workspace_id,
            'board_id' => $board->getKey(),
            'task_list_id' => $list->getKey(),
            'user_id' => $actor->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
        ]);

        $message = $actor->name . ': ' . $description . ' (Cột "' . $list->name . '" · Bảng "' . $board->name . '")';
        self::notifyBoardMembers($actor, $board, $message);

        return $log;
    }

    public static function recordTask(User $actor, Task $task, string $action, string $description, array $properties = [], ?TaskList $taskList = null): self
    {
        if (! $taskList) {
            $task->loadMissing('taskList');
            $taskList = $task->taskList;
        }
        $taskList->loadMissing('board');
        $board = $taskList->board;

        $log = self::create([
            'workspace_id' => $board->workspace_id,
            'board_id' => $board->getKey(),
            'task_list_id' => $taskList->getKey(),
            'task_id' => $task->getKey(),
            'user_id' => $actor->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
        ]);

        $message = $actor->name . ': ' . $description . ' (Thẻ "' . $task->title . '" · Bảng "' . $board->name . '")';
        $linkTaskId = ($action === 'deleted' || $action === 'archived') ? null : $task->getKey();
        self::notifyBoardMembers($actor, $board, $message, $linkTaskId);

        return $log;
    }

    /**
     * Gửi thông báo vào icon chuông cho tất cả thành viên khác trong workspace có quyền xem bảng.
     */
    public static function notifyBoardMembers(
        User $actor,
        Board $board,
        string $message,
        ?int $taskId = null,
        array $excludeUserIds = [],
        bool $linkBoard = true,
    ): void {
        $board->loadMissing('workspace.members');
        $workspace = $board->workspace;
        if (! $workspace) {
            return;
        }

        $policy = new BoardPolicy();
        $excludeUserIds[] = (int) $actor->getKey();

        foreach ($workspace->members as $member) {
            $memberId = (int) $member->getKey();
            if (in_array($memberId, $excludeUserIds, true)) {
                continue;
            }

            $role = $member->pivot->role ?? null;
            if (! $policy->viewAs($board, $role, $memberId)) {
                continue;
            }

            $member->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'board_activity',
                'data' => [
                    'type' => 'board_activity',
                    'workspace_id' => $workspace->getKey(),
                    'board_id' => $linkBoard ? $board->getKey() : null,
                    'task_id' => $linkBoard ? $taskId : null,
                    'actor_id' => $actor->getKey(),
                    'actor_name' => $actor->name,
                    'message' => $message,
                ],
            ]);
        }
    }

    /** Tiện ích gửi thông báo chuông cho các thao tác bên trong thẻ (bình luận, tệp, nhãn, checklist...). */
    public static function notifyTaskMembers(User $actor, Task $task, string $message, array $excludeUserIds = []): void
    {
        $task->loadMissing('taskList.board');
        if (! $task->taskList || ! $task->taskList->board) {
            return;
        }

        self::notifyBoardMembers($actor, $task->taskList->board, $message, $task->getKey(), $excludeUserIds);
    }
}
