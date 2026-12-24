<?php

namespace App\Services;

use App\Models\Board;
use App\Models\TaskList;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nghiệp vụ CỘT (task list). Service không kiểm tra quyền (đã có TaskListPolicy/FormRequest); chỉ lo dữ liệu.
 *
 * Vòng đời một cột:
 *   hoạt động  --archive-->  lưu trữ (archived_at != null)
 *   hoạt động / lưu trữ  --delete-->  xóa mềm (deleted_at != null)
 *
 * Lưu trữ/xóa một cột KHÔNG lan xuống thẻ (thẻ vẫn nằm nguyên trong cột đó, giống quy ước của bảng):
 * truy vấn thẻ đi thẳng vào bảng tasks phải dùng Task::onLiveBoard() để bỏ qua thẻ của cột/bảng đã xóa.
 */
class TaskListService
{
    public function __construct(private readonly ActivityLogService $activityLogs)
    {
    }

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
    public function create(Board $board, string $name, ?int $wipLimit = null, User $actor): TaskList
    {
        return DB::transaction(function () use ($board, $name, $wipLimit, $actor) {
            // Khóa dòng bảng để hai request thêm cột cùng lúc không cấp trùng position
            // (SQLite bỏ qua khóa, MySQL/PostgreSQL có tác dụng).
            Board::whereKey($board->getKey())->lockForUpdate()->value('id');

            $list = TaskList::create([
                'board_id' => $board->getKey(),
                'name' => $name,
                'position' => $this->nextPosition($board),
                'wip_limit' => $wipLimit,
            ]);

            $this->activityLogs->taskList($actor, $list, 'created', 'Đã tạo cột.');

            return $list;
        });
    }

    public function rename(TaskList $list, string $name, ?int $wipLimit = null, User $actor): TaskList
    {
        $list->update([
            'name' => $name,
            'wip_limit' => $wipLimit,
        ]);
        return DB::transaction(function () use ($list, $name, $actor) {
            $list->fill(['name' => $name]);
            $changedFields = array_keys($list->getDirty());
            $list->save();

            if ($changedFields !== []) {
                $this->activityLogs->taskList($actor, $list, 'updated', 'Đã đổi tên cột.', [
                    'fields' => $changedFields,
                ]);
            }

            return $list;
        });
    }

    /** Lưu trữ: ẩn khỏi bảng (Board::activeTaskLists), hiện ở Board::archivedTaskLists(). */
    public function archive(TaskList $list, User $actor): TaskList
    {
        return DB::transaction(function () use ($list, $actor) {
            if (! $list->isArchived()) {
                $list->forceFill(['archived_at' => now()])->save();
                $this->activityLogs->taskList($actor, $list, 'archived', 'Đã lưu trữ cột.');
            }

            return $list;
        });
    }

    /** Khôi phục cột về cuối bảng đang hoạt động. */
    public function restore(TaskList $list, User $actor): TaskList
    {
        return DB::transaction(function () use ($list, $actor) {
            Board::query()->whereKey($list->board_id)->lockForUpdate()->value('id');

            $fresh = TaskList::query()->lockForUpdate()->find($list->getKey());
            $board = $fresh ? Board::query()->find($fresh->board_id) : null;

            if (! $fresh || ! $board) {
                throw new ModelNotFoundException();
            }

            if (! $fresh->isArchived()) {
                throw ValidationException::withMessages([
                    'list' => 'Cột này chưa được lưu trữ.',
                ]);
            }

            if ($board->isArchived()) {
                throw ValidationException::withMessages([
                    'list' => 'Hãy khôi phục bảng chứa cột trước.',
                ]);
            }

            $fresh->forceFill([
                'archived_at' => null,
                'position' => $this->nextPosition($board),
            ])->save();
            $this->activityLogs->taskList($actor, $fresh, 'restored', 'Đã khôi phục cột.');

            return $fresh;
        });
    }

    /** Xóa mềm một cột (SoftDeletes). */
    public function delete(TaskList $list, User $actor): void
    {
        DB::transaction(function () use ($list, $actor) {
            $list->delete();
            $this->activityLogs->taskList($actor, $list, 'deleted', 'Đã xóa cột.');
        });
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
