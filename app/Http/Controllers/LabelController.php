<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý Nhãn màu của bảng (tạo, sửa, xóa) và gán/gỡ nhãn cho thẻ.
 */
class LabelController extends Controller
{
    public function store(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('editCards', $board);
        $this->normalizeInput($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-F]{6}$/'],
        ], [
            'name.required' => 'Vui lòng nhập tên nhãn.',
            'name.max' => 'Tên nhãn không được vượt quá :max ký tự.',
            'color.required' => 'Vui lòng chọn màu cho nhãn.',
            'color.regex' => 'Màu nhãn không hợp lệ.',
        ]);

        Label::create([
            'board_id' => $board->getKey(),
            'name' => $data['name'],
            'color' => $data['color'],
        ]);

        ActivityLog::notifyBoardMembers(
            $request->user(),
            $board,
            $request->user()->name . ' đã tạo nhãn "' . $data['name'] . '" trong bảng "' . $board->name . '".',
        );

        return $this->redirectBoard($board->getKey(), $request->input('task_id'), 'Đã tạo nhãn mới.');
    }

    public function update(Request $request, Label $label): RedirectResponse
    {
        $board = $label->board;
        abort_unless($board instanceof Board, 403);
        $this->authorize('editCards', $board);
        $this->normalizeInput($request);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:50'],
            'color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-F]{6}$/'],
        ], [
            'name.required' => 'Vui lòng nhập tên nhãn.',
            'name.max' => 'Tên nhãn không được vượt quá :max ký tự.',
            'color.required' => 'Vui lòng chọn màu cho nhãn.',
            'color.regex' => 'Màu nhãn không hợp lệ.',
        ]);

        $label->fill($data)->save();

        return $this->redirectBoard($board->getKey(), $request->input('task_id'), 'Đã cập nhật nhãn.');
    }

    public function destroy(Request $request, Label $label): RedirectResponse
    {
        $board = $label->board;
        abort_unless($board instanceof Board, 403);
        $this->authorize('editCards', $board);

        $labelName = $label->name;
        DB::transaction(function () use ($label) {
            $label->tasks()->detach();
            $label->delete();
        });

        ActivityLog::notifyBoardMembers(
            $request->user(),
            $board,
            $request->user()->name . ' đã xóa nhãn "' . $labelName . '" khỏi bảng "' . $board->name . '".',
        );

        return $this->redirectBoard($board->getKey(), $request->input('task_id'), 'Đã xóa nhãn.');
    }

    public function attach(Request $request, Task $task, Label $label): RedirectResponse
    {
        $this->authorize('addLabel', [$task, $label]);

        try {
            $task->labels()->syncWithoutDetaching([$label->getKey()]);
        } catch (UniqueConstraintViolationException) {
            // Đã gán từ trước
        }

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã gắn nhãn "' . $label->name . '" vào thẻ "' . $task->title . '".',
        );

        $task->loadMissing('taskList');

        return $this->redirectBoard($task->taskList->board_id, $task->getKey());
    }

    public function detach(Request $request, Task $task, Label $label): RedirectResponse
    {
        $this->authorize('update', $task);

        $task->labels()->detach($label->getKey());
        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã gỡ nhãn "' . $label->name . '" khỏi thẻ "' . $task->title . '".',
        );
        $task->loadMissing('taskList');

        return $this->redirectBoard($task->taskList->board_id, $task->getKey());
    }

    private function normalizeInput(Request $request): void
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }
        if (is_string($request->input('color'))) {
            $request->merge(['color' => strtoupper(trim($request->input('color')))]);
        }
    }

    private function redirectBoard(int $boardId, mixed $taskId = null, ?string $message = null): RedirectResponse
    {
        $params = ['board' => $boardId];
        if (is_numeric($taskId)) {
            $params['task'] = (int) $taskId;
            if (request()->input('mode') === 'edit') {
                $params['mode'] = 'edit';
            }
        }

        $redirect = redirect()->route('boards.show', $params);

        return $message ? $redirect->with('success', $message) : $redirect;
    }
}
