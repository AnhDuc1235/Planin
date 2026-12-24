<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
    }

    public function test_task_members_can_view_comments_and_editors_can_add_them(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->admin)
            ->post(route('tasks.comments.store', $task), ['content' => '  A note  '])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'task_id' => $task->id,
            'user_id' => $this->admin->id,
            'content' => 'A note',
        ]);

        $this->actingAs($this->viewer)
            ->get(route('boards.show', ['board' => $task->taskList->board_id, 'task' => $task->id]))
            ->assertOk()
            ->assertSee('A note');

        $this->actingAs($this->viewer)
            ->post(route('tasks.comments.store', $task), ['content' => 'Viewer note'])
            ->assertForbidden();
    }

    public function test_only_comment_author_can_edit_or_delete_it(): void
    {
        $task = $this->makeTask();
        $comment = $task->comments()->create([
            'user_id' => $this->admin->id,
            'content' => 'Original',
        ]);

        $this->actingAs($this->member)
            ->put(route('comments.update', $comment), ['content' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($this->member)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'content' => 'Original']);

        $this->actingAs($this->admin)
            ->put(route('comments.update', $comment), ['content' => 'Changed'])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'content' => 'Changed']);

        $this->actingAs($this->admin)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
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
