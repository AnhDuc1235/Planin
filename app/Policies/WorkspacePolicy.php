<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

/**
 * Phân quyền Workspace theo vai trò (workspace_members.role) và chủ sở hữu (workspaces.user_id):
 *   - Người ngoài : chỉ xem workspace 'public'
 *   - viewer      : chỉ xem
 *   - member      : xem + thao tác cột/thẻ
 *   - admin       : member + quản lý bảng & thành viên
 *   - chủ sở hữu  : admin + sửa/xóa workspace (không bị giáng cấp/xóa)
 */
class WorkspacePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Workspace $workspace): bool
    {
        return $workspace->isMember($user) || $workspace->visibility === 'public';
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $workspace->isOwnedBy($user);
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return $workspace->isOwnedBy($user);
    }

    public function leave(User $user, Workspace $workspace): bool
    {
        return $workspace->isMember($user) && ! $workspace->isOwnedBy($user);
    }

    public function viewMembers(User $user, Workspace $workspace): bool
    {
        return $workspace->isMember($user);
    }

    public function manageMembers(User $user, Workspace $workspace): bool
    {
        return Workspace::canManageRole($workspace->roleOf($user));
    }

    public function updateMemberRole(User $user, Workspace $workspace, User $target): bool
    {
        return $this->manageMembers($user, $workspace) && ! $workspace->isOwnedBy($target);
    }

    public function removeMember(User $user, Workspace $workspace, User $target): bool
    {
        return $this->manageMembers($user, $workspace) && ! $workspace->isOwnedBy($target);
    }

    public function editCards(User $user, Workspace $workspace): bool
    {
        return Workspace::canEditRole($workspace->roleOf($user));
    }
}
