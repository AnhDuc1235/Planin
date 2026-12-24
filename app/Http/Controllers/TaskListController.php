<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskListRequest;
use App\Http\Requests\UpdateTaskListRequest;
use App\Models\Board;
use App\Models\TaskList;
use App\Services\TaskListService;
use App\Support\KanbanPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Cột (task list): thao tác NỀN do Vue gọi bằng fetch (session + CSRF, không token/API), trả JSON hoặc 204.
 * Route nằm trong routes/web.php, lồng NÔNG: thêm cột nằm dưới /boards/{board}/lists, thao tác trên một
 * cột cụ thể nằm ở /lists/{list}. Mọi action đều authorize bằng TaskListPolicy (trong FormRequest hoặc
 * $this->authorize) trên đối tượng thật lấy từ route model binding => đổi id trên URL không vượt được
 * quyền (IDOR). Viewer/khách nhận 403.
 *
 * Controller chỉ nhận Request đã validate/authorize và gọi TaskListService.
 */
class TaskListController extends Controller
{
    public function __construct(private readonly TaskListService $lists)
    {
    }

    /** Thêm cột vào cuối bảng. 201 + { list: {id, name, position} } (cột mới chưa có thẻ). */
    public function store(StoreTaskListRequest $request, Board $board): JsonResponse
    {
        $list = $this->lists->create(
            $board,
            $request->validated('name'),
            $request->validated('wip_limit'),
        , $request->user());

        return response()->json(['list' => KanbanPayload::listSummary($list)], 201);
    }

    /** Đổi tên cột. 200 + { list: {id, name, position} }. */
    public function update(UpdateTaskListRequest $request, TaskList $list): JsonResponse
    {
        $data = $request->validated();
        $list = $this->lists->rename(
            $list,
            $data['name'],
            array_key_exists('wip_limit', $data) ? $data['wip_limit'] : $list->wip_limit,
            $request->user()
        );

        return response()->json(['list' => KanbanPayload::listSummary($list)]);
    }

    /** Lưu trữ cột. 204. */
    public function archive(Request $request, TaskList $list): Response
    {
        $this->authorize('archive', $list);

        $this->lists->archive($list, $request->user());

        return response()->noContent();
    }

    /** Sao chép cột và các thẻ đang hoạt động. */
    public function duplicate(TaskList $list): JsonResponse
    {
        $this->authorize('update', $list);

        $copy = $this->lists->duplicate($list, request()->user());

        $copy->loadMissing([
            'activeTasks.labels',
            'activeTasks.assignees',
        ]);
        $copy->activeTasks->loadCount(['comments', 'attachments']);

        return response()->json(['list' => KanbanPayload::list($copy)], 201);
    }

    public function restore(Request $request, TaskList $list): RedirectResponse
    {
        $this->authorize('restore', $list);
        $this->lists->restore($list, $request->user());

        return redirect()->route('boards.archived-items', $list->board_id)
            ->with('success', 'Đã khôi phục cột.');
    }

    /** Xóa cột. 204. */
    public function destroy(Request $request, TaskList $list): Response
    {
        $this->authorize('delete', $list);

        $this->lists->delete($list, $request->user());

        return response()->noContent();
    }
}
