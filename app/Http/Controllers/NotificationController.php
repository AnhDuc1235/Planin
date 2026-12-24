<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Thông báo chuông của người dùng:
 * - Đọc thông báo bảng/thẻ và chuyển thẳng tới nơi xảy ra thay đổi.
 * - Chấp nhận hoặc từ chối lời mời tham gia không gian làm việc.
 */
class NotificationController extends Controller
{
    /** Đánh dấu một thông báo là đã đọc và mở bảng/thẻ hoặc workspace tương ứng. */
    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $boardId = $notification->data['board_id'] ?? null;
        $taskId = $notification->data['task_id'] ?? null;
        $workspaceId = $notification->data['workspace_id'] ?? null;

        if ($boardId) {
            $url = route('boards.show', $boardId) . ($taskId ? '?task=' . $taskId : '');

            return redirect($url);
        }

        if ($workspaceId) {
            return redirect()->route('workspaces.show', $workspaceId);
        }

        return back();
    }

    /** Đánh dấu tất cả thông báo là đã đọc (gọi tự động khi bấm icon chuông). */
    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back();
    }

    /** Chấp nhận lời mời vào không gian làm việc. */
    public function accept(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->whereKey($id)->firstOrFail();
        $data = $notification->data;

        if (($data['type'] ?? '') !== 'workspace_invite' || ($data['status'] ?? '') !== 'pending') {
            return back()->with('error', 'Lời mời này đã được xử lý trước đó.');
        }

        $workspace = Workspace::find($data['workspace_id'] ?? 0);
        if (! $workspace) {
            $data['status'] = 'expired';
            $notification->forceFill(['data' => $data, 'read_at' => now()])->save();

            return back()->with('error', 'Không gian làm việc này không còn tồn tại.');
        }

        $role = in_array($data['role'] ?? '', Workspace::ROLES, true) ? $data['role'] : 'member';
        $inviter = isset($data['actor_id']) ? User::find($data['actor_id']) : null;

        DB::transaction(function () use ($workspace, $user, $role, $inviter, $notification, $data) {
            if (! $workspace->isMember($user)) {
                $workspace->members()->attach($user->getKey(), ['role' => $role]);

                ActivityLog::recordWorkspace(
                    $inviter ?? $user,
                    $workspace,
                    'member_added',
                    'Đã thêm thành viên vào không gian làm việc.',
                    [
                        'member_id' => $user->getKey(),
                        'role' => $role,
                    ],
                );
            }

            $data['status'] = 'accepted';
            $notification->forceFill([
                'data' => $data,
                'read_at' => now(),
            ])->save();
        });

        $workspace->forgetRoleCache();

        // Báo ngược lại cho người gửi lời mời
        if ($inviter && (int) $inviter->getKey() !== (int) $user->getKey()) {
            $inviter->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'workspace_invite_accepted',
                'data' => [
                    'type' => 'workspace_invite_accepted',
                    'workspace_id' => $workspace->getKey(),
                    'actor_id' => $user->getKey(),
                    'actor_name' => $user->name,
                    'message' => $user->name . ' đã chấp nhận lời mời vào không gian làm việc "' . $workspace->name . '".',
                ],
            ]);
        }

        return redirect()->route('workspaces.show', $workspace)
            ->with('success', 'Bạn đã tham gia không gian làm việc "' . $workspace->name . '"!');
    }

    /** Từ chối lời mời vào không gian làm việc. */
    public function decline(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->whereKey($id)->firstOrFail();
        $data = $notification->data;

        if (($data['type'] ?? '') !== 'workspace_invite' || ($data['status'] ?? '') !== 'pending') {
            return back()->with('error', 'Lời mời này đã được xử lý trước đó.');
        }

        $data['status'] = 'declined';
        $notification->forceFill([
            'data' => $data,
            'read_at' => now(),
        ])->save();

        // Báo ngược lại cho người gửi lời mời
        $inviter = isset($data['actor_id']) ? User::find($data['actor_id']) : null;
        $workspaceName = $data['workspace_name'] ?? 'không gian làm việc';
        if ($inviter && (int) $inviter->getKey() !== (int) $user->getKey()) {
            $inviter->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'workspace_invite_declined',
                'data' => [
                    'type' => 'workspace_invite_declined',
                    'workspace_id' => $data['workspace_id'] ?? null,
                    'actor_id' => $user->getKey(),
                    'actor_name' => $user->name,
                    'message' => $user->name . ' đã từ chối lời mời vào không gian làm việc "' . $workspaceName . '".',
                ],
            ]);
        }

        return back()->with('success', 'Đã từ chối lời mời.');
    }
}
