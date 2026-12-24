<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;
    private Board $board;
    private TaskList $list;
    private User $owner;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id]);
        $this->workspace->members()->attach([
            $this->owner->id => ['role' => 'admin'],
            $this->member->id => ['role' => 'member'],
        ]);
        $this->board = Board::factory()->create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->owner->id,
            'visibility' => 'workspace',
        ]);
        $this->list = TaskList::factory()->create([
            'board_id' => $this->board->id,
            'position' => 0,
            'wip_limit' => 1,
        ]);
    }

    public function test_wip_limit_blocks_creating_a_second_task(): void
    {
        Task::factory()->create([
            'task_list_id' => $this->list->id,
            'position' => 0,
        ]);

        $this->actingAs($this->member)
            ->postJson(route('tasks.store', $this->list), ['title' => 'Thẻ thứ hai'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_wip_limit_blocks_moving_task_between_lists(): void
    {
        $source = TaskList::factory()->create([
            'board_id' => $this->board->id,
            'position' => 1,
        ]);
        $task = Task::factory()->create([
            'task_list_id' => $source->id,
            'position' => 0,
        ]);
        Task::factory()->create([
            'task_list_id' => $this->list->id,
            'position' => 0,
        ]);

        $this->actingAs($this->member)
            ->patchJson(route('tasks.move', $task), [
                'to_list_id' => $this->list->id,
                'position' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('to_list_id');
    }

    public function test_task_list_and_board_can_be_duplicated(): void
    {
        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'title' => 'Thẻ gốc',
            'position' => 0,
        ]);

        $this->actingAs($this->owner)
            ->postJson(route('lists.duplicate', $this->list))
            ->assertCreated();

        $this->assertDatabaseHas('task_lists', [
            'board_id' => $this->board->id,
            'name' => $this->list->name . ' (bản sao)',
        ]);
        $this->assertDatabaseHas('tasks', ['title' => 'Thẻ gốc']);

        $this->actingAs($this->owner)
            ->post(route('boards.duplicate', $this->board))
            ->assertRedirect();

        $this->assertDatabaseHas('boards', [
            'workspace_id' => $this->workspace->id,
            'name' => $this->board->name . ' (bản sao)',
        ]);
    }

    public function test_task_duplicate_is_added_to_the_same_list(): void
    {
        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'title' => 'Thẻ gốc',
            'position' => 0,
        ]);

        $this->list->forceFill(['wip_limit' => null])->save();

        $this->actingAs($this->member)
            ->postJson(route('tasks.duplicate', $task))
            ->assertCreated();

        $this->assertDatabaseHas('tasks', [
            'task_list_id' => $this->list->id,
            'title' => 'Thẻ gốc (bản sao)',
        ]);
    }

    public function test_assigning_task_creates_database_notification_and_snapshot_is_available(): void
    {
        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'position' => 0,
        ]);
        $this->list->forceFill(['wip_limit' => null])->save();

        $this->actingAs($this->owner)
            ->putJson(route('tasks.assignees.attach', [$task, $this->member]))
            ->assertNoContent();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->member->id,
            'notifiable_type' => User::class,
        ]);

        $this->actingAs($this->member)
            ->getJson(route('boards.snapshot', $this->board))
            ->assertOk()
            ->assertJsonStructure(['props' => ['board', 'lists']]);
    }

    public function test_viewer_cannot_duplicate_task_list_or_board(): void
    {
        $viewer = User::factory()->create();
        $this->workspace->members()->attach($viewer->id, ['role' => 'viewer']);

        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'position' => 0,
        ]);

        $this->actingAs($viewer)
            ->postJson(route('tasks.duplicate', $task))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->postJson(route('lists.duplicate', $this->list))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('boards.duplicate', $this->board))
            ->assertForbidden();
    }

    public function test_removing_wip_limit_allows_creating_task(): void
    {
        Task::factory()->create([
            'task_list_id' => $this->list->id,
            'position' => 0,
        ]);

        $this->actingAs($this->owner)
            ->putJson(route('lists.update', $this->list), [
                'name' => $this->list->name,
                'wip_limit' => null,
            ])
            ->assertOk();

        $this->actingAs($this->member)
            ->postJson(route('tasks.store', $this->list), ['title' => 'Thẻ sau khi bỏ WIP'])
            ->assertCreated();

        $this->assertDatabaseHas('tasks', [
            'task_list_id' => $this->list->id,
            'title' => 'Thẻ sau khi bỏ WIP',
        ]);
    }

    public function test_wip_limit_must_be_a_positive_integer(): void
    {
        $this->actingAs($this->owner)
            ->putJson(route('lists.update', $this->list), [
                'name' => $this->list->name,
                'wip_limit' => 0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('wip_limit');
    }

    public function test_member_can_create_list_without_wip_limit(): void
    {
        $this->actingAs($this->member)
            ->postJson(route('lists.store', $this->board), [
                'name' => 'Cột mới',
            ])
            ->assertCreated()
            ->assertJsonPath('list.name', 'Cột mới')
            ->assertJsonPath('list.wip_limit', null);

        $this->assertDatabaseHas('task_lists', [
            'board_id' => $this->board->id,
            'name' => 'Cột mới',
            'wip_limit' => null,
        ]);
    }

    public function test_member_can_create_list_with_wip_limit(): void
    {
        $this->actingAs($this->member)
            ->postJson(route('lists.store', $this->board), [
                'name' => 'Cột giới hạn',
                'wip_limit' => 3,
            ])
            ->assertCreated()
            ->assertJsonPath('list.wip_limit', 3);

        $this->assertDatabaseHas('task_lists', [
            'board_id' => $this->board->id,
            'name' => 'Cột giới hạn',
            'wip_limit' => 3,
        ]);
    }

    public function test_duplicate_assignment_does_not_create_duplicate_notification(): void
    {
        $task = Task::factory()->create([
            'task_list_id' => $this->list->id,
            'position' => 0,
        ]);
        $this->list->forceFill(['wip_limit' => null])->save();

        $this->actingAs($this->owner)
            ->putJson(route('tasks.assignees.attach', [$task, $this->member]))
            ->assertNoContent();

        $this->actingAs($this->owner)
            ->putJson(route('tasks.assignees.attach', [$task, $this->member]))
            ->assertNoContent();

        $this->assertSame(
            1,
            $this->member->notifications()
                ->where('type', 'App\\Notifications\\TaskAssignedNotification')
                ->count(),
        );
    }

    public function test_snapshot_forbid_user_outside_workspace(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->getJson(route('boards.snapshot', $this->board))
            ->assertForbidden();
    }
}
