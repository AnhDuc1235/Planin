<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Giao thẻ hoặc gỡ thành viên khỏi thẻ (kèm thông báo chuông).
 */
class AssigneeController extends Controller
{
    /** Giao thẻ cho 1 thành viên */
    public function attach(Request $request, Task $task, User $assignee): RedirectResponse
    {
        $this->authorize('addAssignee', [$task, $assignee]);

        $alreadyAssigned = $task->assignees()->where('users.id', $assignee->id)->exists();

        if (! $alreadyAssigned) {
            $task->assignees()->syncWithoutDetaching([$assignee->id]);

            $actor = $request->user();
            $task->loadMissing('taskList');

            // Gửi thông báo riêng cho người được giao (nếu không phải tự giao cho mình)
            if ($actor->id !== $assignee->id) {
                $assignee->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'task_assigned',
                    'data' => [
                        'type' => 'task_assigned',
                        'task_id' => $task->id,
                        'task_title' => $task->title,
                        'board_id' => $task->taskList ? $task->taskList->board_id : null,
                        'actor_id' => $actor->id,
                        'actor_name' => $actor->name,
                        'message' => $actor->name . ' đã giao thẻ "' . $task->title . '" cho bạn.',
                    ],
                ]);
            }

            // Báo cho các thành viên khác trong bảng
            ActivityLog::notifyTaskMembers(
                $actor,
                $task,
                $actor->name . ' đã giao thẻ "' . $task->title . '" cho ' . $assignee->name . '.',
                [$assignee->id],
            );
        }

        return $this->redirectTask($request, $task);
    }

    /** Gỡ thành viên khỏi thẻ */
    public function detach(Request $request, Task $task, User $assignee): RedirectResponse
    {
        $this->authorize('update', $task);

        $task->assignees()->detach($assignee->id);

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã gỡ ' . $assignee->name . ' khỏi thẻ "' . $task->title . '".',
        );

        return $this->redirectTask($request, $task);
    }

    /** Quay lại đúng thẻ đang mở (giữ mode=edit nếu đang ở chế độ sửa) */
    private function redirectTask(Request $request, Task $task): RedirectResponse
    {
        $task->loadMissing('taskList');
        $params = [
            'board' => $task->taskList->board_id,
            'task' => $task->id,
        ];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params);
    }
}
