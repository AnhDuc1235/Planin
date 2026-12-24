<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class ChecklistTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
    }

    public function test_task_without_checklists_returns_an_empty_list(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->admin)
            ->getJson(route('tasks.checklists.index', $task))
            ->assertOk()
            ->assertExactJson(['checklists' => []]);
    }

    public function test_empty_checklist_has_no_items_or_progress(): void
    {
        $task = $this->makeTask();
        $task->checklists()->create(['title' => 'Empty', 'position' => 0]);

        $this->actingAs($this->admin)
            ->getJson(route('tasks.checklists.index', $task))
            ->assertOk()
            ->assertJsonCount(1, 'checklists')
            ->assertJsonCount(0, 'checklists.0.items');

        $this->getJson(route('tasks.show', $task))
            ->assertOk()
            ->assertJsonPath('task.checklists_count', 1)
            ->assertJsonPath('task.checklist_items_count', 0)
            ->assertJsonPath('task.completed_checklist_items_count', 0);
    }

    public function test_multiple_checklists_and_items_can_be_managed(): void
    {
        $task = $this->makeTask();

        $first = $this->actingAs($this->admin)
            ->postJson(route('tasks.checklists.store', $task), ['title' => '  Setup  '])
            ->assertCreated()
            ->assertJsonPath('checklist.title', 'Setup')
            ->json('checklist');

        $second = $this->postJson(route('tasks.checklists.store', $task), ['title' => 'Review'])
            ->assertCreated()
            ->json('checklist');

        $firstItem = $this->postJson(route('checklists.items.store', $first['id']), ['content' => 'Install dependencies'])
            ->assertCreated()
            ->assertJsonPath('item.position', 0)
            ->json('item');

        $this->postJson(route('checklists.items.store', $second['id']), ['content' => 'Review changes'])
            ->assertCreated()
            ->assertJsonPath('item.position', 0);

        $this->postJson(route('checklists.items.store', $second['id']), ['content' => 'Run checks'])
            ->assertCreated()
            ->assertJsonPath('item.position', 1);

        $this->putJson(route('checklist-items.update', $firstItem['id']), [
            'content' => 'Install project dependencies',
            'is_completed' => true,
        ])->assertOk()
            ->assertJsonPath('item.content', 'Install project dependencies')
            ->assertJsonPath('item.is_completed', true);

        $this->putJson(route('checklists.update', $first['id']), ['title' => 'Prepare'])
            ->assertOk()
            ->assertJsonPath('checklist.title', 'Prepare');

        $this->getJson(route('tasks.checklists.index', $task))
            ->assertOk()
            ->assertJsonCount(2, 'checklists')
            ->assertJsonCount(1, 'checklists.0.items')
            ->assertJsonCount(2, 'checklists.1.items');

        $this->getJson(route('tasks.show', $task))
            ->assertOk()
            ->assertJsonPath('task.checklists_count', 2)
            ->assertJsonPath('task.checklist_items_count', 3)
            ->assertJsonPath('task.completed_checklist_items_count', 1);

        $this->deleteJson(route('checklist-items.destroy', $firstItem['id']))->assertNoContent();
        $this->deleteJson(route('checklists.destroy', $first['id']))->assertNoContent();

        $this->assertDatabaseMissing('checklist_items', ['id' => $firstItem['id']]);
        $this->assertDatabaseMissing('checklists', ['id' => $first['id']]);
        $this->assertDatabaseHas('checklists', ['id' => $second['id'], 'task_id' => $task->id]);

        $this->getJson(route('tasks.show', $task))
            ->assertJsonPath('task.checklists_count', 1)
            ->assertJsonPath('task.checklist_items_count', 2)
            ->assertJsonPath('task.completed_checklist_items_count', 0);
    }

    public function test_viewers_can_read_but_cannot_change_checklists_or_items(): void
    {
        $task = $this->makeTask();
        $checklist = $task->checklists()->create(['title' => 'Read-only', 'position' => 0]);
        $item = $checklist->items()->create(['content' => 'Existing item', 'position' => 0]);

        $this->actingAs($this->viewer)
            ->getJson(route('tasks.checklists.index', $task))
            ->assertOk();

        $this->postJson(route('tasks.checklists.store', $task), ['title' => 'No access'])->assertForbidden();
        $this->putJson(route('checklists.update', $checklist), ['title' => 'No access'])->assertForbidden();
        $this->deleteJson(route('checklists.destroy', $checklist))->assertForbidden();
        $this->postJson(route('checklists.items.store', $checklist), ['content' => 'No access'])->assertForbidden();
        $this->putJson(route('checklist-items.update', $item), ['is_completed' => true])->assertForbidden();
        $this->deleteJson(route('checklist-items.destroy', $item))->assertForbidden();

        $this->assertDatabaseHas('checklist_items', ['id' => $item->id, 'is_completed' => false]);
    }

    public function test_users_without_task_visibility_cannot_read_checklists(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->outsider)
            ->getJson(route('tasks.checklists.index', $task))
            ->assertForbidden();
    }

    private function makeTask(): Task
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);

        return Task::factory()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->admin->id,
        ]);
    }
}
