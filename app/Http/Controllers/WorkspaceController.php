<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Board;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý Không gian làm việc (Workspace): xem danh sách, chi tiết, tạo, sửa, xóa.
 */
class WorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        $workspaces = $this->workspacesFor($request->user());

        return $this->dashboard($request, $workspaces, $workspaces->first());
    }

    public function show(Request $request, Workspace $workspace): View
    {
        $this->authorize('view', $workspace);

        $workspaces = $this->workspacesFor($request->user());

        return $this->dashboard($request, $workspaces, $workspaces->firstWhere('id', $workspace->id) ?? $workspace);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Workspace::class);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validateWithBag('createWorkspace', [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['nullable', Rule::in(Workspace::VISIBILITIES)],
        ], [
            'name.required' => 'Vui lòng nhập tên không gian làm việc.',
            'name.max' => 'Tên không gian làm việc không được vượt quá :max ký tự.',
            'description.max' => 'Mô tả không được vượt quá :max ký tự.',
            'visibility.in' => 'Quyền xem không hợp lệ.',
        ]);

        $owner = $request->user();

        $workspace = DB::transaction(function () use ($owner, $data) {
            $workspace = Workspace::create([
                'user_id' => $owner->getKey(),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'color' => config('planin.workspace_colors')[0] ?? '#AA6ADA',
                'visibility' => $data['visibility'] ?? 'private',
            ]);

            $workspace->members()->attach($owner->getKey(), ['role' => 'admin']);

            ActivityLog::recordWorkspace($owner, $workspace, 'member_added', 'Đã thêm chủ sở hữu vào không gian làm việc.', [
                'member_id' => $owner->getKey(),
                'role' => 'admin',
            ]);

            return $workspace;
        });

        return redirect()->route('workspaces.show', $workspace)
            ->with('success', 'Tạo Không gian làm việc thành công!');
    }

    public function update(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('update', $workspace);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validateWithBag('updateWorkspace', [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['required', Rule::in(Workspace::VISIBILITIES)],
        ], [
            'name.required' => 'Vui lòng nhập tên không gian làm việc.',
            'name.max' => 'Tên không gian làm việc không được vượt quá :max ký tự.',
            'description.max' => 'Mô tả không được vượt quá :max ký tự.',
            'visibility.required' => 'Vui lòng chọn quyền xem.',
            'visibility.in' => 'Quyền xem không hợp lệ.',
        ]);

        $workspace->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'visibility' => $data['visibility'],
        ]);

        return redirect()->route('workspaces.show', $workspace)
            ->with('success', 'Đã cập nhật Không gian làm việc.');
    }

    public function destroy(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('delete', $workspace);

        $actor = $request->user();

        DB::transaction(function () use ($workspace, $actor) {
            // Xóa mềm tất cả bảng thuộc workspace trước khi xóa workspace
            foreach (Board::where('workspace_id', $workspace->getKey())->get() as $board) {
                $board->delete();
                ActivityLog::recordBoard($actor, $board, 'deleted', 'Đã xóa bảng cùng không gian làm việc.');
            }

            $workspace->delete();
        });

        return redirect()->route('workspaces.index')
            ->with('success', 'Đã xóa Không gian làm việc.');
    }

    /** Lấy danh sách workspace mà người dùng là thành viên, mới nhất trước. */
    private function workspacesFor(User $user): Collection
    {
        return $user->workspaces()
            ->orderByDesc('workspaces.created_at')
            ->orderByDesc('workspaces.id')
            ->get();
    }

    /** Dựng dữ liệu hiển thị trang làm việc (view 'board'). */
    private function dashboard(Request $request, Collection $workspaces, ?Workspace $current): View
    {
        $user = $request->user();
        $role = $current?->roleOf($user);
        $isMember = $role !== null;
        $members = collect();
        $starredIds = [];

        if ($current) {
            $boards = $current->boards()->visibleTo($user, $role)->get();
            $current->setRelation('boards', $boards);
            $starredIds = Board::starredIdsAmong($user, $boards);

            if ($isMember) {
                $order = ['admin' => 0, 'member' => 1, 'viewer' => 2];
                $members = $current->members()->orderBy('users.name')->get()
                    ->sortBy(fn ($u) => [$current->isOwnedBy($u) ? 0 : 1, $order[$u->pivot->role] ?? 9])
                    ->values();
            }
        }

        return view('board', [
            'workspaces' => $workspaces,
            'currentWorkspace' => $current,
            'currentRole' => $role,
            'isOwner' => $current?->isOwnedBy($user) ?? false,
            'isMember' => $isMember,
            'members' => $members,
            'starredBoardIds' => $starredIds,
            'starredBoards' => Board::starredFor($user),
            'recentBoards' => Board::recentFor($user),
        ]);
    }
}
