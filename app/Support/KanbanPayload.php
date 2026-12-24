<?php

namespace App\Support;

use App\Models\Label;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;

/**
 * Cấu trúc JSON của cột/thẻ trên trang kanban. MỘT nơi duy nhất định nghĩa hình dạng dữ liệu, dùng cho
 * cả lúc dựng trang (BoardService::kanbanProps) lẫn phản hồi của các thao tác nền (TaskListController...),
 * để Vue thay trực tiếp dữ liệu mà không phải ghép/đoán trường.
 *
 * Chỉ đưa vào các trường để HIỂN THỊ: KHÔNG có email người dùng, và mô tả thẻ chỉ có ở taskDetail()
 * (không có trong dữ liệu cả bảng), vì bảng 'public' xem được bởi mọi người đã đăng nhập. Ngày giờ là chuỗi ISO 8601 (kèm múi giờ).
 */
final class KanbanPayload
{
    /** Cột KHÔNG kèm thẻ: dùng cho phản hồi tạo/đổi tên (Vue giữ nguyên danh sách thẻ đang có). */
    public static function listSummary(TaskList $list): array
    {
        return [
            'id' => $list->getKey(),
            'name' => $list->name,
            'position' => $list->position,
            'wip_limit' => $list->wip_limit,
        ];
    }

    /**
     * Cột kèm các thẻ đang hoạt động. Phải eager load 'activeTasks' (cùng labels, assignees, đếm
     * comments/attachments) trước khi gọi: xem BoardService::loadKanban().
     */
    public static function list(TaskList $list): array
    {
        return self::listSummary($list) + [
            'tasks' => $list->activeTasks
                ->map(fn (Task $task) => self::task($task))
                ->values()
                ->all(),
        ];
    }

    /**
     * Chi tiết thẻ cho modal: cấu trúc thẻ trên bảng + mô tả + cột chứa thẻ. Mô tả có thể dài nên KHÔNG đưa
     * vào dữ liệu cả bảng; Vue chỉ lấy khi mở thẻ. Phải nạp sẵn quan hệ taskList (xem TaskService::forPayload).
     */
    public static function taskDetail(Task $task): array
    {
        return self::task($task) + [
            'description' => $task->description,
            'list' => [
                'id' => $task->taskList->getKey(),
                'name' => $task->taskList->name,
            ],
        ];
    }

    /** Nhãn: dùng cho danh sách nhãn của bảng, nhãn trên thẻ và phản hồi tạo/sửa nhãn. */
    public static function label(Label $label): array
    {
        return [
            'id' => $label->getKey(),
            'name' => $label->name,
            'color' => $label->color,
        ];
    }

    /**
     * Người dùng (người được giao, thành viên có thể chọn): CHỈ id, tên, chữ viết tắt, ảnh. Không có email
     * hay vai trò, vì bảng 'public' xem được bởi mọi người đã đăng nhập.
     */
    public static function user(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'initials' => $user->initials,
            'avatar_url' => $user->avatar_url,
        ];
    }

    public static function task(Task $task): array
    {
        return [
            'id' => $task->getKey(),
            'title' => $task->title,
            'position' => $task->position,
            'due_date' => $task->due_date?->toIso8601String(),
            'completed_at' => $task->completed_at?->toIso8601String(),
            'labels' => $task->labels
                ->map(fn (Label $label) => self::label($label))
                ->values()
                ->all(),
            'assignees' => $task->assignees
                ->map(fn (User $user) => self::user($user))
                ->values()
                ->all(),
            'comments_count' => (int) $task->comments_count,
            'attachments_count' => (int) $task->attachments_count,
            'checklists_count' => (int) $task->checklists_count,
            'checklist_items_count' => (int) $task->checklist_items_count,
            'completed_checklist_items_count' => (int) $task->completed_checklist_items_count,
        ];
    }
}
