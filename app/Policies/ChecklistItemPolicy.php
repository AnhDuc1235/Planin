<?php

namespace App\Policies;

use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\User;

class ChecklistItemPolicy
{
    public function create(User $user, Checklist $checklist): bool
    {
        return $user->can('update', $checklist);
    }

    public function update(User $user, ChecklistItem $item): bool
    {
        $checklist = $item->checklist()->first();

        return $checklist instanceof Checklist && $user->can('update', $checklist);
    }

    public function delete(User $user, ChecklistItem $item): bool
    {
        return $this->update($user, $item);
    }
}
