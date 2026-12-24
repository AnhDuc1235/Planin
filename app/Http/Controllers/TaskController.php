<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý Thẻ công việc (Task): tạo, sửa, kéo thả, lưu trữ, khôi phục, sao chép, xóa.
 */
class TaskController extends Controller
{
    public function store(Request $request, TaskList $list): RedirectResponse
    {
        $this->authorize('create', [Task::class, $list]);

        if (is_string($request->input('title'))) {
            $request->merge(['title' => trim($request->input('title'))]);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề thẻ.',
            'title.max' => 'Tiêu đề thẻ không được vượt quá :max ký tự.',
        ]);

        $this->checkWipLimit($list, 'title');

        DB::transaction(function () use ($list, $data, $request) {
            $task = Task::create([
                'task_list_id' => $list->getKey(),
                'user_id' => $request->user()->getKey(),
                'title' => $data['title'],
                'position' => $this->nextPosition($list),
            ]);

            ActivityLog::recordTask($request->user(), $task, 'created', 'Đã tạo thẻ.', taskList: $list);
        });

        return redirect()->route('boards.show', $list->board_id)->with('success', 'Đã thêm thẻ mới.');
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        if (is_string($request->input('title'))) {
            $request->merge(['title' => trim($request->input('title'))]);
        }

        // Nếu form gửi tách ngày (due_date_day) + giờ (due_date_time) thì ghép lại thành due_date
        if ($request->has('due_date_day')) {
            $day = trim((string) $request->input('due_date_day'));
            $time = trim((string) $request->input('due_date_time'));
            if (preg_match('/^\d:\d{2}$/', $time)) {
                $time = '0' . $time;
            }
            if ($day === '') {
                $request->merge(['due_date' => null]);
            } else {
                $request->merge(['due_date' => $day . 'T' . ($time !== '' ? $time : '23:59')]);
            }
        }

        $priorities = array_keys(config('planin.enums.task_priority', []));

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'priority' => ['sometimes', 'required', Rule::in($priorities)],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d\TH:i'],
            'completed' => ['sometimes', 'boolean'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề thẻ.',
            'title.max' => 'Tiêu đề thẻ không được vượt quá :max ký tự.',
            'priority.in' => 'Độ ưu tiên không hợp lệ.',
            'due_date.date_format' => 'Hạn chót không hợp lệ (giờ nhập dạng HH:MM, ví dụ 14:30).',
        ]);

        DB::transaction(function () use ($task, $data, $request) {
            $wasCompleted = $task->completed_at !== null;

            if (array_key_exists('title', $data)) {
                $task->title = $data['title'];
            }
            if (array_key_exists('description', $data)) {
                $desc = $data['description'];
                $task->description = ($desc === null || trim($desc) === '') ? null : $desc;
            }
            if (array_key_exists('priority', $data)) {
                $task->priority = $data['priority'];
            }
            if (array_key_exists('due_date', $data)) {
                $task->due_date = $data['due_date'];
            }
            if (array_key_exists('completed', $data)) {
                $task->completed_at = $data['completed'] ? ($task->completed_at ?? now()) : null;
            }

            $changed = array_keys($task->getDirty());
            if ($changed === []) {
                return;
            }

            $task->save();
            $justCompleted = ! $wasCompleted && $task->completed_at !== null;

            ActivityLog::recordTask(
                $request->user(),
                $task,
                $justCompleted ? 'completed' : 'updated',
                $justCompleted ? 'Đã hoàn thành thẻ.' : 'Đã cập nhật thông tin thẻ.',
                ['fields' => $changed],
            );
        });

        $task->loadMissing('taskList');
        $params = ['board' => $task->taskList->board_id, 'task' => $task->getKey()];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params)
            ->with('success', 'Đã lưu thông tin thẻ.');
    }

    /** Lưu vị trí mới sau khi kéo thả thẻ trong cột hoặc sang cột khác (SortableJS gọi bằng PATCH). */
    public function move(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'to_list_id' => ['required', 'integer', Rule::exists('task_lists', 'id')->whereNull('deleted_at')],
            'position' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'to_list_id.required' => 'Vui lòng chọn cột đích.',
            'to_list_id.exists' => 'Cột đích không tồn tại hoặc đã bị xóa.',
            'position.required' => 'Thiếu vị trí đích.',
        ]);

        $dest = TaskList::findOrFail((int) $data['to_list_id']);
        $this->authorize('move', [$task, $dest]);

        $source = $task->taskList;
        $board = $dest->board;

        if (! $source || ! $board || (int) $source->board_id !== (int) $dest->board_id) {
            throw ValidationException::withMessages(['to_list_id' => 'Không thể chuyển thẻ sang một bảng khác.']);
        }
        if ($board->isArchived()) {
            throw ValidationException::withMessages(['to_list_id' => 'Bảng đã được lưu trữ, không thể sắp xếp thẻ.']);
        }
        if ($task->isArchived()) {
            throw ValidationException::withMessages(['to_list_id' => 'Thẻ đã được lưu trữ, không thể di chuyển.']);
        }
        if ($source->isArchived() || $dest->isArchived()) {
            throw ValidationException::withMessages(['to_list_id' => 'Cột đã được lưu trữ, không thể di chuyển thẻ.']);
        }

        $sourceId = (int) $source->getKey();
        $destId = (int) $dest->getKey();
        $taskId = (int) $task->getKey();
        $oldPosition = (int) $task->position;
        $newIndex = (int) $data['position'];

        if ($sourceId !== $destId) {
            $this->checkWipLimit($dest, 'to_list_id', 'Cột đích đã đạt giới hạn WIP (' . $dest->wip_limit . ' thẻ).');
        }

        $result = DB::transaction(function () use ($task, $taskId, $source, $dest, $sourceId, $destId, $oldPosition, $newIndex, $request) {
            $destOrder = $this->buildOrder($destId, $taskId, $newIndex);
            $this->applyOrder($destOrder, $destId);
            $positions = array_flip($destOrder);

            if ($sourceId !== $destId) {
                $sourceOrder = Task::where('task_list_id', $sourceId)
                    ->where('id', '!=', $taskId)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $this->applyOrder($sourceOrder, $sourceId);
                $positions += array_flip($sourceOrder);

                $newPos = array_search($taskId, $destOrder, true);
                ActivityLog::recordTask(
                    $request->user(),
                    $task,
                    'moved',
                    'Đã chuyển thẻ từ cột "' . $source->name . '" sang cột "' . $dest->name . '".',
                    [
                        'from_task_list_id' => $sourceId,
                        'to_task_list_id' => $destId,
                        'from_position' => $oldPosition,
                        'to_position' => $newPos,
                    ],
                    $dest,
                );
            }

            return ['list_id' => $destId, 'positions' => $positions];
        });

        return response()->json($result);
    }

    public function archive(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('archive', $task);

        $boardId = $task->taskList->board_id;

        DB::transaction(function () use ($task, $request) {
            if (! $task->isArchived()) {
                $task->forceFill(['archived_at' => now()])->save();
                ActivityLog::recordTask($request->user(), $task, 'archived', 'Đã lưu trữ thẻ.');
            }
        });

        return redirect()->route('boards.show', $boardId)->with('success', 'Đã lưu trữ thẻ.');
    }

    public function restore(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('restore', $task);

        $list = $task->taskList;
        $board = $list ? $list->board : null;

        if (! $task->isArchived()) {
            throw ValidationException::withMessages(['task' => 'Thẻ này chưa được lưu trữ.']);
        }
        if (! $list || ! $board || $list->isArchived() || $board->isArchived()) {
            throw ValidationException::withMessages(['task' => 'Hãy khôi phục bảng và cột chứa thẻ trước.']);
        }

        DB::transaction(function () use ($task, $list, $request) {
            $task->forceFill([
                'archived_at' => null,
                'position' => $this->nextPosition($list),
            ])->save();

            ActivityLog::recordTask($request->user(), $task, 'restored', 'Đã khôi phục thẻ.', taskList: $list);
        });

        return redirect()->route('boards.archived-items', $list->board_id)
            ->with('success', 'Đã khôi phục thẻ.');
    }

    public function duplicate(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $list = $task->taskList;
        $this->checkWipLimit($list, 'title');

        $copy = DB::transaction(function () use ($task, $list, $request) {
            $task->load(['labels', 'assignees']);

            $copy = Task::create([
                'task_list_id' => $list->getKey(),
                'user_id' => $request->user()->getKey(),
                'title' => $task->title . ' (bản sao)',
                'description' => $task->description,
                'priority' => $task->priority,
                'start_date' => $task->start_date,
                'due_date' => $task->due_date,
                'cover' => $task->cover,
                'position' => $this->nextPosition($list),
            ]);
            $copy->labels()->sync($task->labels->pluck('id')->all());
            $copy->assignees()->sync($task->assignees->pluck('id')->all());

            return $copy;
        });

        return redirect()->route('boards.show', ['board' => $list->board_id, 'task' => $copy->getKey()])
            ->with('success', 'Đã sao chép thẻ.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $boardId = $task->taskList->board_id;

        DB::transaction(function () use ($task, $request) {
            $task->delete();
            ActivityLog::recordTask($request->user(), $task, 'deleted', 'Đã xóa thẻ.');
        });

        return redirect()->route('boards.show', $boardId)->with('success', 'Đã xóa thẻ.');
    }

    private function checkWipLimit(TaskList $list, string $field, ?string $message = null): void
    {
        if ($list->wip_limit === null) {
            return;
        }

        $activeCount = Task::where('task_list_id', $list->getKey())->whereNull('archived_at')->count();
        if ($activeCount >= $list->wip_limit) {
            throw ValidationException::withMessages([
                $field => $message ?? ('Cột đã đạt giới hạn WIP (' . $list->wip_limit . ' thẻ).'),
            ]);
        }
    }

    private function buildOrder(int $listId, int $movingId, int $newIndex): array
    {
        $others = Task::where('task_list_id', $listId)
            ->where('id', '!=', $movingId)
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'archived_at']);

        $order = [];
        $visible = 0;
        $inserted = false;

        foreach ($others as $item) {
            if (! $inserted && ! $item->isArchived() && $visible === $newIndex) {
                $order[] = $movingId;
                $inserted = true;
            }
            $order[] = (int) $item->getKey();
            if (! $item->isArchived()) {
                $visible++;
            }
        }
        if (! $inserted) {
            $order[] = $movingId;
        }

        return $order;
    }

    private function applyOrder(array $order, int $listId): void
    {
        foreach ($order as $pos => $id) {
            Task::whereKey($id)->update([
                'position' => $pos,
                'task_list_id' => $listId,
            ]);
        }
    }

    private function nextPosition(TaskList $list): int
    {
        $max = Task::withTrashed()->where('task_list_id', $list->getKey())->max('position');

        return $max === null ? 0 : (int) $max + 1;
    }
}
