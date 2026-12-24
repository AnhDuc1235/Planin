<?php

namespace App\Services;

use App\Models\Board;
use App\Models\TaskList;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Nghiệp vụ CỘT (task list). Service không kiểm tra quyền (đã có TaskListPolicy/FormRequest); chỉ lo dữ liệu.
 *
 * Vòng đời một cột:
 *   hoạt động  --archive-->  lưu trữ (archived_at != null)
 *   hoạt động / lưu trữ  --delete-->  xóa mềm (deleted_at != null)
 *
 * Lưu trữ/xóa một cột KHÔNG lan xuống thẻ (thẻ vẫn nằm nguyên trong cột đó, giống quy ước của bảng):
 * truy vấn thẻ đi thẳng vào bảng tasks phải dùng Task::onLiveBoard() để bỏ qua thẻ của cột/bảng đã xóa.
 * Khôi phục cột đã lưu trữ làm ở bước 13.3.
 */
class TaskListService
{
    /** Sao chép cột đang hoạt động và các thẻ hoạt động trong cột. */
    public function duplicate(TaskList $list, User $creator): TaskList
    {
        return DB::transaction(function () use ($list, $creator) {
            $source = TaskList::query()->with(['activeTasks.labels', 'activeTasks.assignees'])->findOrFail($list->getKey());
            $board = Board::query()->findOrFail($source->board_id);
            Board::query()->whereKey($board->getKey())->lockForUpdate()->value('id');

            $copy = TaskList::create([
                'board_id' => $board->getKey(),
                'name' => $source->name . ' (bản sao)',
                'position' => $this->nextPosition($board),
                'wip_limit' => $source->wip_limit,
            ]);

            foreach ($source->activeTasks as $position => $task) {
                $copyTask = $copy->tasks()->create([
                    'user_id' => $creator->getKey(),
                    'title' => $task->title,
                    'description' => $task->description,
                    'priority' => $task->priority,
                    'start_date' => $task->start_date,
                    'due_date' => $task->due_date,
                    'cover' => $task->cover,
                    'position' => $position,
                ]);
                $copyTask->labels()->sync($task->labels->pluck('id')->all());
                $copyTask->assignees()->sync($task->assignees->pluck('id')->all());
            }

            return $copy;
        });
    }
    /**
     * Thêm cột vào CUỐI bảng. board_id và position do server gán, không nhận từ input.
     */
    public function create(Board $board, string $name, ?int $wipLimit = null): TaskList
    {
        return DB::transaction(function () use ($board, $name, $wipLimit) {
            // Khóa dòng bảng để hai request thêm cột cùng lúc không cấp trùng position
            // (SQLite bỏ qua khóa, MySQL/PostgreSQL có tác dụng).
            Board::whereKey($board->getKey())->lockForUpdate()->value('id');

            return TaskList::create([
                'board_id' => $board->getKey(),
                'name' => $name,
                'position' => $this->nextPosition($board),
                'wip_limit' => $wipLimit,
            ]);
        });
    }

    public function rename(TaskList $list, string $name, ?int $wipLimit = null): TaskList
    {
        $list->update([
            'name' => $name,
            'wip_limit' => $wipLimit,
        ]);

        return $list;
    }

    /** Lưu trữ: ẩn khỏi bảng (Board::activeTaskLists), hiện ở Board::archivedTaskLists(). */
    public function archive(TaskList $list): TaskList
    {
        if (! $list->isArchived()) {
            $list->forceFill(['archived_at' => now()])->save();
        }

        return $list;
    }

    /** Xóa mềm một cột (SoftDeletes). */
    public function delete(TaskList $list): void
    {
        $list->delete();
    }

    /**
     * position kế tiếp = lớn nhất hiện có + 1, tính cả cột đã lưu trữ và đã xóa mềm để không bao giờ
     * trùng với cột sẽ được khôi phục. Bảng chưa có cột nào => 0.
     *
     * Truy vấn đi qua TaskList::query() (không qua $board->taskLists()) vì quan hệ có orderBy('position'):
     * MAX() kèm ORDER BY làm MySQL ở chế độ ONLY_FULL_GROUP_BY báo lỗi.
     */
    private function nextPosition(Board $board): int
    {
        $max = TaskList::withTrashed()->where('board_id', $board->getKey())->max('position');

        return $max === null ? 0 : ((int) $max) + 1;
    }
}
