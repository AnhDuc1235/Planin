<?php

namespace App\Http\Controllers;

use App\Models\Board;
use Illuminate\View\View;

class ArchivedItemsController extends Controller
{
    public function index(Board $board): View
    {
        $this->authorize('editCards', $board);

        return view('boards.archived-items', [
            'board' => $board,
            'archivedLists' => $board->archivedTaskLists()
                ->withCount('tasks')
                ->with('archivedTasks.creator:id,name')
                ->get(),
            'listsWithArchivedTasks' => $board->activeTaskLists()
                ->whereHas('archivedTasks')
                ->with('archivedTasks.creator:id,name')
                ->get(),
        ]);
    }
}
