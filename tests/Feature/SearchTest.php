<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
    }

    public function test_search_only_returns_tasks_on_accessible_boards_and_active_columns(): void
    {
        $board = $this->makeBoard('workspace', $this->admin, ['name' => 'Visible board']);
        $list = TaskList::factory()->create(['board_id' => $board->id]);
        $visibleTask = Task::factory()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->admin->id,
            'title' => 'Needle visible card',
        ]);

        $privateBoard = $this->makeBoard('private', $this->admin, ['name' => 'Hidden board']);
        $privateList = TaskList::factory()->create(['board_id' => $privateBoard->id]);
        Task::factory()->create([
            'task_list_id' => $privateList->id,
            'user_id' => $this->admin->id,
            'title' => 'Needle private card',
        ]);

        $archivedBoard = $this->makeBoard('workspace', $this->admin, [
            'name' => 'Archived board',
            'archived_at' => now(),
        ]);
        $archivedBoardList = TaskList::factory()->create(['board_id' => $archivedBoard->id]);
        Task::factory()->create([
            'task_list_id' => $archivedBoardList->id,
            'user_id' => $this->admin->id,
            'title' => 'Needle archived board card',
        ]);

        $archivedList = TaskList::factory()->archived()->create(['board_id' => $board->id]);
        Task::factory()->create([
            'task_list_id' => $archivedList->id,
            'user_id' => $this->admin->id,
            'title' => 'Needle archived column card',
        ]);
        Task::factory()->archived()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->admin->id,
            'title' => 'Needle archived card',
        ]);

        $this->actingAs($this->viewer)
            ->get(route('search.index', ['q' => 'Needle']))
            ->assertOk()
            ->assertSee($visibleTask->title)
            ->assertDontSee('Needle private card')
            ->assertDontSee('Needle archived board card')
            ->assertDontSee('Needle archived column card')
            ->assertDontSee('Needle archived card');

        $this->get(route('search.index', ['q' => 'Hidden board']))
            ->assertOk()
            ->assertDontSee(route('boards.show', $privateBoard), false);
    }

    public function test_search_combines_keyword_label_assignee_and_due_date_filters(): void
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);
        $label = Label::factory()->create(['board_id' => $board->id, 'name' => 'Selected label']);
        $otherLabel = Label::factory()->create(['board_id' => $board->id, 'name' => 'Other label']);

        $matchingTask = $this->makeTask($list, 'Filter target with all filters', now()->setTime(12, 0), $label, $this->member2);
        $wrongLabel = $this->makeTask($list, 'Filter target wrong label', now()->setTime(12, 0), $otherLabel, $this->member2);
        $wrongPerson = $this->makeTask($list, 'Filter target wrong person', now()->setTime(12, 0), $label, $this->member);
        $wrongDate = $this->makeTask($list, 'Filter target wrong date', now()->addDay()->setTime(12, 0), $label, $this->member2);

        $this->actingAs($this->member)
            ->get(route('search.index', [
                'q' => 'Filter target',
                'label_id' => $label->id,
                'assignee_id' => $this->member2->id,
                'due' => 'today',
            ]))
            ->assertOk()
            ->assertSee($matchingTask->title)
            ->assertDontSee($wrongLabel->title)
            ->assertDontSee($wrongPerson->title)
            ->assertDontSee($wrongDate->title);
    }

    private function makeTask(TaskList $list, string $title, Carbon $dueDate, Label $label, User $assignee): Task
    {
        $task = Task::factory()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->admin->id,
            'title' => $title,
            'due_date' => $dueDate,
        ]);
        $task->labels()->attach($label);
        $task->assignees()->attach($assignee);

        return $task;
    }
}
