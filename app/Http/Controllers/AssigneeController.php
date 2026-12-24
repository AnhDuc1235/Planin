<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Giao thẻ hoặc bỏ giao thẻ cho thành viên (và ghi thông báo vào bảng notifications).
 */
class AssigneeController extends Controller
{
    public function attach(Request $request, Task $task, User $assignee): RedirectResponse
    {
        $this->authorize('addAssignee', [$task, $assignee]);

        try {
            $alreadyAssigned = $task->assignees()->whereKey($assignee->getKey())->exists();
            $task->assignees()->syncWithoutDetaching([$assignee->getKey()]);

            if (! $alreadyAssigned) {
                $actor = $request->user();
                if ($actor instanceof User && (int) $actor->getKey() !== (int) $assignee->getKey()) {
                    $task->loadMissing('taskList');
                    $boardId = $task->taskList ? $task->taskList->board_id : null;
                    $assignee->notifications()->create([
                        'id' => (string) Str::uuid(),
                        'type' => 'task_assigned',
                        'data' => [
                            'type' => 'task_assigned',
                            'task_id' => $task->getKey(),
                            'task_title' => $task->title,
                            'board_id' => $boardId,
                            'actor_id' => $actor->getKey(),
                            'actor_name' => $actor->name,
                            'message' => $actor->name . ' đã giao thẻ "' . $task->title . '" cho bạn.',
                        ],
                    ]);
                }

                if ($actor instanceof User) {
                    ActivityLog::notifyTaskMembers(
                        $actor,
                        $task,
                        $actor->name . ' đã giao thẻ "' . $task->title . '" cho ' . $assignee->name . '.',
                        [(int) $assignee->getKey()],
                    );
                }
            }
        } catch (UniqueConstraintViolationException) {
            // Đã giao từ trước
        }

        $task->loadMissing('taskList');
        $params = ['board' => $task->taskList->board_id, 'task' => $task->getKey()];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params);
    }

    public function detach(Request $request, Task $task, User $assignee): RedirectResponse
    {
        $this->authorize('update', $task);

        $task->assignees()->detach($assignee->getKey());
        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã gỡ ' . $assignee->name . ' khỏi thẻ "' . $task->title . '".',
        );
        $task->loadMissing('taskList');
        $params = ['board' => $task->taskList->board_id, 'task' => $task->getKey()];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params);
    }
}
