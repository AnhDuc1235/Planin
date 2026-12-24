<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý thành viên trong Workspace: mời theo email hoặc tên, đổi vai trò, xóa, rời.
 */
class WorkspaceMemberController extends Controller
{
    public function store(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);

        if (is_string($request->input('email'))) {
            $request->merge(['email' => trim($request->input('email'))]);
        }

        $data = $request->validateWithBag('inviteMember', [
            'email' => ['required', 'string', 'max:190'],
            'role' => ['nullable', Rule::in(Workspace::ROLES)],
        ], [
            'email.required' => 'Vui lòng nhập email hoặc tên của người cần mời.',
            'email.max' => 'Thông tin nhập vào không được vượt quá :max ký tự.',
            'role.in' => 'Vai trò không hợp lệ.',
        ]);

        $keyword = mb_strtolower($data['email']);

        // 1. Ưu tiên tìm chính xác theo email
        $user = User::whereRaw('LOWER(email) = ?', [$keyword])->first();

        // 2. Nếu không khớp email thì tìm theo tên tài khoản
        if (! $user) {
            $matchedByName = User::whereRaw('LOWER(name) = ?', [$keyword])->get();

            if ($matchedByName->count() > 1) {
                $message = 'Có nhiều tài khoản trùng tên này, vui lòng nhập chính xác email để mời.';
                session()->flash('error', $message);
                throw ValidationException::withMessages(['email' => $message])->errorBag('inviteMember');
            }

            $user = $matchedByName->first();
        }

        if (! $user) {
            $message = 'Không tìm thấy người dùng nào với email hoặc tên này.';
            session()->flash('error', $message);
            throw ValidationException::withMessages(['email' => $message])->errorBag('inviteMember');
        }

        $roleValue = in_array($data['role'] ?? '', Workspace::ROLES, true) ? $data['role'] : 'member';
        $actor = $request->user();

        if ($workspace->isMember($user)) {
            $message = 'Người này đã là thành viên của không gian làm việc.';
            session()->flash('error', $message);
            throw ValidationException::withMessages(['email' => $message])->errorBag('inviteMember');
        }

        // Kiểm tra xem người này đã có lời mời đang chờ cho workspace này chưa
        $existingInvites = $user->notifications()->where('type', 'workspace_invite')->get();
        foreach ($existingInvites as $invite) {
            $inviteData = $invite->data;
            if ((int) ($inviteData['workspace_id'] ?? 0) === (int) $workspace->getKey()
                && ($inviteData['status'] ?? '') === 'pending') {
                $message = 'Đã gửi lời mời cho người này trước đó, đang chờ họ chấp nhận.';
                session()->flash('error', $message);
                throw ValidationException::withMessages(['email' => $message])->errorBag('inviteMember');
            }
        }

        // Gửi lời mời vào mục thông báo chuông của người được mời (chỉ vào workspace sau khi chấp nhận)
        $roleLabel = Workspace::roleLabel($roleValue) ?? $roleValue;
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'workspace_invite',
            'data' => [
                'type' => 'workspace_invite',
                'workspace_id' => $workspace->getKey(),
                'workspace_name' => $workspace->name,
                'role' => $roleValue,
                'actor_id' => $actor->getKey(),
                'actor_name' => $actor->name,
                'status' => 'pending',
                'message' => $actor->name . ' đã mời bạn tham gia không gian làm việc "' . $workspace->name . '" với vai trò ' . $roleLabel . '.',
            ],
        ]);

        return $this->backToMembers($workspace, "Đã gửi lời mời tới {$user->name}. Người dùng sẽ vào sau khi chấp nhận thông báo.");
    }

    public function update(Request $request, Workspace $workspace, User $member): RedirectResponse
    {
        $this->authorize('updateMemberRole', [$workspace, $member]);
        abort_unless($workspace->isMember($member), 404);

        $data = $request->validateWithBag('updateMemberRole', [
            'role' => ['required', Rule::in(Workspace::ROLES)],
        ], [
            'role.required' => 'Vui lòng chọn vai trò.',
            'role.in' => 'Vai trò không hợp lệ.',
        ]);

        $newRole = $data['role'];
        $currentRole = $workspace->roleOf($member);

        if ($currentRole === $newRole) {
            return $this->backToMembers($workspace, 'Đã cập nhật vai trò thành viên.');
        }

        // Không được giáng cấp quản trị viên cuối cùng
        if ($currentRole === 'admin' && $this->adminCount($workspace) <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Không gian làm việc phải còn ít nhất một quản trị viên.',
            ])->errorBag('updateMemberRole');
        }

        $actor = $request->user();

        DB::transaction(function () use ($workspace, $member, $newRole, $currentRole, $actor) {
            $updated = $workspace->members()->updateExistingPivot($member->getKey(), ['role' => $newRole]);
            if ($updated === 0) {
                throw new AuthorizationException('Thành viên không còn trong không gian làm việc này.');
            }

            ActivityLog::recordWorkspace($actor, $workspace, 'role_changed', 'Đã thay đổi vai trò thành viên.', [
                'member_id' => $member->getKey(),
                'from_role' => $currentRole,
                'to_role' => $newRole,
            ]);
        });

        $workspace->forgetRoleCache();

        return $this->backToMembers($workspace, 'Đã cập nhật vai trò thành viên.');
    }

    public function destroy(Request $request, Workspace $workspace, User $member): RedirectResponse
    {
        $this->authorize('removeMember', [$workspace, $member]);
        abort_unless($workspace->isMember($member), 404);

        $this->detachMember($workspace, $member, $request->user(), 'member_removed', 'Đã xóa thành viên khỏi không gian làm việc.');

        if ($member->is($request->user())) {
            return redirect()->route('workspaces.index')
                ->with('success', 'Bạn đã rời khỏi Không gian làm việc "' . $workspace->name . '".');
        }

        return $this->backToMembers($workspace, "Đã xóa {$member->name} khỏi không gian làm việc.");
    }

    public function leave(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('leave', $workspace);

        $actor = $request->user();
        $this->detachMember($workspace, $actor, $actor, 'member_left', 'Thành viên đã rời không gian làm việc.');

        return redirect()->route('workspaces.index')
            ->with('success', 'Bạn đã rời khỏi Không gian làm việc "' . $workspace->name . '".');
    }

    private function adminCount(Workspace $workspace): int
    {
        return $workspace->members()->wherePivot('role', 'admin')->count();
    }

    /** Gỡ thành viên và dọn các lượt giao thẻ / gắn sao bảng trong workspace này. */
    private function detachMember(Workspace $workspace, User $user, User $actor, string $action, string $description): void
    {
        if ($workspace->roleOf($user) === 'admin' && $this->adminCount($workspace) <= 1) {
            throw new AuthorizationException('Không gian làm việc phải còn ít nhất một quản trị viên.');
        }

        DB::transaction(function () use ($workspace, $user, $actor, $action, $description) {
            $detached = $workspace->members()->detach($user->getKey());
            if ($detached === 0) {
                throw new AuthorizationException('Thành viên không còn trong không gian làm việc này.');
            }

            DB::table('task_assignees')
                ->where('user_id', $user->getKey())
                ->whereIn('task_id', function ($query) use ($workspace) {
                    $query->select('tasks.id')
                        ->from('tasks')
                        ->join('task_lists', 'task_lists.id', '=', 'tasks.task_list_id')
                        ->join('boards', 'boards.id', '=', 'task_lists.board_id')
                        ->where('boards.workspace_id', $workspace->getKey());
                })
                ->delete();

            DB::table('board_stars')
                ->where('user_id', $user->getKey())
                ->whereIn('board_id', function ($query) use ($workspace) {
                    $query->select('id')->from('boards')->where('workspace_id', $workspace->getKey());
                })
                ->delete();

            ActivityLog::recordWorkspace($actor, $workspace, $action, $description, [
                'member_id' => $user->getKey(),
            ]);
        });

        $workspace->forgetRoleCache();
    }

    private function backToMembers(Workspace $workspace, string $message): RedirectResponse
    {
        return redirect()->route('workspaces.show', $workspace)
            ->with('success', $message)
            ->with('open_modal', 'membersModal');
    }
}
