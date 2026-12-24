<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Board;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class ActivityLogController extends Controller
{
    private const PAGE_SIZE = 20;

    public function board(Board $board): JsonResponse
    {
        $this->authorize('view', $board);

        return $this->feed(ActivityLog::query()->where('board_id', $board->getKey()));
    }

    public function task(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return $this->feed(ActivityLog::query()->where('task_id', $task->getKey()));
    }

    private function feed(Builder $query): JsonResponse
    {
        $activities = $query
            ->with([
                'user:id,name',
                'board' => fn ($board) => $board->withTrashed()->select(['id', 'name']),
                'taskList' => fn ($list) => $list->withTrashed()->select(['id', 'name']),
                'task' => fn ($task) => $task->withTrashed()->select(['id', 'title']),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate(self::PAGE_SIZE);

        return response()->json([
            'activities' => $activities->getCollection()
                ->map(fn (ActivityLog $activity) => $this->payload($activity))
                ->values(),
            'has_more' => $activities->hasMorePages(),
            'next_page' => $activities->hasMorePages() ? $activities->currentPage() + 1 : null,
        ]);
    }

    private function payload(ActivityLog $activity): array
    {
        if ($activity->task_id !== null) {
            $target = $activity->task?->title ?? 'Thẻ đã xóa';
        } elseif ($activity->task_list_id !== null) {
            $target = $activity->taskList?->name ?? 'Cột đã xóa';
        } elseif ($activity->board_id !== null) {
            $target = $activity->board?->name ?? 'Bảng đã xóa';
        } else {
            $target = 'Không gian làm việc';
        }

        return [
            'id' => $activity->getKey(),
            'actor' => $activity->user?->name ?? 'Người dùng đã xóa',
            'action' => $activity->action,
            'action_label' => $activity->action_label,
            'description' => $activity->description,
            'target' => $target,
            'timestamp' => $activity->created_at?->toIso8601String(),
        ];
    }
}
