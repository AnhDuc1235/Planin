<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Quản lý Danh sách kiểm tra (Checklist) và các mục con (ChecklistItem) của thẻ.
 */
class ChecklistController extends Controller
{
    public function store(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        if (is_string($request->input('title'))) {
            $request->merge(['title' => trim($request->input('title'))]);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
        ], [
            'title.required' => 'Vui lòng nhập tên danh sách kiểm tra.',
            'title.max' => 'Tên danh sách kiểm tra không được vượt quá :max ký tự.',
        ]);

        $maxPosition = Checklist::where('task_id', $task->getKey())->max('position');

        $task->checklists()->create([
            'title' => $data['title'],
            'position' => $maxPosition === null ? 0 : (int) $maxPosition + 1,
        ]);

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã thêm checklist "' . $data['title'] . '" trong thẻ "' . $task->title . '".',
        );

        return $this->redirectTask($task, 'Đã thêm danh sách kiểm tra.');
    }

    public function update(Request $request, Checklist $checklist): RedirectResponse
    {
        $task = $checklist->task()->first();
        abort_unless($task instanceof Task, 403);
        $this->authorize('update', $task);

        if (is_string($request->input('title'))) {
            $request->merge(['title' => trim($request->input('title'))]);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
        ], [
            'title.required' => 'Vui lòng nhập tên danh sách kiểm tra.',
            'title.max' => 'Tên danh sách kiểm tra không được vượt quá :max ký tự.',
        ]);

        $checklist->update($data);

        return $this->redirectTask($task, 'Đã cập nhật danh sách kiểm tra.');
    }

    public function destroy(Checklist $checklist): RedirectResponse
    {
        $task = $checklist->task()->first();
        abort_unless($task instanceof Task, 403);
        $this->authorize('update', $task);

        $checklist->delete();

        return $this->redirectTask($task, 'Đã xóa danh sách kiểm tra.');
    }

    public function storeItem(Request $request, Checklist $checklist): RedirectResponse
    {
        $task = $checklist->task()->first();
        abort_unless($task instanceof Task, 403);
        $this->authorize('update', $task);

        if (is_string($request->input('content'))) {
            $request->merge(['content' => trim($request->input('content'))]);
        }

        $data = $request->validate([
            'content' => ['required', 'string', 'max:255'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung mục kiểm tra.',
            'content.max' => 'Nội dung mục kiểm tra không được vượt quá :max ký tự.',
        ]);

        $maxPosition = ChecklistItem::where('checklist_id', $checklist->getKey())->max('position');

        $checklist->items()->create([
            'content' => $data['content'],
            'position' => $maxPosition === null ? 0 : (int) $maxPosition + 1,
        ]);

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã thêm mục kiểm tra trong thẻ "' . $task->title . '".',
        );

        return $this->redirectTask($task);
    }

    public function updateItem(Request $request, ChecklistItem $checklistItem): RedirectResponse
    {
        $checklist = $checklistItem->checklist()->first();
        $task = $checklist ? $checklist->task()->first() : null;
        abort_unless($task instanceof Task, 403);
        $this->authorize('update', $task);

        if (is_string($request->input('content'))) {
            $request->merge(['content' => trim($request->input('content'))]);
        }

        $data = $request->validate([
            'content' => ['required_without:is_completed', 'string', 'max:255'],
            'is_completed' => ['required_without:content', 'boolean'],
        ], [
            'content.required_without' => 'Cung cấp nội dung hoặc trạng thái hoàn thành.',
            'is_completed.boolean' => 'Trạng thái hoàn thành không hợp lệ.',
        ]);

        $checklistItem->update($data);
        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã cập nhật checklist trong thẻ "' . $task->title . '".',
        );

        return $this->redirectTask($task);
    }

    public function destroyItem(ChecklistItem $checklistItem): RedirectResponse
    {
        $checklist = $checklistItem->checklist()->first();
        $task = $checklist ? $checklist->task()->first() : null;
        abort_unless($task instanceof Task, 403);
        $this->authorize('update', $task);

        $checklistItem->delete();

        return $this->redirectTask($task);
    }

    private function redirectTask(Task $task, ?string $message = null): RedirectResponse
    {
        $task->loadMissing('taskList');
        $params = [
            'board' => $task->taskList->board_id,
            'task' => $task->getKey(),
        ];
        if (request()->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        $redirect = redirect()->route('boards.show', $params);

        return $message ? $redirect->with('success', $message) : $redirect;
    }
}
