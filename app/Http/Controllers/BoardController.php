<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý Bảng (Board): xem, tạo, sửa, lưu trữ, khôi phục, xóa, sao chép, gắn sao, snapshot.
 */
class BoardController extends Controller
{
    public function index(Workspace $workspace): RedirectResponse
    {
        $this->authorize('view', $workspace);

        return redirect()->route('workspaces.show', $workspace);
    }

    public function archived(Workspace $workspace): View
    {
        $this->authorize('viewArchived', [Board::class, $workspace]);

        $boards = $workspace->archivedBoards()->with('user:id,name')->get();

        return view('boards.archived', [
            'workspace' => $workspace,
            'boards' => $boards,
        ]);
    }

    public function archivedItems(Board $board): View
    {
        $this->authorize('editCards', $board);

        return view('boards.archived-items', [
            'board' => $board,
            'archivedLists' => $board->archivedTaskLists()
                ->withCount('tasks')
                ->with('archivedTasks.creator:id,name')
                ->get(),
            'listsWithArchivedTasks' => $board->activeTaskLists()
                ->whereHas('archivedTasks')
                ->with('archivedTasks.creator:id,name')
                ->get(),
        ]);
    }

    public function store(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('create', [Board::class, $workspace]);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validateWithBag('createBoard', [
            'name' => ['required', 'string', 'max:150'],
            'background' => ['nullable', 'string', 'max:255', Board::backgroundRule()],
            'visibility' => ['nullable', Rule::in(Board::VISIBILITIES)],
        ], [
            'name.required' => 'Vui lòng nhập tiêu đề bảng.',
            'name.max' => 'Tiêu đề bảng không được vượt quá :max ký tự.',
            'background.max' => 'Phông nền của bảng không hợp lệ.',
            'visibility.in' => 'Quyền xem không hợp lệ.',
        ]);

        $creator = $request->user();

        $board = DB::transaction(function () use ($workspace, $creator, $data) {
            $board = Board::create([
                'workspace_id' => $workspace->getKey(),
                'user_id' => $creator->getKey(),
                'name' => $data['name'],
                'background' => $data['background'] ?? Board::defaultBackground(),
                'visibility' => $data['visibility'] ?? 'workspace',
            ]);

            ActivityLog::recordBoard($creator, $board, 'created', 'Đã tạo bảng.');

            return $board;
        });

        return redirect()->route('workspaces.show', $workspace)
            ->with('success', 'Tạo bảng mới thành công!');
    }

    public function show(Request $request, Board $board): View
    {
        $this->authorize('view', $board);

        $board->loadMissing(['workspace', 'user:id,name']);
        $board->recordRecent();
        $board->loadKanban();

        $user = $request->user();
        $canEdit = $user->can('editCards', $board);
        $isStarred = $user->starredBoards()->whereKey($board->getKey())->exists();

        // Nếu trên URL có ?task=ID thì tải chi tiết thẻ đó để mở popup xem/sửa
        $activeTask = null;
        $taskActivities = collect();
        $requestedTaskId = $request->query('task');

        if (is_numeric($requestedTaskId)) {
            $activeTask = Task::query()
                ->whereKey((int) $requestedTaskId)
                ->whereNull('archived_at')
                ->whereHas('taskList', fn ($q) => $q->where('board_id', $board->getKey())->whereNull('archived_at'))
                ->with([
                    'taskList:id,board_id,name',
                    'labels',
                    'assignees',
                    'checklists.items',
                    'comments.user:id,name',
                    'attachments.user:id,name',
                ])
                ->first();

            if ($activeTask) {
                $taskActivities = ActivityLog::query()
                    ->where('task_id', $activeTask->getKey())
                    ->with('user:id,name')
                    ->latest('id')
                    ->limit(25)
                    ->get();
            }
        }

        $boardActivities = ActivityLog::query()
            ->where('board_id', $board->getKey())
            ->with('user:id,name')
            ->latest('id')
            ->limit(30)
            ->get();

        $isEditMode = $canEdit && $request->query('mode') === 'edit';

        return view('boards.show', [
            'board' => $board,
            'workspace' => $board->workspace,
            'isStarred' => $isStarred,
            'canEdit' => $canEdit,
            'isEditMode' => $isEditMode,
            'lists' => $board->activeTaskLists,
            'labels' => $board->labels,
            'labelColors' => config('planin.label_colors', []),
            'priorities' => config('planin.enums.task_priority', []),
            'members' => $canEdit ? $board->assignableMembers() : [],
            'activeTask' => $activeTask,
            'taskActivities' => $taskActivities,
            'boardActivities' => $boardActivities,
        ]);
    }

    public function update(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('update', $board);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validateWithBag('updateBoard', [
            'name' => ['required', 'string', 'max:150'],
            'background' => ['required', 'string', 'max:255', Board::backgroundRule()],
            'visibility' => ['required', Rule::in(Board::VISIBILITIES)],
        ], [
            'name.required' => 'Vui lòng nhập tiêu đề bảng.',
            'name.max' => 'Tiêu đề bảng không được vượt quá :max ký tự.',
            'background.required' => 'Vui lòng chọn phông nền.',
            'background.max' => 'Phông nền của bảng không hợp lệ.',
            'visibility.required' => 'Vui lòng chọn quyền xem.',
            'visibility.in' => 'Quyền xem không hợp lệ.',
        ]);

        $visibilityChanged = $data['visibility'] !== $board->visibility;
        $actor = $request->user();

        DB::transaction(function () use ($board, $data, $actor, $visibilityChanged) {
            $board->fill([
                'name' => $data['name'],
                'background' => $data['background'],
                'visibility' => $data['visibility'],
            ]);
            $changedFields = array_keys($board->getDirty());
            $board->save();

            if ($changedFields !== []) {
                ActivityLog::recordBoard($actor, $board, 'updated', 'Đã cập nhật bảng.', [
                    'fields' => $changedFields,
                ]);
            }

            if ($visibilityChanged) {
                $board->pruneIneligibleAssignees();
            }
        });

        return redirect()->route('boards.show', $board)
            ->with('success', 'Đã cập nhật bảng.');
    }

    public function archive(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('archive', $board);

        DB::transaction(function () use ($board, $request) {
            if (! $board->isArchived()) {
                $board->forceFill(['archived_at' => now()])->save();
                ActivityLog::recordBoard($request->user(), $board, 'archived', 'Đã lưu trữ bảng.');
            }
        });

        return redirect()->route('workspaces.show', $board->workspace_id)
            ->with('success', 'Đã lưu trữ bảng "' . $board->name . '".');
    }

    public function restore(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('restore', $board);

        DB::transaction(function () use ($board, $request) {
            if ($board->isArchived()) {
                $board->forceFill(['archived_at' => null])->save();
                ActivityLog::recordBoard($request->user(), $board, 'restored', 'Đã khôi phục bảng.');
            }
        });

        return redirect()->route('boards.archived', $board->workspace_id)
            ->with('success', 'Đã khôi phục bảng "' . $board->name . '".');
    }

    public function destroy(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('delete', $board);

        $wasArchived = $board->isArchived();
        $workspaceId = $board->workspace_id;
        $name = $board->name;

        DB::transaction(function () use ($board, $request) {
            $board->delete();
            ActivityLog::recordBoard($request->user(), $board, 'deleted', 'Đã xóa bảng.');
        });

        $target = $wasArchived
            ? route('boards.archived', $workspaceId)
            : route('workspaces.show', $workspaceId);

        return redirect($target)->with('success', 'Đã xóa bảng "' . $name . '".');
    }

    public function duplicate(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('update', $board);

        $creator = $request->user();

        $copy = DB::transaction(function () use ($board, $creator) {
            $source = Board::query()
                ->with(['labels', 'activeTaskLists.activeTasks.labels', 'activeTaskLists.activeTasks.assignees'])
                ->findOrFail($board->getKey());

            $copy = Board::create([
                'workspace_id' => $source->workspace_id,
                'user_id' => $creator->getKey(),
                'name' => $source->name . ' (bản sao)',
                'background' => $source->background,
                'visibility' => $source->visibility,
            ]);

            $labelMap = [];
            foreach ($source->labels as $label) {
                $copyLabel = $copy->labels()->create([
                    'name' => $label->name,
                    'color' => $label->color,
                ]);
                $labelMap[$label->id] = $copyLabel->id;
            }

            foreach ($source->activeTaskLists as $listPos => $sourceList) {
                $copyList = $copy->taskLists()->create([
                    'name' => $sourceList->name,
                    'position' => $listPos,
                    'wip_limit' => $sourceList->wip_limit,
                ]);

                foreach ($sourceList->activeTasks as $taskPos => $sourceTask) {
                    $copyTask = $copyList->tasks()->create([
                        'user_id' => $creator->getKey(),
                        'title' => $sourceTask->title,
                        'description' => $sourceTask->description,
                        'priority' => $sourceTask->priority,
                        'start_date' => $sourceTask->start_date,
                        'due_date' => $sourceTask->due_date,
                        'cover' => $sourceTask->cover,
                        'position' => $taskPos,
                    ]);

                    $copyTask->labels()->sync(
                        $sourceTask->labels->map(fn (Label $l) => $labelMap[$l->id] ?? null)->filter()->values()->all()
                    );
                    $copyTask->assignees()->sync($sourceTask->assignees->pluck('id')->all());
                }
            }

            ActivityLog::recordBoard($creator, $copy, 'created', 'Đã sao chép bảng.');

            return $copy;
        });

        return redirect()->route('boards.show', $copy)
            ->with('success', 'Đã sao chép bảng "' . $board->name . '".');
    }

    public function toggleStar(Request $request, Board $board): RedirectResponse
    {
        $this->authorize('star', $board);

        $request->user()->starredBoards()->toggle($board->getKey());

        return back(fallback: route('boards.show', $board));
    }
}
