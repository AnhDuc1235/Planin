<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class ActivityFeedTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
    }

    public function test_board_and_task_activity_feeds_are_authorized_and_paginated(): void
    {
        $board = $this->makeBoard();
        $list = TaskList::factory()->create(['board_id' => $board->id]);
        $task = Task::factory()->create([
            'task_list_id' => $list->id,
            'user_id' => $this->admin->id,
            'title' => 'Visible task',
        ]);

        foreach (range(1, 21) as $index) {
            ActivityLog::factory()->forTask($task)->create([
                'user_id' => $this->member->id,
                'action' => 'updated',
                'description' => 'Updated task '.$index.'.',
            ]);
        }

        $otherBoard = $this->makeBoard();
        $otherList = TaskList::factory()->create(['board_id' => $otherBoard->id]);
        $otherTask = Task::factory()->create([
            'task_list_id' => $otherList->id,
            'user_id' => $this->admin->id,
            'title' => 'Secret other task',
        ]);
        ActivityLog::factory()->forTask($otherTask)->create([
            'user_id' => $this->member->id,
            'action' => 'updated',
            'description' => 'This belongs to another board.',
        ]);

        $this->actingAs($this->viewer)
            ->getJson(route('boards.activity', $board))
            ->assertOk()
            ->assertJsonCount(20, 'activities')
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('next_page', 2)
            ->assertJsonPath('activities.0.actor', $this->member->name)
            ->assertJsonPath('activities.0.action_label', 'Đã cập nhật')
            ->assertJsonPath('activities.0.target', 'Visible task')
            ->assertJsonPath('activities.0.description', 'Updated task 21.')
            ->assertJsonMissing(['target' => 'Secret other task']);

        $this->getJson(route('tasks.activity', $task))
            ->assertOk()
            ->assertJsonCount(20, 'activities')
            ->assertJsonPath('has_more', true);

        $this->actingAs($this->outsider)
            ->getJson(route('boards.activity', $board))
            ->assertForbidden();

        $this->getJson(route('tasks.activity', $task))->assertForbidden();
    }

    public function test_activity_feeds_return_an_empty_state_payload_for_boards_without_logs(): void
    {
        $board = $this->makeBoard();

        $this->actingAs($this->member)
            ->getJson(route('boards.activity', $board))
            ->assertOk()
            ->assertExactJson([
                'activities' => [],
                'has_more' => false,
                'next_page' => null,
            ]);
    }
}
