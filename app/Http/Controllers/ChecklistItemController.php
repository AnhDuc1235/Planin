<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChecklistItemRequest;
use App\Http\Requests\UpdateChecklistItemRequest;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ChecklistItemController extends Controller
{
    public function store(StoreChecklistItemRequest $request, Checklist $checklist): JsonResponse
    {
        $maxPosition = ChecklistItem::query()
            ->where('checklist_id', $checklist->getKey())
            ->max('position');

        $item = $checklist->items()->create([
            'content' => $request->validated('content'),
            'position' => $maxPosition === null ? 0 : (int) $maxPosition + 1,
        ]);

        return response()->json(['item' => $item], 201);
    }

    public function update(UpdateChecklistItemRequest $request, ChecklistItem $checklistItem): JsonResponse
    {
        $checklistItem->update($request->validated());

        return response()->json(['item' => $checklistItem]);
    }

    public function destroy(ChecklistItem $checklistItem): Response
    {
        $this->authorize('delete', $checklistItem);

        $checklistItem->delete();

        return response()->noContent();
    }
}
