<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\TaskList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsBoardFixtures;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use BuildsBoardFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBoardFixtures();
        Storage::fake(Attachment::DISK);
    }

    public function test_user_can_upload_download_and_delete_private_attachment(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->admin)
            ->post(route('tasks.attachments.store', $task), [
                'file' => UploadedFile::fake()->createWithContent('project-notes.txt', 'Private attachment contents'),
            ])
            ->assertRedirect();

        $stored = $task->attachments()->firstOrFail();
        $this->assertSame('project-notes.txt', $stored->file_name);
        $this->assertSame($this->admin->id, $stored->user_id);
        Storage::disk(Attachment::DISK)->assertExists($stored->file_path);

        $this->get(route('attachments.download', $stored))
            ->assertOk()
            ->assertDownload('project-notes.txt');

        $this->delete(route('attachments.destroy', $stored))->assertRedirect();

        $this->assertDatabaseMissing('attachments', ['id' => $stored->id]);
        Storage::disk(Attachment::DISK)->assertMissing($stored->file_path);
    }

    public function test_unsupported_and_oversized_files_are_rejected(): void
    {
        $task = $this->makeTask();

        $this->actingAs($this->admin)
            ->post(route('tasks.attachments.store', $task), [
                'file' => UploadedFile::fake()->createWithContent('script.php', '<?php echo "no";'),
            ])
            ->assertSessionHasErrors('file');

        $this->post(route('tasks.attachments.store', $task), [
            'file' => UploadedFile::fake()->create('large.txt', 10241, 'text/plain'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_viewers_can_read_but_cannot_upload_or_delete_attachments(): void
    {
        $task = $this->makeTask();
        $attachment = $task->attachments()->create([
            'user_id' => $this->admin->id,
            'file_name' => 'read-only.txt',
            'file_path' => 'tasks/' . $task->id . '/read-only.txt',
            'file_size' => 1,
        ]);
        Storage::disk(Attachment::DISK)->put($attachment->file_path, 'contents');

        $this->actingAs($this->viewer)
            ->get(route('boards.show', ['board' => $task->taskList->board_id, 'task' => $task->id]))
            ->assertOk()
            ->assertSee('read-only.txt');

        $this->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('read-only.txt');

        $this->post(route('tasks.attachments.store', $task), [
            'file' => UploadedFile::fake()->createWithContent('blocked.txt', 'contents'),
        ])->assertForbidden();

        $this->delete(route('attachments.destroy', $attachment))->assertForbidden();
        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);
    }

    public function test_missing_stored_file_returns_404_and_can_still_be_deleted(): void
    {
        $task = $this->makeTask();
        $attachment = $task->attachments()->create([
            'user_id' => $this->admin->id,
            'file_name' => 'missing.txt',
            'file_path' => 'tasks/' . $task->id . '/missing.txt',
            'file_size' => 1,
        ]);

        $this->actingAs($this->admin)->get(route('attachments.download', $attachment))->assertNotFound();
        $this->delete(route('attachments.destroy', $attachment))->assertRedirect();
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_users_without_task_visibility_cannot_download_attachments(): void
    {
        $task = $this->makeTask();
        $attachment = $task->attachments()->create([
            'user_id' => $this->admin->id,
            'file_name' => 'secret.txt',
            'file_path' => 'tasks/' . $task->id . '/secret.txt',
            'file_size' => 1,
        ]);

        $this->actingAs($this->outsider)
            ->get(route('attachments.download', $attachment))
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
