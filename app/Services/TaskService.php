<?php

namespace App\Services;

use App\Models\Board;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\ValidationException;

/**
 * Nghiệp vụ THẺ (task). Service không kiểm tra quyền (đã có TaskPolicy/FormRequest); chỉ lo dữ liệu.
 *
 * Vòng đời một thẻ:
 *   hoạt động  --archive-->  lưu trữ (archived_at != null)
 *   hoạt động / lưu trữ  --delete-->  xóa mềm (deleted_at != null)
 * Hoàn thành là trạng thái RIÊNG (completed_at), không liên quan lưu trữ.
 */
class TaskService
{
    public function __construct(private readonly ActivityLogService $activityLogs)
    {
    }

    /** Sao chép thẻ sang cuối cùng cột, giữ tiêu đề và các trường nội dung cơ bản. */
    public function duplicate(Task $task, User $creator): Task
    {
        return DB::transaction(function () use ($task, $creator) {
            $source = Task::query()->with(['labels', 'assignees'])->findOrFail($task->getKey());
            $list = TaskList::query()->findOrFail($source->task_list_id);
            Board::query()->whereKey($list->board_id)->lockForUpdate()->value('id');

            if ($list->wip_limit !== null) {
                $activeCount = Task::query()->where('task_list_id', $list->getKey())->whereNull('archived_at')->count();
                if ($activeCount >= $list->wip_limit) {
                    throw ValidationException::withMessages([
                        'title' => 'Cột đã đạt giới hạn WIP (' . $list->wip_limit . ' thẻ).',
                    ]);
                }
            }

            $copy = Task::create([
                'task_list_id' => $list->getKey(),
                'user_id' => $creator->getKey(),
                'title' => $source->title . ' (bản sao)',
                'description' => $source->description,
                'priority' => $source->priority,
                'start_date' => $source->start_date,
                'due_date' => $source->due_date,
                'cover' => $source->cover,
                'position' => $this->nextPosition($list),
            ]);
            $copy->labels()->sync($source->labels->pluck('id')->all());
            $copy->assignees()->sync($source->assignees->pluck('id')->all());

            return $copy;
        });
    }
    /**
     * Thêm thẻ vào CUỐI cột. task_list_id, user_id (người tạo) và position do server gán, không nhận từ input.
     * Các trường còn lại lấy mặc định của DB (độ ưu tiên 'medium', chưa hoàn thành, không hạn chót).
     */
    public function create(TaskList $list, User $creator, string $title): Task
    {
        return DB::transaction(function () use ($list, $creator, $title) {
            Board::query()->whereKey($list->board_id)->lockForUpdate()->value('id');

        if ($list->wip_limit !== null) {
            $activeCount = Task::query()
                ->where('task_list_id', $list->getKey())
                ->whereNull('archived_at')
                ->count();

            if ($activeCount >= $list->wip_limit) {
                throw ValidationException::withMessages([
                    'title' => 'Cột đã đạt giới hạn WIP (' . $list->wip_limit . ' thẻ).',
                ]);
            }
        }

            $task = Task::create([
                'task_list_id' => $list->getKey(),
                'user_id' => $creator->getKey(),
                'title' => $title,
                'position' => $this->nextPosition($list),
            ]);

            $this->activityLogs->task($creator, $task, 'created', 'Đã tạo thẻ.', taskList: $list);

            return $task;
        });
    }

    /**
     * Sửa thẻ. CHỈ áp dụng các khóa có mặt trong $data (khóa vắng = giữ nguyên):
     *   title (string), description (?string), due_date (?string 'Y-m-d\TH:i', null = bỏ hạn chót),
     *   completed (bool; true = đặt completed_at nếu chưa có, false = bỏ).
     *
     * due_date được hiểu theo múi giờ của ứng dụng (config app.timezone), không chuyển đổi múi giờ.
     *
     * @param  array{title?: string, description?: ?string, due_date?: ?string, completed?: bool}  $data  (đã validate)
     */
    public function update(Task $task, array $data, User $actor): Task
    {
        return DB::transaction(function () use ($task, $data, $actor) {
            $wasCompleted = $task->completed_at !== null;

            if (array_key_exists('title', $data)) {
                $task->title = $data['title'];
            }

            if (array_key_exists('description', $data)) {
                $description = $data['description'];
                // Mô tả chỉ có khoảng trắng coi như không có mô tả.
                $task->description = ($description === null || trim($description) === '') ? null : $description;
            }

            if (array_key_exists('due_date', $data)) {
                $task->due_date = $data['due_date']; // cast datetime tự parse chuỗi; null = xóa hạn chót
            }

            if (array_key_exists('completed', $data)) {
                $this->applyCompleted($task, (bool) $data['completed']);
            }

            $changedFields = array_keys($task->getDirty());
            if ($changedFields === []) {
                return $task;
            }

            $task->save();
            $completed = ! $wasCompleted && $task->completed_at !== null;
            $this->activityLogs->task(
                $actor,
                $task,
                $completed ? 'completed' : 'updated',
                $completed ? 'Đã hoàn thành thẻ.' : 'Đã cập nhật thông tin thẻ.',
                ['fields' => $changedFields],
            );

            return $task;
        });
    }

    /** Lưu trữ: ẩn khỏi cột (Task::activeTasks), hiện ở TaskList::archivedTasks(). */
    public function archive(Task $task, User $actor): Task
    {
        return DB::transaction(function () use ($task, $actor) {
            if (! $task->isArchived()) {
                $task->forceFill(['archived_at' => now()])->save();
                $this->activityLogs->task($actor, $task, 'archived', 'Đã lưu trữ thẻ.');
            }

            return $task;
        });
    }

    /** Khôi phục thẻ về cuối cột đang hoạt động. */
    public function restore(Task $task, User $actor): Task
    {
        return DB::transaction(function () use ($task, $actor) {
            $listId = (int) $task->task_list_id;
            $boardId = (int) TaskList::query()->whereKey($listId)->value('board_id');
            Board::query()->whereKey($boardId)->lockForUpdate()->value('id');

            $fresh = Task::query()->lockForUpdate()->find($task->getKey());
            $list = $fresh ? TaskList::query()->lockForUpdate()->find($fresh->task_list_id) : null;
            $board = $list ? Board::query()->find($list->board_id) : null;

            if (! $fresh || ! $list || ! $board) {
                throw new ModelNotFoundException();
            }

            if (! $fresh->isArchived()) {
                throw ValidationException::withMessages([
                    'task' => 'Thẻ này chưa được lưu trữ.',
                ]);
            }

            if ($list->isArchived() || $board->isArchived()) {
                throw ValidationException::withMessages([
                    'task' => 'Hãy khôi phục bảng và cột chứa thẻ trước.',
                ]);
            }

            $fresh->forceFill([
                'archived_at' => null,
                'position' => $this->nextPosition($list),
            ])->save();
            $this->activityLogs->task($actor, $fresh, 'restored', 'Đã khôi phục thẻ.', taskList: $list);

            return $fresh;
        });
    }

    /** Xóa mềm một thẻ (SoftDeletes). */
    public function delete(Task $task, User $actor): void
    {
        DB::transaction(function () use ($task, $actor) {
            $task->delete();
            $this->activityLogs->task($actor, $task, 'deleted', 'Đã xóa thẻ.');
        });
    }

    /**
     * Nạp đủ quan hệ để dựng JSON bằng KanbanPayload (nhãn, người được giao, các bộ đếm, cột chứa thẻ).
     * Gọi trước KanbanPayload::task()/taskDetail() khi trả một thẻ lẻ (không đi qua BoardService::loadKanban).
     */
    public function forPayload(Task $task): Task
    {
        return $task->loadMissing('taskList')
            ->load(['labels', 'assignees'])
            ->loadCount([
                'comments',
                'attachments',
                'checklists',
                'checklistItems',
                'checklistItems as completed_checklist_items_count' => fn ($items) => $items
                    ->where('checklist_items.is_completed', true),
            ]);
    }

    private function applyCompleted(Task $task, bool $completed): void
    {
        if ($completed) {
            $task->completed_at ??= now(); // đã hoàn thành rồi thì giữ nguyên thời điểm cũ
        } else {
            $task->completed_at = null;
        }
    }

    /**
     * position kế tiếp = lớn nhất hiện có + 1, tính cả thẻ đã lưu trữ và đã xóa mềm để không bao giờ
     * trùng với thẻ sẽ được khôi phục. Cột chưa có thẻ nào => 0.
     * Truy vấn đi qua Task::query() (không qua $list->tasks()) vì quan hệ có orderBy('position'):
     * MAX() kèm ORDER BY làm MySQL ở chế độ ONLY_FULL_GROUP_BY báo lỗi.
     */
    private function nextPosition(TaskList $list): int
    {
        $max = Task::withTrashed()->where('task_list_id', $list->getKey())->max('position');

        return $max === null ? 0 : ((int) $max) + 1;
    }
}
