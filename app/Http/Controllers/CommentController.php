<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Quản lý Bình luận của thẻ (thêm, sửa, xóa).
 */
class CommentController extends Controller
{
    public function store(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        if (is_string($request->input('content'))) {
            $request->merge(['content' => trim($request->input('content'))]);
        }

        $data = $request->validate([
            'content' => ['required', 'string', 'max:10000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung bình luận.',
        ]);

        $task->comments()->create([
            'user_id' => $request->user()->getKey(),
            'content' => $data['content'],
        ]);

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã bình luận trên thẻ "' . $task->title . '".',
        );

        $task->loadMissing('taskList');
        $params = ['board' => $task->taskList->board_id, 'task' => $task->getKey()];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params)
            ->with('success', 'Đã thêm bình luận.');
    }

    public function update(Request $request, Comment $comment): RedirectResponse
    {
        $task = $comment->task()->first();
        abort_unless($task instanceof Task && (int) $comment->user_id === (int) $request->user()->getKey(), 403);
        $this->authorize('update', $task);

        if (is_string($request->input('content'))) {
            $request->merge(['content' => trim($request->input('content'))]);
        }

        $data = $request->validate([
            'content' => ['required', 'string', 'max:10000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung bình luận.',
        ]);

        $comment->update(['content' => $data['content']]);
        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã sửa bình luận trên thẻ "' . $task->title . '".',
        );
        $task->loadMissing('taskList');

        return redirect()->route('boards.show', ['board' => $task->taskList->board_id, 'task' => $task->getKey()])
            ->with('success', 'Đã cập nhật bình luận.');
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $task = $comment->task()->first();
        abort_unless($task instanceof Task && (int) $comment->user_id === (int) $request->user()->getKey(), 403);
        $this->authorize('update', $task);

        $comment->delete();
        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã xóa bình luận trên thẻ "' . $task->title . '".',
        );
        $task->loadMissing('taskList');
        $params = ['board' => $task->taskList->board_id, 'task' => $task->getKey()];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params)
            ->with('success', 'Đã xóa bình luận.');
    }
}
