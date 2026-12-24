<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

/**
 * Comment visibility follows task visibility; writing and managing comments requires task edit access.
 */
class CommentPolicy
{
    public function viewAny(User $user, Task $task): bool
    {
        return $user->can('view', $task);
    }

    public function create(User $user, Task $task): bool
    {
        return $user->can('update', $task);
    }

    public function update(User $user, Comment $comment): bool
    {
        return $this->canManage($user, $comment);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $this->canManage($user, $comment);
    }

    private function canManage(User $user, Comment $comment): bool
    {
        if ((int) $comment->user_id !== (int) $user->getKey()) {
            return false;
        }

        $task = $comment->task()->first();

        return $task instanceof Task && $user->can('update', $task);
    }
}
