<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $labels = Label::query()
            ->whereHas('board', fn ($boards) => $boards->accessibleBy($user))
            ->with('board:id,name')
            ->orderBy('name')
            ->get(['id', 'board_id', 'name']);
        $people = User::query()
            ->whereHas('assignedTasks', fn ($tasks) => $tasks
                ->onLiveBoard()
                ->whereNull('tasks.archived_at')
                ->whereHas('taskList', fn ($lists) => $lists
                    ->whereNull('task_lists.archived_at')
                    ->whereHas('board', fn ($boards) => $boards->accessibleBy($user))))
            ->orderBy('name')
            ->get(['id', 'name']);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'label_id' => ['nullable', 'integer', Rule::in($labels->modelKeys())],
            'assignee_id' => ['nullable', 'integer', Rule::in($people->modelKeys())],
            'due' => ['nullable', Rule::in(['overdue', 'today', 'next_7_days', 'no_date'])],
        ]);

        $keyword = trim($filters['q'] ?? '');
        $hasFilters = $keyword !== ''
            || isset($filters['label_id'])
            || isset($filters['assignee_id'])
            || isset($filters['due']);

        $tasksQuery = Task::query()
            ->onLiveBoard()
            ->whereNull('tasks.archived_at')
            ->whereHas('taskList', fn ($lists) => $lists
                ->whereNull('task_lists.archived_at')
                ->whereHas('board', fn ($boards) => $boards->accessibleBy($user)))
            ->with([
                'taskList:id,board_id,name',
                'taskList.board:id,workspace_id,name',
                'labels:id,board_id,name,color',
                'assignees:id,name',
            ]);

        if ($keyword !== '') {
            $tasksQuery->where(function ($query) use ($keyword) {
                $query->where('tasks.title', 'like', '%'.$keyword.'%')
                    ->orWhere('tasks.description', 'like', '%'.$keyword.'%');
            });
        }

        if (isset($filters['label_id'])) {
            $tasksQuery->whereHas('labels', fn ($query) => $query->whereKey($filters['label_id']));
        }

        if (isset($filters['assignee_id'])) {
            $tasksQuery->whereHas('assignees', fn ($query) => $query->whereKey($filters['assignee_id']));
        }

        $today = Carbon::today();
        match ($filters['due'] ?? null) {
            'overdue' => $tasksQuery->whereNull('tasks.completed_at')->where('tasks.due_date', '<', now()),
            'today' => $tasksQuery->whereBetween('tasks.due_date', [$today->copy()->startOfDay(), $today->copy()->endOfDay()]),
            'next_7_days' => $tasksQuery->whereBetween('tasks.due_date', [$today->copy()->startOfDay(), $today->copy()->addDays(7)->endOfDay()]),
            'no_date' => $tasksQuery->whereNull('tasks.due_date'),
            default => null,
        };

        if (! $hasFilters) {
            $tasksQuery->whereRaw('1 = 0');
        }

        $tasks = $tasksQuery
            ->orderByDesc('tasks.updated_at')
            ->paginate(20)
            ->withQueryString();

        $boards = $keyword === ''
            ? collect()
            : Board::query()
                ->accessibleBy($user)
                ->where('boards.name', 'like', '%'.$keyword.'%')
                ->with('workspace:id,name')
                ->orderBy('boards.name')
                ->limit(20)
                ->get(['boards.id', 'boards.name', 'boards.workspace_id']);

        return view('search.index', [
            'keyword' => $keyword,
            'filters' => $filters,
            'labels' => $labels,
            'people' => $people,
            'boards' => $boards,
            'tasks' => $tasks,
            'hasFilters' => $hasFilters,
        ]);
    }
}
