<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;

/**
 * Quyền thao tác THẺ. Mọi quyền SỬA đều dựa vào BoardPolicy::editCards (member trở lên, xem được bảng,
 * bảng chưa lưu trữ) nên viewer, khách xem bảng public và người ngoài workspace đều bị từ chối.
 *
 *   view    : mở chi tiết thẻ - ai xem được bảng (viewer và khách xem bảng public cũng xem được, chỉ đọc)
 *   create  : thêm thẻ vào cột    (gọi can('create', [Task::class, $list])) - cột phải còn hoạt động
 *   update  : sửa thẻ             - thẻ và cột chứa nó phải còn hoạt động
 *   archive : lưu trữ thẻ         - như update
 *   restore : khôi phục thẻ đã lưu trữ khi cột và bảng còn hoạt động
 *   addLabel    : gán nhãn $label cho thẻ (gọi can('addLabel', [$task, $label])) - sửa được thẻ VÀ nhãn thuộc
 *                 CÙNG BẢNG với thẻ (chặn gán nhãn của bảng khác).
 *   addAssignee : giao thẻ cho $assignee (can('addAssignee', [$task, $assignee])) - sửa được thẻ VÀ $assignee là
 *                 thành viên workspace xem được bảng (BoardPolicy::assignableAs).
 *                 Gỡ nhãn/gỡ người chỉ cần quyền update (để gỡ được cả dữ liệu cũ không còn hợp lệ).
 *   move    : kéo thẻ sang cột $target (gọi can('move', [$task, $target])) - phải sửa được thẻ VÀ sửa được bảng
 *             của cột đích (TaskPolicy@update chỉ kiểm tra cột hiện tại của thẻ), cột đích chưa lưu trữ.
 *             Việc cột đích cùng bảng với thẻ do ReorderService kiểm tra (422).
 *   delete  : xóa thẻ             - cả thẻ đang hoạt động lẫn đã lưu trữ (xóa từ trang lưu trữ, bước 13.3)
 *
 * Thẻ/cột/bảng đã xóa mềm không còn tồn tại với route binding (404); nếu cột hoặc bảng bị xóa sau khi
 * nạp thì quan hệ trả null => từ chối.
 */
class TaskPolicy
{
    public function __construct(private readonly BoardPolicy $boardPolicy)
    {
    }

    public function view(User $user, Task $task): bool
    {
        $board = $this->board($task->taskList);

        return $board !== null && $user->can('view', $board);
    }

    public function create(User $user, TaskList $list): bool
    {
        return ! $list->isArchived() && $this->editCards($user, $this->board($list));
    }

    public function update(User $user, Task $task): bool
    {
        return ! $task->isArchived() && $this->editable($user, $task);
    }

    public function archive(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function restore(User $user, Task $task): bool
    {
        $list = $task->taskList;
        $board = $this->board($list);

        return $task->isArchived()
            && $list !== null
            && ! $list->isArchived()
            && $board !== null
            && ! $board->isArchived()
            && $user->can('editCards', $board);
    }

    public function addLabel(User $user, Task $task, Label $label): bool
    {
        $board = $this->board($task->taskList);

        return $this->update($user, $task)
            && $board !== null
            && (int) $label->board_id === (int) $board->getKey();
    }

    public function addAssignee(User $user, Task $task, User $assignee): bool
    {
        $board = $this->board($task->taskList);

        if (! $this->update($user, $task) || $board === null) {
            return false;
        }

        return $this->boardPolicy->assignableAs(
            $board,
            $board->workspace?->roleOf($assignee),
            (int) $assignee->getKey(),
        );
    }

    public function move(User $user, Task $task, TaskList $target): bool
    {
        return $this->update($user, $task)
            && ! $target->isArchived()
            && $this->editCards($user, $this->board($target));
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->editCards($user, $this->board($task->taskList));
    }

    /** Thẻ nằm trong cột còn hoạt động và người dùng sửa được bảng. */
    private function editable(User $user, Task $task): bool
    {
        $list = $task->taskList;

        return $list !== null
            && ! $list->isArchived()
            && $this->editCards($user, $this->board($list));
    }

    private function editCards(User $user, ?Board $board): bool
    {
        return $board !== null && $user->can('editCards', $board);
    }

    private function board(?TaskList $list): ?Board
    {
        return $list?->board;
    }
}
