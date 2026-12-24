<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Task $task,
        private readonly User $actor,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'task_assigned',
            'task_id' => $this->task->getKey(),
            'task_title' => $this->task->title,
            'board_id' => $this->task->taskList?->board_id,
            'actor_id' => $this->actor->getKey(),
            'actor_name' => $this->actor->name,
            'message' => $this->actor->name . ' đã giao thẻ "' . $this->task->title . '" cho bạn.',
        ];
    }
}
