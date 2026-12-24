<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class NotificationAndPriorityTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
    }

    public function test_member_can_update_task_priority_and_completed_status(): void
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);
        $task = Task::factory()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->member->id,
            'priority' => 'medium',
            'completed_at' => null,
        ]);

        $this->actingAs($this->member)
            ->put(route('tasks.update', $task), [
                'priority' => 'urgent',
                'completed' => true,
            ])
            ->assertRedirect();

        $task->refresh();
        $this->assertSame('urgent', $task->priority);
        $this->assertNotNull($task->completed_at);

        $this->put(route('tasks.update', $task), ['priority' => 'invalid'])
            ->assertSessionHasErrors('priority');
    }

    public function test_user_can_read_single_and_all_notifications(): void
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);
        $firstTask = Task::factory()->create(['task_list_id' => $list->id, 'user_id' => $this->admin->id]);
        $secondTask = Task::factory()->create(['task_list_id' => $list->id, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->put(route('tasks.assignees.attach', [$firstTask, $this->member]))
            ->assertRedirect();
        $this->put(route('tasks.assignees.attach', [$secondTask, $this->member]))
            ->assertRedirect();

        $this->assertSame(2, $this->member->unreadNotifications()->count());

        $firstNotification = $this->member->unreadNotifications()->firstOrFail();

        $this->actingAs($this->member)
            ->post(route('notifications.read', $firstNotification->id))
            ->assertRedirect(route('boards.show', $board) . '?task=' . $firstNotification->data['task_id']);

        $this->assertSame(1, $this->member->fresh()->unreadNotifications()->count());

        $this->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $this->member->fresh()->unreadNotifications()->count());
    }

    public function test_workspace_members_receive_bell_notifications_for_board_and_task_actions(): void
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);

        // Admin tạo thẻ -> Member nhận thông báo chuông
        $this->actingAs($this->admin)
            ->post(route('tasks.store', $list), ['title' => 'Thẻ mới test chuông'])
            ->assertRedirect();

        $task = Task::where('title', 'Thẻ mới test chuông')->firstOrFail();
        $this->assertSame(1, $this->member->fresh()->unreadNotifications()->count());

        // Member bình luận trên thẻ -> Admin nhận thông báo chuông
        $this->actingAs($this->member)
            ->post(route('tasks.comments.store', $task), ['content' => 'Bình luận thử chuông'])
            ->assertRedirect();

        $this->assertGreaterThanOrEqual(1, $this->admin->fresh()->unreadNotifications()->count());
        $latestAdminNotif = $this->admin->fresh()->unreadNotifications()->latest()->firstOrFail();
        $this->assertStringContainsString('bình luận', $latestAdminNotif->data['message']);
    }
}
