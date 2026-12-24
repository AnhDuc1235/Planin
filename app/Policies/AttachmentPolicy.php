<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;

class AttachmentPolicy
{
    public function viewAny(User $user, Task $task): bool
    {
        return $user->can('view', $task);
    }

    public function create(User $user, Task $task): bool
    {
        return $user->can('update', $task);
    }

    public function view(User $user, Attachment $attachment): bool
    {
        $task = $attachment->task()->first();

        return $task instanceof Task && $user->can('view', $task);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        $task = $attachment->task()->first();

        return $task instanceof Task && $user->can('update', $task);
    }
}
