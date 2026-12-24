<?php

namespace Tests\Feature;

use App\Models\Checklist;
use App\Models\ChecklistItem;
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

    public function test_multiple_checklists_and_items_can_be_managed(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->admin)
            ->post(route('tasks.checklists.store', $task), ['title' => '  Setup  '])
            ->assertRedirect();

        $this->post(route('tasks.checklists.store', $task), ['title' => 'Review'])->assertRedirect();

        $first = Checklist::where('title', 'Setup')->firstOrFail();
        $second = Checklist::where('title', 'Review')->firstOrFail();

        $this->post(route('checklists.items.store', $first), ['content' => 'Install dependencies'])->assertRedirect();
        $this->post(route('checklists.items.store', $second), ['content' => 'Review changes'])->assertRedirect();
        $this->post(route('checklists.items.store', $second), ['content' => 'Run checks'])->assertRedirect();

        $firstItem = ChecklistItem::where('checklist_id', $first->id)->firstOrFail();

        $this->put(route('checklist-items.update', $firstItem), [
            'content' => 'Install project dependencies',
            'is_completed' => true,
        ])->assertRedirect();

        $this->put(route('checklists.update', $first), ['title' => 'Prepare'])->assertRedirect();

        $this->assertDatabaseHas('checklists', ['id' => $first->id, 'title' => 'Prepare']);
        $this->assertDatabaseHas('checklist_items', [
            'id' => $firstItem->id,
            'content' => 'Install project dependencies',
            'is_completed' => true,
        ]);

        $this->get(route('boards.show', ['board' => $task->taskList->board_id, 'task' => $task->id]))
            ->assertOk()
            ->assertSee('Prepare')
            ->assertSee('Install project dependencies');

        $this->delete(route('checklist-items.destroy', $firstItem))->assertRedirect();
        $this->delete(route('checklists.destroy', $first))->assertRedirect();

        $this->assertDatabaseMissing('checklist_items', ['id' => $firstItem->id]);
        $this->assertDatabaseMissing('checklists', ['id' => $first->id]);
        $this->assertDatabaseHas('checklists', ['id' => $second->id, 'task_id' => $task->id]);
    }

    public function test_viewers_can_read_but_cannot_change_checklists_or_items(): void
    {
        $task = $this->makeTask();
        $checklist = $task->checklists()->create(['title' => 'Read-only', 'position' => 0]);
        $item = $checklist->items()->create(['content' => 'Existing item', 'position' => 0]);

        $this->actingAs($this->viewer)
            ->get(route('boards.show', ['board' => $task->taskList->board_id, 'task' => $task->id]))
            ->assertOk()
            ->assertSee('Read-only');

        $this->post(route('tasks.checklists.store', $task), ['title' => 'No access'])->assertForbidden();
        $this->put(route('checklists.update', $checklist), ['title' => 'No access'])->assertForbidden();
        $this->delete(route('checklists.destroy', $checklist))->assertForbidden();
        $this->post(route('checklists.items.store', $checklist), ['content' => 'No access'])->assertForbidden();
        $this->put(route('checklist-items.update', $item), ['is_completed' => true])->assertForbidden();
        $this->delete(route('checklist-items.destroy', $item))->assertForbidden();

        $this->assertDatabaseHas('checklist_items', ['id' => $item->id, 'is_completed' => false]);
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
