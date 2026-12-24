<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Board;
use App\Models\TaskList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý Cột công việc (TaskList): tạo, đổi tên / WIP, kéo thả vị trí, lưu trữ, khôi phục, sao chép, xóa.
 */
class TaskListController extends Controller
{
    public function store(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('create', [TaskList::class, $board]);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'wip_limit' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
        ], [
            'name.required' => 'Vui lòng nhập tên cột.',
            'name.max' => 'Tên cột không được vượt quá :max ký tự.',
            'wip_limit.integer' => 'Giới hạn WIP không hợp lệ.',
            'wip_limit.min' => 'Giới hạn WIP phải lớn hơn hoặc bằng 1.',
        ]);

        DB::transaction(function () use ($board, $data, $request) {
            $list = TaskList::create([
                'board_id' => $board->getKey(),
                'name' => $data['name'],
                'position' => $this->nextPosition($board),
                'wip_limit' => $data['wip_limit'] ?? null,
            ]);

            ActivityLog::recordTaskList($request->user(), $list, 'created', 'Đã tạo cột.');
        });

        return redirect()->route('boards.show', $board)->with('success', 'Đã thêm cột mới.');
    }

    public function update(Request $request, TaskList $list): RedirectResponse
    {
        $this->authorize('update', $list);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'wip_limit' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
        ], [
            'name.required' => 'Vui lòng nhập tên cột.',
            'name.max' => 'Tên cột không được vượt quá :max ký tự.',
            'wip_limit.integer' => 'Giới hạn WIP không hợp lệ.',
            'wip_limit.min' => 'Giới hạn WIP phải lớn hơn hoặc bằng 1.',
        ]);

        $wipLimit = array_key_exists('wip_limit', $data) ? $data['wip_limit'] : $list->wip_limit;

        DB::transaction(function () use ($list, $data, $wipLimit, $request) {
            $list->fill([
                'name' => $data['name'],
                'wip_limit' => $wipLimit,
            ]);

            $changed = array_keys($list->getDirty());
            $list->save();

            if ($changed !== []) {
                ActivityLog::recordTaskList($request->user(), $list, 'updated', 'Đã cập nhật cột.', ['fields' => $changed]);
            }
        });

        return redirect()->route('boards.show', $list->board_id)->with('success', 'Đã cập nhật cột.');
    }

    /** Lưu vị trí mới sau khi kéo thả cột (SortableJS gọi bằng PATCH). */
    public function move(Request $request, TaskList $list): JsonResponse
    {
        $this->authorize('update', $list);

        $data = $request->validate([
            'position' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'position.required' => 'Thiếu vị trí đích.',
            'position.integer' => 'Vị trí đích không hợp lệ.',
        ]);

        $board = $list->board;
        if (! $board || $board->isArchived()) {
            throw ValidationException::withMessages(['position' => 'Bảng đã được lưu trữ, không thể sắp xếp cột.']);
        }
        if ($list->isArchived()) {
            throw ValidationException::withMessages(['position' => 'Cột đã được lưu trữ, không thể di chuyển.']);
        }

        $newIndex = (int) $data['position'];
        $oldPosition = (int) $list->position;

        $positions = DB::transaction(function () use ($list, $newIndex, $oldPosition, $request) {
            $others = TaskList::where('board_id', $list->board_id)
                ->where('id', '!=', $list->getKey())
                ->orderBy('position')
                ->orderBy('id')
                ->get(['id', 'archived_at']);

            // Chèn cột đang kéo vào đúng vị trí hiển thị
            $order = [];
            $visible = 0;
            $inserted = false;

            foreach ($others as $item) {
                if (! $inserted && ! $item->isArchived() && $visible === $newIndex) {
                    $order[] = (int) $list->getKey();
                    $inserted = true;
                }
                $order[] = (int) $item->getKey();
                if (! $item->isArchived()) {
                    $visible++;
                }
            }
            if (! $inserted) {
                $order[] = (int) $list->getKey();
            }

            foreach ($order as $pos => $id) {
                TaskList::whereKey($id)->update(['position' => $pos]);
            }

            $finalPos = array_search((int) $list->getKey(), $order, true);
            if ($oldPosition !== $finalPos) {
                ActivityLog::recordTaskList($request->user(), $list, 'moved', 'Đã di chuyển cột.', [
                    'from_position' => $oldPosition,
                    'to_position' => $finalPos,
                ]);
            }

            return array_flip($order);
        });

        return response()->json(['positions' => $positions]);
    }

    public function archive(Request $request, TaskList $list): RedirectResponse
    {
        $this->authorize('archive', $list);

        DB::transaction(function () use ($list, $request) {
            if (! $list->isArchived()) {
                $list->forceFill(['archived_at' => now()])->save();
                ActivityLog::recordTaskList($request->user(), $list, 'archived', 'Đã lưu trữ cột.');
            }
        });

        return redirect()->route('boards.show', $list->board_id)->with('success', 'Đã lưu trữ cột.');
    }

    public function restore(Request $request, TaskList $list): RedirectResponse
    {
        $this->authorize('restore', $list);

        $board = $list->board;
        if (! $list->isArchived()) {
            throw ValidationException::withMessages(['list' => 'Cột này chưa được lưu trữ.']);
        }
        if (! $board || $board->isArchived()) {
            throw ValidationException::withMessages(['list' => 'Hãy khôi phục bảng chứa cột trước.']);
        }

        DB::transaction(function () use ($list, $board, $request) {
            $list->forceFill([
                'archived_at' => null,
                'position' => $this->nextPosition($board),
            ])->save();

            ActivityLog::recordTaskList($request->user(), $list, 'restored', 'Đã khôi phục cột.');
        });

        return redirect()->route('boards.archived-items', $list->board_id)
            ->with('success', 'Đã khôi phục cột.');
    }

    public function duplicate(Request $request, TaskList $list): RedirectResponse
    {
        $this->authorize('update', $list);

        $creator = $request->user();

        DB::transaction(function () use ($list, $creator) {
            $list->load(['board', 'activeTasks.labels', 'activeTasks.assignees']);
            $board = $list->board;

            $copy = TaskList::create([
                'board_id' => $board->getKey(),
                'name' => $list->name . ' (bản sao)',
                'position' => $this->nextPosition($board),
                'wip_limit' => $list->wip_limit,
            ]);

            foreach ($list->activeTasks as $pos => $task) {
                $copyTask = $copy->tasks()->create([
                    'user_id' => $creator->getKey(),
                    'title' => $task->title,
                    'description' => $task->description,
                    'priority' => $task->priority,
                    'start_date' => $task->start_date,
                    'due_date' => $task->due_date,
                    'cover' => $task->cover,
                    'position' => $pos,
                ]);
                $copyTask->labels()->sync($task->labels->pluck('id')->all());
                $copyTask->assignees()->sync($task->assignees->pluck('id')->all());
            }
        });

        return redirect()->route('boards.show', $list->board_id)->with('success', 'Đã sao chép cột.');
    }

    public function destroy(Request $request, TaskList $list): RedirectResponse
    {
        $this->authorize('delete', $list);

        $boardId = $list->board_id;

        DB::transaction(function () use ($list, $request) {
            $list->delete();
            ActivityLog::recordTaskList($request->user(), $list, 'deleted', 'Đã xóa cột.');
        });

        return redirect()->route('boards.show', $boardId)->with('success', 'Đã xóa cột.');
    }

    private function nextPosition(Board $board): int
    {
        $max = TaskList::withTrashed()->where('board_id', $board->getKey())->max('position');

        return $max === null ? 0 : (int) $max + 1;
    }
}
