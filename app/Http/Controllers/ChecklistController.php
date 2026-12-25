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
    /** Thêm checklist mới vào thẻ */
    public function store(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
        ], [
            'title.required' => 'Vui lòng nhập tên danh sách kiểm tra.',
            'title.max' => 'Tên danh sách kiểm tra không được vượt quá :max ký tự.',
        ]);

        $max = Checklist::where('task_id', $task->id)->max('position');
        $position = ($max === null) ? 0 : $max + 1;

        $task->checklists()->create([
            'title' => $data['title'],
            'position' => $position,
        ]);

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã thêm checklist "' . $data['title'] . '" trong thẻ "' . $task->title . '".',
        );

        return $this->redirectTask($task, 'Đã thêm danh sách kiểm tra.');
    }

    /** Đổi tên checklist */
    public function update(Request $request, Checklist $checklist): RedirectResponse
    {
        $task = $this->findAuthorizedTask($checklist);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
        ], [
            'title.required' => 'Vui lòng nhập tên danh sách kiểm tra.',
            'title.max' => 'Tên danh sách kiểm tra không được vượt quá :max ký tự.',
        ]);

        $checklist->update($data);

        return $this->redirectTask($task, 'Đã cập nhật danh sách kiểm tra.');
    }

    /** Xóa checklist */
    public function destroy(Checklist $checklist): RedirectResponse
    {
        $task = $this->findAuthorizedTask($checklist);

        $checklist->delete();

        return $this->redirectTask($task, 'Đã xóa danh sách kiểm tra.');
    }

    /** Thêm 1 mục con vào checklist */
    public function storeItem(Request $request, Checklist $checklist): RedirectResponse
    {
        $task = $this->findAuthorizedTask($checklist);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:255'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung mục kiểm tra.',
            'content.max' => 'Nội dung mục kiểm tra không được vượt quá :max ký tự.',
        ]);

        $max = ChecklistItem::where('checklist_id', $checklist->id)->max('position');
        $position = ($max === null) ? 0 : $max + 1;

        $checklist->items()->create([
            'content' => $data['content'],
            'position' => $position,
        ]);

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã thêm mục kiểm tra trong thẻ "' . $task->title . '".',
        );

        return $this->redirectTask($task);
    }

    /** Sửa nội dung hoặc tick hoàn thành 1 mục con */
    public function updateItem(Request $request, ChecklistItem $checklistItem): RedirectResponse
    {
        $checklist = $checklistItem->checklist()->first();
        $task = $this->findAuthorizedTask($checklist);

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

    /** Xóa 1 mục con */
    public function destroyItem(ChecklistItem $checklistItem): RedirectResponse
    {
        $checklist = $checklistItem->checklist()->first();
        $task = $this->findAuthorizedTask($checklist);

        $checklistItem->delete();

        return $this->redirectTask($task);
    }

    /** Lấy thẻ cha từ checklist và kiểm tra quyền sửa thẻ */
    private function findAuthorizedTask(?Checklist $checklist): Task
    {
        $task = $checklist ? $checklist->task()->first() : null;
        if (! $task) {
            abort(403);
        }

        $this->authorize('update', $task);

        return $task;
    }

    /** Quay lại đúng thẻ đang mở (giữ mode=edit nếu đang ở chế độ sửa) */
    private function redirectTask(Task $task, ?string $message = null): RedirectResponse
    {
        $task->loadMissing('taskList');
        $params = [
            'board' => $task->taskList->board_id,
            'task' => $task->id,
        ];
        if (request()->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        $redirect = redirect()->route('boards.show', $params);

        return $message ? $redirect->with('success', $message) : $redirect;
    }
}
