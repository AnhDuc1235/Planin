<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments)
    {
    }

    public function index(Task $task): JsonResponse
    {
        $this->authorize('viewAny', [Attachment::class, $task]);

        $attachments = $task->attachments()
            ->with('user:id,name')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Attachment $attachment) => $this->payload($attachment));

        return response()->json(['attachments' => $attachments]);
    }

    public function store(StoreAttachmentRequest $request, Task $task): JsonResponse
    {
        $user = $request->user();
        $file = $request->validated('file');
        abort_unless($user instanceof User, 401);
        abort_unless($file instanceof UploadedFile, 422);

        $attachment = $this->attachments->upload($task, $user, $file);
        $attachment->load('user:id,name');

        return response()->json(['attachment' => $this->payload($attachment)], 201);
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment);

        $disk = Storage::disk(AttachmentService::DISK);
        abort_unless($disk->exists($attachment->file_path), 404);

        return $disk->download($attachment->file_path, $attachment->file_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Attachment $attachment): Response
    {
        $this->authorize('delete', $attachment);
        $this->attachments->delete($attachment);

        return response()->noContent();
    }

    private function payload(Attachment $attachment): array
    {
        return [
            'id' => $attachment->getKey(),
            'file_name' => $attachment->file_name,
            'file_size' => $attachment->file_size,
            'created_at' => $attachment->created_at?->toIso8601String(),
            'download_url' => route('attachments.download', $attachment),
            'user' => [
                'id' => $attachment->user->getKey(),
                'name' => $attachment->user->name,
            ],
        ];
    }
}
