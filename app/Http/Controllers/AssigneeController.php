<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Services\AssigneeService;
use Illuminate\Http\Response;

/**
 * Giao thẻ cho người (bước 11, bảng task_assignees): thao tác nền do Vue gọi bằng fetch, trả 204. Mỗi người là
 * một yêu cầu riêng (PUT = giao, DELETE = bỏ giao, đều idempotent) để hai người đổi người khác nhau của cùng
 * một thẻ không ghi đè nhau.
 *
 *   PUT    /tasks/{task}/assignees/{assignee}   giao  - TaskPolicy@addAssignee (sửa được thẻ + người nhận là
 *                                                       thành viên workspace xem được bảng)
 *   DELETE /tasks/{task}/assignees/{assignee}   bỏ giao - TaskPolicy@update
 */
class AssigneeController extends Controller
{
    public function __construct(private readonly AssigneeService $assignees)
    {
    }

    public function attach(Task $task, User $assignee): Response
    {
        $this->authorize('addAssignee', [$task, $assignee]);

        $this->assignees->attach($task, $assignee);

        return response()->noContent();
    }

    public function detach(Task $task, User $assignee): Response
    {
        $this->authorize('update', $task);

        $this->assignees->detach($task, $assignee);

        return response()->noContent();
    }
}
