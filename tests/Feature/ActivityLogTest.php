<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Board;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
    }

    public function test_task_activity_records_changes_actor_and_movement_context(): void
    {
        $board = $this->makeBoard();
        $source = TaskList::factory()->create(['board_id' => $board->id]);
        $target = TaskList::factory()->create(['board_id' => $board->id, 'position' => 1]);

        $this->actingAs($this->member)
            ->post(route('tasks.store', $source), ['title' => 'First title'])
            ->assertRedirect();

        $task = Task::where('title', 'First title')->firstOrFail();

        $this->put(route('tasks.update', $task), [
            'title' => 'Updated title',
            'description' => 'Do not copy this private text into activity properties.',
        ])->assertRedirect();

        $updated = ActivityLog::where('task_id', $task->id)->where('action', 'updated')->firstOrFail();
        $this->assertSame($this->member->id, $updated->user_id);
        $this->assertSame(['fields' => ['title', 'description']], $updated->properties);
        $this->assertStringNotContainsString('private text', json_encode($updated->properties));

        $this->patchJson(route('tasks.move', $task), [
            'to_list_id' => $target->id,
            'position' => 0,
        ])->assertOk();

        $this->post(route('tasks.archive', $task))->assertRedirect();
        $this->delete(route('tasks.destroy', $task))->assertRedirect();

        $this->assertSame(
            ['created', 'updated', 'moved', 'archived', 'deleted'],
            ActivityLog::where('task_id', $task->id)->orderBy('id')->pluck('action')->all(),
        );

        $moved = ActivityLog::where('task_id', $task->id)->where('action', 'moved')->firstOrFail();
        $this->assertSame($target->id, $moved->task_list_id);
        $this->assertSame($source->id, $moved->properties['from_task_list_id']);
        $this->assertSame($target->id, $moved->properties['to_task_list_id']);
    }

    public function test_board_and_list_changes_are_logged(): void
    {
        $this->actingAs($this->admin)
            ->post(route('boards.store', $this->workspace), [
                'name' => 'Activity board',
                'background' => Board::defaultBackground(),
                'visibility' => 'workspace',
            ])
            ->assertRedirect();

        $board = Board::where('name', 'Activity board')->firstOrFail();

        $this->put(route('boards.update', $board), [
            'name' => 'Updated activity board',
            'background' => '#123456',
            'visibility' => 'public',
        ])->assertRedirect();

        $this->post(route('lists.store', $board), ['name' => 'First'])->assertRedirect();
        $this->post(route('lists.store', $board), ['name' => 'Second'])->assertRedirect();

        $firstList = TaskList::where('name', 'First')->firstOrFail();
        $secondList = TaskList::where('name', 'Second')->firstOrFail();

        $this->put(route('lists.update', $firstList), ['name' => 'Renamed'])->assertRedirect();
        $this->patchJson(route('lists.move', $firstList), ['position' => 1])->assertOk();
        $this->post(route('lists.archive', $firstList))->assertRedirect();
        $this->delete(route('lists.destroy', $firstList))->assertRedirect();

        $this->post(route('boards.archive', $board))->assertRedirect();
        $this->post(route('boards.restore', $board))->assertRedirect();
        $this->delete(route('boards.destroy', $board))->assertRedirect();

        $this->assertSame(
            ['created', 'updated', 'archived', 'restored', 'deleted'],
            ActivityLog::where('board_id', $board->id)->whereNull('task_list_id')
                ->whereNull('task_id')->orderBy('id')->pluck('action')->all(),
        );
        $this->assertSame(
            ['created', 'updated', 'moved', 'archived', 'deleted'],
            ActivityLog::where('task_list_id', $firstList->id)->orderBy('id')->pluck('action')->all(),
        );
        $this->assertDatabaseHas('activity_logs', [
            'task_list_id' => $secondList->id,
            'user_id' => $this->admin->id,
            'action' => 'created',
        ]);
    }

    public function test_workspace_membership_changes_are_logged_with_actor_and_safe_metadata(): void
    {
        $invitee = User::factory()->create(['email' => 'invitee@example.test']);
        $leavingMember = User::factory()->create(['email' => 'leaver@example.test']);

        $this->actingAs($this->admin)
            ->post(route('workspaces.members.store', $this->workspace), [
                'email' => $invitee->email,
                'role' => 'member',
            ])->assertRedirect();
        $invite1 = $invitee->unreadNotifications()->firstOrFail();
        $this->actingAs($invitee)->post(route('notifications.accept', $invite1->id))->assertRedirect();

        $this->actingAs($this->admin)->put(route('workspaces.members.update', [$this->workspace, $invitee]), ['role' => 'viewer'])->assertRedirect();
        $this->actingAs($this->admin)->delete(route('workspaces.members.destroy', [$this->workspace, $invitee]))->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('workspaces.members.store', $this->workspace), [
                'email' => $leavingMember->email,
                'role' => 'member',
            ])->assertRedirect();
        $invite2 = $leavingMember->unreadNotifications()->firstOrFail();
        $this->actingAs($leavingMember)->post(route('notifications.accept', $invite2->id))->assertRedirect();
        $this->actingAs($leavingMember)->post(route('workspaces.leave', $this->workspace))->assertRedirect();

        $logs = ActivityLog::where('workspace_id', $this->workspace->id)->orderBy('id')->get();
        $this->assertSame(
            ['member_added', 'role_changed', 'member_removed', 'member_added', 'member_left'],
            $logs->pluck('action')->all(),
        );
        $this->assertStringNotContainsString('invitee@example.test', json_encode($logs[0]->properties));
    }

    public function test_workspace_creation_logs_its_initial_owner_membership(): void
    {
        $this->actingAs($this->outsider)
            ->post(route('workspaces.store'), ['name' => 'New workspace'])
            ->assertRedirect();

        $workspace = Workspace::where('name', 'New workspace')->firstOrFail();
        $log = ActivityLog::where('workspace_id', $workspace->id)->firstOrFail();

        $this->assertSame('member_added', $log->action);
        $this->assertSame($this->outsider->id, $log->user_id);
    }

    public function test_rejected_cross_board_move_does_not_create_activity(): void
    {
        $sourceBoard = $this->makeBoard();
        $targetBoard = $this->makeBoard();
        $source = TaskList::factory()->create(['board_id' => $sourceBoard->id]);
        $target = TaskList::factory()->create(['board_id' => $targetBoard->id]);
        $task = Task::factory()->create(['task_list_id' => $source->id, 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->patchJson(route('tasks.move', $task), ['to_list_id' => $target->id, 'position' => 0])
            ->assertUnprocessable();

        $this->assertDatabaseCount('activity_logs', 0);
        $this->assertSame($source->id, $task->fresh()->task_list_id);
    }

    public function test_reordering_a_task_inside_its_column_does_not_log_a_column_move(): void
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);
        $first = Task::factory()->create(['task_list_id' => $list->id, 'user_id' => $this->admin->id, 'position' => 0]);
        Task::factory()->create(['task_list_id' => $list->id, 'user_id' => $this->admin->id, 'position' => 1]);

        $this->actingAs($this->admin)
            ->patchJson(route('tasks.move', $first), ['to_list_id' => $list->id, 'position' => 1])
            ->assertOk();

        $this->assertDatabaseMissing('activity_logs', ['task_id' => $first->id, 'action' => 'moved']);
    }
}
