<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\TaskList;
use App\Models\User;

/**
 * Phân quyền Cột công việc (TaskList):
 * Mọi thao tác trên cột đều yêu cầu quyền editCards trên bảng (member trở lên, bảng chưa lưu trữ).
 */
class TaskListPolicy
{
    public function create(User $user, Board $board): bool
    {
        return $user->can('editCards', $board);
    }

    public function update(User $user, TaskList $list): bool
    {
        if ($list->isArchived()) {
            return false;
        }

        return $this->canEditBoard($user, $list);
    }

    public function archive(User $user, TaskList $list): bool
    {
        if ($list->isArchived()) {
            return false;
        }

        return $this->canEditBoard($user, $list);
    }

    public function restore(User $user, TaskList $list): bool
    {
        if (! $list->isArchived()) {
            return false;
        }

        $board = $list->board;
        if ($board === null || $board->isArchived()) {
            return false;
        }

        return $user->can('editCards', $board);
    }

    public function delete(User $user, TaskList $list): bool
    {
        return $this->canEditBoard($user, $list);
    }

    private function canEditBoard(User $user, TaskList $list): bool
    {
        $board = $list->board;

        if ($board === null) {
            return false;
        }

        return $user->can('editCards', $board);
    }
}
