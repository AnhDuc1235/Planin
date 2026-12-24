<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Board;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use App\Models\Workspace;
use LogicException;

class ActivityLogService
{
    public function board(User $actor, Board $board, string $action, string $description, array $properties = []): ActivityLog
    {
        return $this->create(
            $actor,
            (int) $board->workspace_id,
            $action,
            $description,
            boardId: (int) $board->getKey(),
            properties: $properties,
        );
    }

    public function taskList(
        User $actor,
        TaskList $list,
        string $action,
        string $description,
        array $properties = [],
    ): ActivityLog {
        $list->loadMissing('board');
        $board = $list->board;

        if (! $board instanceof Board) {
            throw new LogicException('Cannot log activity for a task list without its board.');
        }

        return $this->create(
            $actor,
            (int) $board->workspace_id,
            $action,
            $description,
            boardId: (int) $board->getKey(),
            taskListId: (int) $list->getKey(),
            properties: $properties,
        );
    }

    public function task(
        User $actor,
        Task $task,
        string $action,
        string $description,
        array $properties = [],
        ?TaskList $taskList = null,
    ): ActivityLog {
        if ($taskList === null) {
            $task->loadMissing('taskList');
            $taskList = $task->taskList;
        }

        if (! $taskList instanceof TaskList) {
            throw new LogicException('Cannot log activity for a task without its task list.');
        }

        $taskList->loadMissing('board');
        $board = $taskList->board;

        if (! $board instanceof Board) {
            throw new LogicException('Cannot log activity for a task without its board.');
        }

        return $this->create(
            $actor,
            (int) $board->workspace_id,
            $action,
            $description,
            boardId: (int) $board->getKey(),
            taskListId: (int) $taskList->getKey(),
            taskId: (int) $task->getKey(),
            properties: $properties,
        );
    }

    public function workspace(
        User $actor,
        Workspace $workspace,
        string $action,
        string $description,
        array $properties = [],
    ): ActivityLog {
        return $this->create(
            $actor,
            (int) $workspace->getKey(),
            $action,
            $description,
            properties: $properties,
        );
    }

    private function create(
        User $actor,
        int $workspaceId,
        string $action,
        string $description,
        ?int $boardId = null,
        ?int $taskListId = null,
        ?int $taskId = null,
        array $properties = [],
    ): ActivityLog {
        return ActivityLog::create([
            'workspace_id' => $workspaceId,
            'board_id' => $boardId,
            'task_list_id' => $taskListId,
            'task_id' => $taskId,
            'user_id' => $actor->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
        ]);
    }
}
