<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;

/**
 * Phân quyền Thẻ công việc (Task):
 *   - Xem thẻ: ai xem được bảng thì xem được thẻ (kể cả viewer).
 *   - Thêm/sửa/kéo thả/lưu trữ/xóa thẻ: phải có quyền editCards trên bảng (member trở lên).
 */
class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        $board = $this->getBoard($task->taskList);

        if ($board === null) {
            return false;
        }

        return $user->can('view', $board);
    }

    public function create(User $user, TaskList $list): bool
    {
        if ($list->isArchived()) {
            return false;
        }

        return $this->canEditBoard($user, $this->getBoard($list));
    }

    public function update(User $user, Task $task): bool
    {
        if ($task->isArchived()) {
            return false;
        }

        $list = $task->taskList;
        if ($list === null || $list->isArchived()) {
            return false;
        }

        return $this->canEditBoard($user, $this->getBoard($list));
    }

    public function archive(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function restore(User $user, Task $task): bool
    {
        if (! $task->isArchived()) {
            return false;
        }

        $list = $task->taskList;
        if ($list === null || $list->isArchived()) {
            return false;
        }

        $board = $this->getBoard($list);
        if ($board === null || $board->isArchived()) {
            return false;
        }

        return $user->can('editCards', $board);
    }

    public function addLabel(User $user, Task $task, Label $label): bool
    {
        if (! $this->update($user, $task)) {
            return false;
        }

        $board = $this->getBoard($task->taskList);
        if ($board === null) {
            return false;
        }

        // Nhãn phải thuộc cùng bảng với thẻ
        return (int) $label->board_id === (int) $board->getKey();
    }

    public function addAssignee(User $user, Task $task, User $assignee): bool
    {
        if (! $this->update($user, $task)) {
            return false;
        }

        $board = $this->getBoard($task->taskList);
        if ($board === null || $board->workspace === null) {
            return false;
        }

        $assigneeRole = $board->workspace->roleOf($assignee);
        $boardPolicy = new BoardPolicy();

        return $boardPolicy->assignableAs($board, $assigneeRole, (int) $assignee->getKey());
    }

    public function move(User $user, Task $task, TaskList $target): bool
    {
        if (! $this->update($user, $task)) {
            return false;
        }

        if ($target->isArchived()) {
            return false;
        }

        return $this->canEditBoard($user, $this->getBoard($target));
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->canEditBoard($user, $this->getBoard($task->taskList));
    }

    private function canEditBoard(User $user, ?Board $board): bool
    {
        if ($board === null) {
            return false;
        }

        return $user->can('editCards', $board);
    }

    private function getBoard(?TaskList $list): ?Board
    {
        if ($list === null) {
            return null;
        }

        return $list->board;
    }
}
