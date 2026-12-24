<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class ArchivedItemsTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
    }

    public function test_archive_page_shows_archived_lists_and_cards(): void
    {
        $board = $this->makeBoard();
        $archivedList = TaskList::factory()->archived()->create(['board_id' => $board->id]);
        $hiddenArchivedCard = Task::factory()->archived()->create([
            'task_list_id' => $archivedList->id,
            'user_id' => $this->admin->id,
            'title' => 'Card in archived column',
        ]);
        $activeList = TaskList::factory()->create(['board_id' => $board->id]);
        Task::factory()->archived()->create([
            'task_list_id' => $activeList->id,
            'user_id' => $this->admin->id,
            'title' => 'Card in active column',
        ]);

        $this->actingAs($this->admin)
            ->get(route('boards.archived-items', $board))
            ->assertOk()
            ->assertSee($archivedList->name)
            ->assertSee($hiddenArchivedCard->title)
            ->assertSee('Card in active column')
            ->assertSee('khôi phục cột trước khi khôi phục thẻ');
    }

    public function test_list_and_card_restore_enforces_parent_order_and_appends_to_end(): void
    {
        $board = $this->makeBoard();
        $activeList = TaskList::factory()->create([
            'board_id' => $board->id,
            'position' => 0,
        ]);
        $archivedList = TaskList::factory()->archived()->create([
            'board_id' => $board->id,
            'position' => 5,
        ]);
        $archivedCardInArchivedList = Task::factory()->archived()->create([
            'task_list_id' => $archivedList->id,
            'user_id' => $this->admin->id,
            'position' => 4,
        ]);
        $activeCard = Task::factory()->create([
            'task_list_id' => $activeList->id,
            'user_id' => $this->admin->id,
            'position' => 0,
        ]);
        $archivedCard = Task::factory()->archived()->create([
            'task_list_id' => $activeList->id,
            'user_id' => $this->admin->id,
            'position' => 7,
        ]);

        $this->actingAs($this->admin)
            ->post(route('tasks.restore', $archivedCardInArchivedList))
            ->assertForbidden();

        $this->post(route('lists.restore', $archivedList))
            ->assertRedirect(route('boards.archived-items', $board));
        $this->assertNull($archivedList->fresh()->archived_at);
        $this->assertSame(6, $archivedList->fresh()->position);

        $this->post(route('tasks.restore', $archivedCard))
            ->assertRedirect(route('boards.archived-items', $board));
        $this->assertNull($archivedCard->fresh()->archived_at);
        $this->assertSame(8, $archivedCard->fresh()->position);
        $this->assertSame(0, $activeCard->fresh()->position);

        $this->assertDatabaseHas('activity_logs', [
            'task_list_id' => $archivedList->id,
            'action' => 'restored',
            'user_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'task_id' => $archivedCard->id,
            'action' => 'restored',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_viewer_cannot_open_archive_page_or_restore_an_item(): void
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);
        $task = Task::factory()->archived()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->viewer)
            ->get(route('boards.archived-items', $board))
            ->assertForbidden();

        $this->post(route('tasks.restore', $task))->assertForbidden();
    }

    public function test_archived_board_prevents_restoring_its_lists_and_cards(): void
    {
        $board = $this->makeBoard('workspace', $this->admin, ['archived_at' => now()]);
        $list = TaskList::factory()->archived()->create(['board_id' => $board->id]);
        $task = Task::factory()->archived()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('lists.restore', $list))
            ->assertForbidden();

        $this->post(route('tasks.restore', $task))->assertForbidden();
    }
}
