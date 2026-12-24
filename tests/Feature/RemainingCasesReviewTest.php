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

        $this->assertDatabaseHas('workspaces', [
            'id' => $this->workspace->id,
            'deleted_at' => null,
        ]);
    }

    public function test_viewer_cannot_change_member_role(): void
    {
        $this->actingAs($this->viewer)
            ->put(route('workspaces.members.update', [$this->workspace, $this->member]), [
                'role' => 'admin',
            ])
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
            ->putJson(route('lists.update', $this->list), ['name' => 'Đang thực hiện'])
            ->assertOk()
            ->assertJsonPath('list.name', 'Đang thực hiện');

        $this->assertSame('Đang thực hiện', $this->list->fresh()->name);
    }

    public function test_viewer_cannot_create_list(): void
    {
        $this->actingAs($this->viewer)
            ->postJson(route('lists.store', $this->board), ['name' => 'Không được phép'])
            ->assertForbidden();

        $this->assertDatabaseMissing('task_lists', [
            'board_id' => $this->board->id,
            'name' => 'Không được phép',
        ]);
    }

    public function test_member_can_archive_and_delete_list(): void
    {
        $archived = TaskList::factory()->create(['board_id' => $this->board->id, 'position' => 1]);
        $deleted = TaskList::factory()->create(['board_id' => $this->board->id, 'position' => 2]);

        $this->actingAs($this->member)
            ->postJson(route('lists.archive', $archived))
            ->assertNoContent();
        $this->assertNotNull($archived->fresh()->archived_at);

        $this->actingAs($this->member)
            ->deleteJson(route('lists.destroy', $deleted))
            ->assertNoContent();
        $this->assertSoftDeleted('task_lists', ['id' => $deleted->id]);
    }

    public function test_task_detail_endpoint_returns_modal_fields(): void
    {
        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'title' => 'Modal thẻ',
            'description' => 'Mô tả chi tiết',
        ]);

        $this->actingAs($this->viewer)
            ->getJson(route('tasks.show', $task))
            ->assertOk()
            ->assertJsonPath('task.title', 'Modal thẻ')
            ->assertJsonPath('task.description', 'Mô tả chi tiết')
            ->assertJsonPath('task.list.id', $this->list->id);
    }

    public function test_member_can_update_task_fields(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);

        $this->actingAs($this->member)
            ->putJson(route('tasks.update', $task), [
                'title' => 'Tiêu đề mới',
                'description' => 'Nội dung mới',
                'due_date' => '2026-12-30T15:00',
                'completed' => true,
            ])
            ->assertOk()
            ->assertJsonPath('task.title', 'Tiêu đề mới')
            ->assertJsonPath('task.description', 'Nội dung mới')
            ->assertJsonPath('task.completed_at', fn ($value) => $value !== null);

        $this->assertSame('Tiêu đề mới', $task->fresh()->title);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_viewer_cannot_update_task(): void
    {
        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'title' => 'Giữ nguyên',
        ]);

        $this->actingAs($this->viewer)
            ->putJson(route('tasks.update', $task), ['title' => 'Không hợp lệ'])
            ->assertForbidden();

        $this->assertSame('Giữ nguyên', $task->fresh()->title);
    }

    public function test_member_can_archive_and_delete_task(): void
    {
        $archived = Task::factory()->create(['task_list_id' => $this->list->id]);
        $deleted = Task::factory()->create(['task_list_id' => $this->list->id]);

        $this->actingAs($this->member)
            ->postJson(route('tasks.archive', $archived))
            ->assertNoContent();
        $this->assertNotNull($archived->fresh()->archived_at);

        $this->actingAs($this->member)
            ->deleteJson(route('tasks.destroy', $deleted))
            ->assertNoContent();
        $this->assertSoftDeleted('tasks', ['id' => $deleted->id]);
    }

    public function test_member_can_create_update_and_delete_label(): void
    {
        $response = $this->actingAs($this->member)
            ->postJson(route('labels.store', $this->board), [
                'name' => 'Ưu tiên',
                'color' => '#aabbcc',
            ])
            ->assertCreated()
            ->assertJsonPath('label.color', '#AABBCC');

        $labelId = $response->json('label.id');
        $label = Label::findOrFail($labelId);

        $this->putJson(route('labels.update', $label), [
            'name' => 'Khẩn cấp',
            'color' => '#FF0000',
        ])->assertOk()->assertJsonPath('label.name', 'Khẩn cấp');

        $this->deleteJson(route('labels.destroy', $label))->assertNoContent();
        $this->assertDatabaseMissing('labels', ['id' => $labelId]);
    }

    public function test_member_can_attach_and_detach_label_from_task(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);
        $label = Label::factory()->create(['board_id' => $this->board->id]);

        $this->actingAs($this->member)
            ->putJson(route('tasks.labels.attach', [$task, $label]))
            ->assertNoContent();
        $this->assertDatabaseHas('task_labels', [
            'task_id' => $task->id,
            'label_id' => $label->id,
        ]);

        $this->deleteJson(route('tasks.labels.detach', [$task, $label]))
            ->assertNoContent();
        $this->assertDatabaseMissing('task_labels', [
            'task_id' => $task->id,
            'label_id' => $label->id,
        ]);
    }

    public function test_member_cannot_assign_task_to_non_workspace_user(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);
        $outsider = User::factory()->create();

        $this->actingAs($this->member)
            ->putJson(route('tasks.assignees.attach', [$task, $outsider]))
            ->assertForbidden();

        $this->assertDatabaseMissing('task_assignees', [
            'task_id' => $task->id,
            'user_id' => $outsider->id,
        ]);
    }

    public function test_member_can_set_wip_limit_on_existing_list(): void
    {
        $this->actingAs($this->member)
            ->putJson(route('lists.update', $this->list), [
                'name' => $this->list->name,
                'wip_limit' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('list.wip_limit', 2);

        $this->assertSame(2, $this->list->fresh()->wip_limit);
    }

    public function test_assigning_task_to_self_does_not_create_notification(): void
    {
        $task = Task::factory()->create(['task_list_id' => $this->list->id]);

        $this->actingAs($this->owner)
            ->putJson(route('tasks.assignees.attach', [$task, $this->owner]))
            ->assertNoContent();

        $this->assertDatabaseHas('task_assignees', [
            'task_id' => $task->id,
            'user_id' => $this->owner->id,
        ]);
        $this->assertSame(0, $this->owner->notifications()->count());
    }

    public function test_full_kanban_http_workflow_persists_after_reload(): void
    {
        $owner = User::factory()->create(['password' => 'password123']);
        $assignee = User::factory()->create();

        $this->post(route('login.post'), [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertRedirect(route('workspaces.index'));

        $this->post(route('workspaces.store'), ['name' => 'E2E Workspace'])
            ->assertRedirect();
        $workspace = Workspace::where('name', 'E2E Workspace')->firstOrFail();

        $this->post(route('workspaces.members.store', $workspace), [
            'email' => $assignee->email,
            'role' => 'member',
        ])->assertRedirect();

        $this->post(route('boards.store', $workspace), ['name' => 'E2E Board'])
            ->assertRedirect();
        $board = Board::where('workspace_id', $workspace->id)
            ->where('name', 'E2E Board')
            ->firstOrFail();

        $listResponse = $this->postJson(route('lists.store', $board), ['name' => 'To do'])
            ->assertCreated();
        $list = TaskList::findOrFail($listResponse->json('list.id'));

        $firstResponse = $this->postJson(route('tasks.store', $list), ['title' => 'First task'])
            ->assertCreated();
        $first = Task::findOrFail($firstResponse->json('task.id'));
        $secondResponse = $this->postJson(route('tasks.store', $list), ['title' => 'Second task'])
            ->assertCreated();
        $second = Task::findOrFail($secondResponse->json('task.id'));

        $this->putJson(route('tasks.assignees.attach', [$first, $assignee]))
            ->assertNoContent();

        $this->patchJson(route('tasks.move', $first), [
            'to_list_id' => $list->id,
            'position' => 1,
        ])->assertOk();

        $this->get(route('boards.show', $board))->assertOk();

        $this->assertDatabaseHas('task_assignees', [
            'task_id' => $first->id,
            'user_id' => $assignee->id,
        ]);
        $this->assertSame(
            [$second->id, $first->id],
            $list->activeTasks()->pluck('id')->all(),
        );
    }
}
