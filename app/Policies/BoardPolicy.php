<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\User;
use App\Models\Workspace;

/**
 * Phân quyền Bảng (Board) dựa trên vai trò trong workspace và mức hiển thị của bảng (private/workspace/public).
 */
class BoardPolicy
{
    public function view(User $user, Board $board): bool
    {
        $workspace = $board->workspace;

        if ($workspace === null) {
            return false;
        }

        $role = $workspace->roleOf($user);

        return $this->viewAs($board, $role, (int) $user->getKey());
    }

    public function viewAs(Board $board, ?string $role, int $userId): bool
    {
        // Bảng đã lưu trữ: chỉ admin của workspace mới xem được
        if ($board->isArchived()) {
            return Workspace::canManageRole($role);
        }

        if ($board->visibility === 'public') {
            return true;
        }

        if ($board->visibility === 'workspace') {
            return $role !== null;
        }

        if ($board->visibility === 'private') {
            if ($role === null) {
                return false;
            }

            return Workspace::canManageRole($role) || (int) $board->user_id === $userId;
        }

        return false;
    }

    public function assignableAs(Board $board, ?string $role, int $userId): bool
    {
        if ($role === null) {
            return false;
        }

        return $this->viewAs($board, $role, $userId);
    }

    public function create(User $user, Workspace $workspace): bool
    {
        $role = $workspace->roleOf($user);

        return Workspace::canManageRole($role);
    }

    public function viewArchived(User $user, Workspace $workspace): bool
    {
        $role = $workspace->roleOf($user);

        return Workspace::canManageRole($role);
    }

    public function update(User $user, Board $board): bool
    {
        if ($board->isArchived()) {
            return false;
        }

        return $this->isWorkspaceAdmin($user, $board);
    }

    public function archive(User $user, Board $board): bool
    {
        if ($board->isArchived()) {
            return false;
        }

        return $this->isWorkspaceAdmin($user, $board);
    }

    public function restore(User $user, Board $board): bool
    {
        if (! $board->isArchived()) {
            return false;
        }

        return $this->isWorkspaceAdmin($user, $board);
    }

    public function delete(User $user, Board $board): bool
    {
        return $this->isWorkspaceAdmin($user, $board);
    }

    public function star(User $user, Board $board): bool
    {
        if ($board->isArchived()) {
            return false;
        }

        return $this->view($user, $board);
    }

    public function editCards(User $user, Board $board): bool
    {
        if ($board->isArchived()) {
            return false;
        }

        if (! $this->view($user, $board)) {
            return false;
        }

        $workspace = $board->workspace;
        if ($workspace === null) {
            return false;
        }

        $role = $workspace->roleOf($user);

        return Workspace::canEditRole($role);
    }

    private function isWorkspaceAdmin(User $user, Board $board): bool
    {
        $workspace = $board->workspace;

        if ($workspace === null) {
            return false;
        }

        $role = $workspace->roleOf($user);

        return Workspace::canManageRole($role);
    }
}
