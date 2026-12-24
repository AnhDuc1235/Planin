<?php

namespace App\Policies;

use App\Models\Checklist;
use App\Models\Task;
use App\Models\User;

class ChecklistPolicy
{
    public function viewAny(User $user, Task $task): bool
    {
        return $user->can('view', $task);
    }

    public function create(User $user, Task $task): bool
    {
        return $user->can('update', $task);
    }

    public function update(User $user, Checklist $checklist): bool
    {
        $task = $checklist->task()->first();

        return $task instanceof Task && $user->can('update', $task);
    }

    public function delete(User $user, Checklist $checklist): bool
    {
        return $this->update($user, $checklist);
    }
}
