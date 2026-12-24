<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChecklistRequest;
use App\Http\Requests\UpdateChecklistRequest;
use App\Models\Checklist;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ChecklistController extends Controller
{
    public function index(Task $task): JsonResponse
    {
        $this->authorize('viewAny', [Checklist::class, $task]);

        return response()->json([
            'checklists' => $task->checklists()->with('items')->get(),
        ]);
    }

    public function store(StoreChecklistRequest $request, Task $task): JsonResponse
    {
        $maxPosition = Checklist::query()
            ->where('task_id', $task->getKey())
            ->max('position');

        $checklist = $task->checklists()->create([
            'title' => $request->validated('title'),
            'position' => $maxPosition === null ? 0 : (int) $maxPosition + 1,
        ]);
        $checklist->load('items');

        return response()->json(['checklist' => $checklist], 201);
    }

    public function update(UpdateChecklistRequest $request, Checklist $checklist): JsonResponse
    {
        $checklist->update($request->validated());
        $checklist->load('items');

        return response()->json(['checklist' => $checklist]);
    }

    public function destroy(Checklist $checklist): Response
    {
        $this->authorize('delete', $checklist);

        $checklist->delete();

        return response()->noContent();
    }
}
