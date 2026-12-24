<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AttachmentService
{
    public const DISK = 'attachments';

    public function upload(Task $task, User $user, UploadedFile $file): Attachment
    {
        $size = $file->getSize();
        if (! is_int($size)) {
            throw new RuntimeException('Unable to determine the uploaded file size.');
        }

        $path = $file->store('tasks/'.$task->getKey(), self::DISK);
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store the uploaded attachment.');
        }

        try {
            return $task->attachments()->create([
                'user_id' => $user->getKey(),
                'file_name' => $this->displayName($file),
                'file_path' => $path,
                'file_size' => intdiv($size + 1023, 1024),
            ]);
        } catch (Throwable $exception) {
            if (! Storage::disk(self::DISK)->delete($path)) {
                throw new RuntimeException('Unable to clean up an attachment after its database record failed.', 0, $exception);
            }

            throw $exception;
        }
    }

    public function delete(Attachment $attachment): void
    {
        $disk = Storage::disk(self::DISK);

        if ($disk->exists($attachment->file_path) && ! $disk->delete($attachment->file_path)) {
            throw new RuntimeException('Unable to delete the stored attachment.');
        }

        $attachment->delete();
    }

    private function displayName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = mb_substr(trim($name), 0, 255, 'UTF-8');

        return $name === '' ? 'attachment' : $name;
    }
}
