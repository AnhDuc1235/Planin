<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CommentController extends Controller
{
    /** List comments for a task the user can view. */
    public function index(Task $task): JsonResponse
    {
        $this->authorize('viewAny', [Comment::class, $task]);

        $comments = $task->comments()
            ->with('user:id,name')
            ->orderBy('created_at')
            ->get();

        return response()->json(['comments' => $comments]);
    }

    /** Add a comment to a task. */
    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('create', [Comment::class, $task]);

        if (is_string($request->input('content'))) {
            $request->merge(['content' => trim($request->input('content'))]);
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:10000'],
        ]);

        $user = $request->user();
        abort_if($user === null, 401);

        $comment = $task->comments()->create([
            'user_id' => $user->getAuthIdentifier(),
            'content' => $validated['content'],
        ]);
        $comment->load('user:id,name');

        return response()->json(['comment' => $comment], 201);
    }

    /** Edit a comment the current user authored. */
    public function update(Request $request, Comment $comment): JsonResponse
    {
        $this->authorize('update', $comment);

        if (is_string($request->input('content'))) {
            $request->merge(['content' => trim($request->input('content'))]);
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:10000'],
        ]);

        $comment->update(['content' => $validated['content']]);
        $comment->load('user:id,name');

        return response()->json(['comment' => $comment]);
    }

    /** Delete a comment the current user authored. */
    public function destroy(Comment $comment): Response
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }
}
