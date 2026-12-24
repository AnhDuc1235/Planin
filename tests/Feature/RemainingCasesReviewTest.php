<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemainingCasesReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private User $viewer;
    private Workspace $workspace;
    private Board $board;
    private TaskList $list;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->viewer = User::factory()->create();
        $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id]);
        $this->workspace->members()->attach([
            $this->owner->id => ['role' => 'admin'],
            $this->member->id => ['role' => 'member'],
            $this->viewer->id => ['role' => 'viewer'],
        ]);
        $this->board = Board::factory()->create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->owner->id,
            'visibility' => 'workspace',
        ]);
        $this->list = TaskList::factory()->create([
            'board_id' => $this->board->id,
            'position' => 0,
        ]);
    }

    public function test_viewer_cannot_delete_workspace(): void
    {
        $this->actingAs($this->viewer)
            ->delete(route('workspaces.destroy', $this->workspace))
            ->assertForbidden();

        $this->assertDatabaseHas('workspaces', ['id' => $this->workspace->id, 'deleted_at' => null]);
    }

    public function test_viewer_cannot_change_member_role(): void
    {
        $this->actingAs($this->viewer)
            ->put(route('workspaces.members.update', [$this->workspace, $this->member]), ['role' => 'admin'])
            ->assertForbidden();

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->member->id,
            'role' => 'member',
        ]);
    }

    public function test_member_can_rename_list(): void
    {
        $this->actingAs($this->member)
            ->put(route('lists.update', $this->list), ['name' => 'Đang thực hiện'])
            ->assertRedirect();

        $this->assertSame('Đang thực hiện', $this->list->fresh()->name);
    }

    public function test_viewer_cannot_create_list(): void
    {
        $this->actingAs($this->viewer)
            ->post(route('lists.store', $this->board), ['name' => 'Không được phép'])
            ->assertForbidden();

        $this->assertDatabaseMissing('task_lists', ['board_id' => $this->board->id, 'name' => 'Không được phép']);
    }

    public function test_member_can_archive_and_delete_list(): void
    {
        $archived = TaskList::factory()->create(['board_id' => $this->board->id, 'position' => 1]);
        $deleted = TaskList::factory()->create(['board_id' => $this->board->id, 'position' => 2]);

        $this->actingAs($this->member)->post(route('lists.archive', $archived))->assertRedirect();
        $this->assertNotNull($archived->fresh()->archived_at);

        $this->actingAs($this->member)->delete(route('lists.destroy', $deleted))->assertRedirect();
        $this->assertSoftDeleted('task_lists', ['id' => $deleted->id]);
    }

    public function test_task_modal_renders_detail_fields(): void
    {
        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'title' => 'Modal thẻ',
            'description' => 'Mô tả chi tiết',
        ]);

        $this->actingAs($this->viewer)
            ->get(route('boards.show', ['board' => $this->board->id, 'task' => $task->id]))
            ->assertOk()
            ->assertSee('Modal thẻ')
            ->assertSee('Mô tả chi tiết');
    }

    public function test_member_can_update_task_fields(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);

        $this->actingAs($this->member)
            ->put(route('tasks.update', $task), [
                'title' => 'Tiêu đề mới',
                'description' => 'Nội dung mới',
                'due_date' => '2026-12-30T15:00',
                'completed' => true,
            ])
            ->assertRedirect();

        $this->assertSame('Tiêu đề mới', $task->fresh()->title);
        $this->assertSame('Nội dung mới', $task->fresh()->description);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_viewer_cannot_update_task(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id, 'title' => 'Giữ nguyên']);

        $this->actingAs($this->viewer)
            ->put(route('tasks.update', $task), ['title' => 'Không hợp lệ'])
            ->assertForbidden();

        $this->assertSame('Giữ nguyên', $task->fresh()->title);
    }

    public function test_member_can_archive_and_delete_task(): void
    {
        $archived = Task::factory()->create(['task_list_id' => $this->list->id]);
        $deleted = Task::factory()->create(['task_list_id' => $this->list->id]);

        $this->actingAs($this->member)->post(route('tasks.archive', $archived))->assertRedirect();
        $this->assertNotNull($archived->fresh()->archived_at);

        $this->actingAs($this->member)->delete(route('tasks.destroy', $deleted))->assertRedirect();
        $this->assertSoftDeleted('tasks', ['id' => $deleted->id]);
    }

    public function test_member_can_create_update_and_delete_label(): void
    {
        $this->actingAs($this->member)
            ->post(route('labels.store', $this->board), [
                'name' => 'Ưu tiên',
                'color' => '#aabbcc',
            ])
            ->assertRedirect();

        $label = Label::where('board_id', $this->board->id)->where('name', 'Ưu tiên')->firstOrFail();
        $this->assertSame('#AABBCC', $label->color);

        $this->put(route('labels.update', $label), ['name' => 'Khẩn cấp', 'color' => '#FF0000'])->assertRedirect();
        $this->assertSame('Khẩn cấp', $label->fresh()->name);

        $this->delete(route('labels.destroy', $label))->assertRedirect();
        $this->assertDatabaseMissing('labels', ['id' => $label->id]);
    }

    public function test_member_can_attach_and_detach_label_from_task(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);
        $label = Label::factory()->create(['board_id' => $this->board->id]);

        $this->actingAs($this->member)->put(route('tasks.labels.attach', [$task, $label]))->assertRedirect();
        $this->assertDatabaseHas('task_labels', ['task_id' => $task->id, 'label_id' => $label->id]);

        $this->delete(route('tasks.labels.detach', [$task, $label]))->assertRedirect();
        $this->assertDatabaseMissing('task_labels', ['task_id' => $task->id, 'label_id' => $label->id]);
    }

    public function test_member_cannot_assign_task_to_non_workspace_user(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);
        $outsider = User::factory()->create();

        $this->actingAs($this->member)->put(route('tasks.assignees.attach', [$task, $outsider]))->assertForbidden();
        $this->assertDatabaseMissing('task_assignees', ['task_id' => $task->id, 'user_id' => $outsider->id]);
    }

    public function test_member_can_set_wip_limit_on_existing_list(): void
    {
        $this->actingAs($this->member)
            ->put(route('lists.update', $this->list), ['name' => $this->list->name, 'wip_limit' => 2])
            ->assertRedirect();

        $this->assertSame(2, $this->list->fresh()->wip_limit);
    }

    public function test_assigning_task_to_self_does_not_create_notification(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);

        $this->actingAs($this->owner)->put(route('tasks.assignees.attach', [$task, $this->owner]))->assertRedirect();
        $this->assertDatabaseHas('task_assignees', ['task_id' => $task->id, 'user_id' => $this->owner->id]);
        $this->assertSame(0, $this->owner->notifications()->count());
    }

    public function test_full_kanban_http_workflow_persists_after_reload(): void
    {
        $owner = User::factory()->create(['password' => 'password123']);
        $assignee = User::factory()->create();

        $this->post(route('login.post'), ['email' => $owner->email, 'password' => 'password123'])
            ->assertRedirect(route('workspaces.index'));

        $this->post(route('workspaces.store'), ['name' => 'E2E Workspace'])->assertRedirect();
        $workspace = Workspace::where('name', 'E2E Workspace')->firstOrFail();

        $this->post(route('workspaces.members.store', $workspace), [
            'email' => $assignee->email,
            'role' => 'member',
        ])->assertRedirect();
        $invite = $assignee->unreadNotifications()->firstOrFail();
        $this->actingAs($assignee)->post(route('notifications.accept', $invite->id))->assertRedirect();
        $this->actingAs($owner);

        $this->post(route('boards.store', $workspace), ['name' => 'E2E Board'])->assertRedirect();
        $board = Board::where('workspace_id', $workspace->id)->where('name', 'E2E Board')->firstOrFail();

        $this->post(route('lists.store', $board), ['name' => 'To do'])->assertRedirect();
        $list = TaskList::where('board_id', $board->id)->where('name', 'To do')->firstOrFail();

        $this->post(route('tasks.store', $list), ['title' => 'First task'])->assertRedirect();
        $this->post(route('tasks.store', $list), ['title' => 'Second task'])->assertRedirect();
        $first = Task::where('title', 'First task')->firstOrFail();
        $second = Task::where('title', 'Second task')->firstOrFail();

        $this->put(route('tasks.assignees.attach', [$first, $assignee]))->assertRedirect();

        $this->patchJson(route('tasks.move', $first), [
            'to_list_id' => $list->id,
            'position' => 1,
        ])->assertOk();

        $this->get(route('boards.show', $board))->assertOk()->assertSee('First task');

        $this->assertDatabaseHas('task_assignees', ['task_id' => $first->id, 'user_id' => $assignee->id]);
        $this->assertSame([$second->id, $first->id], $list->activeTasks()->pluck('id')->all());
    }
}
