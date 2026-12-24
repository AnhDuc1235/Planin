<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Quản lý Tệp đính kèm của thẻ (lưu trên disk riêng tư, chỉ tải xuống qua route có kiểm tra quyền).
 */
class AttachmentController extends Controller
{
    private const MAX_SIZE_KB = 10240;

    private const ALLOWED_TYPES = [
        'csv', 'doc', 'docx', 'gif', 'jpeg', 'jpg', 'pdf',
        'png', 'ppt', 'pptx', 'txt', 'webp', 'xls', 'xlsx', 'zip',
    ];

    public function store(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'file' => [
                'required',
                'file',
                File::types(self::ALLOWED_TYPES)->max(self::MAX_SIZE_KB),
                'extensions:' . implode(',', self::ALLOWED_TYPES),
            ],
        ], [
            'file.required' => 'Vui lòng chọn tệp cần tải lên.',
            'file.file' => 'Tệp tải lên không hợp lệ.',
            'file.extensions' => 'Loại tệp này không được hỗ trợ.',
        ]);

        /** @var UploadedFile $file */
        $file = $data['file'];
        $path = $file->store('tasks/' . $task->getKey(), Attachment::DISK);

        try {
            $fileName = $this->cleanFileName($file);
            $task->attachments()->create([
                'user_id' => $request->user()->getKey(),
                'file_name' => $fileName,
                'file_path' => $path,
                'file_size' => intdiv((int) $file->getSize() + 1023, 1024),
            ]);
        } catch (Throwable $exception) {
            Storage::disk(Attachment::DISK)->delete($path);
            throw $exception;
        }

        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã đính kèm tệp "' . $fileName . '" vào thẻ "' . $task->title . '".',
        );

        $task->loadMissing('taskList');
        $params = ['board' => $task->taskList->board_id, 'task' => $task->getKey()];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params)
            ->with('success', 'Đã tải tệp đính kèm lên.');
    }

    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        $task = $attachment->task()->first();
        abort_unless($task instanceof Task, 403);
        $this->authorize('view', $task);

        $disk = Storage::disk(Attachment::DISK);
        abort_unless($disk->exists($attachment->file_path), 404);

        if ($request->boolean('inline')) {
            return $disk->response($attachment->file_path, $attachment->file_name, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($attachment->file_path, $attachment->file_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Attachment $attachment): RedirectResponse
    {
        $task = $attachment->task()->first();
        abort_unless($task instanceof Task, 403);
        $this->authorize('update', $task);

        $disk = Storage::disk(Attachment::DISK);
        if ($disk->exists($attachment->file_path)) {
            $disk->delete($attachment->file_path);
        }

        $fileName = $attachment->file_name;
        $attachment->delete();
        ActivityLog::notifyTaskMembers(
            $request->user(),
            $task,
            $request->user()->name . ' đã xóa tệp "' . $fileName . '" khỏi thẻ "' . $task->title . '".',
        );
        $task->loadMissing('taskList');
        $params = ['board' => $task->taskList->board_id, 'task' => $task->getKey()];
        if ($request->input('mode') === 'edit') {
            $params['mode'] = 'edit';
        }

        return redirect()->route('boards.show', $params)
            ->with('success', 'Đã xóa tệp đính kèm.');
    }

    private function cleanFileName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = mb_substr(trim($name), 0, 255, 'UTF-8');

        return $name === '' ? 'attachment' : $name;
    }
}
