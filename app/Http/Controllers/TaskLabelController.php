<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\Task;
use App\Services\LabelService;
use Illuminate\Http\Response;

/**
 * Gán/gỡ NHÃN cho thẻ (bước 11): thao tác nền do Vue gọi bằng fetch, trả 204. Mỗi nhãn là một yêu cầu riêng
 * (PUT = gán, DELETE = gỡ, đều idempotent) thay vì gửi cả danh sách: hai người đổi nhãn khác nhau của cùng một
 * thẻ không ghi đè nhau.
 *
 *   PUT    /tasks/{task}/labels/{label}   gán  - TaskPolicy@addLabel (sửa được thẻ + nhãn CÙNG BẢNG với thẻ)
 *   DELETE /tasks/{task}/labels/{label}   gỡ   - TaskPolicy@update
 */
class TaskLabelController extends Controller
{
    public function __construct(private readonly LabelService $labels)
    {
    }

    public function attach(Task $task, Label $label): Response
    {
        $this->authorize('addLabel', [$task, $label]);

        $this->labels->attach($task, $label);

        return response()->noContent();
    }

    public function detach(Task $task, Label $label): Response
    {
        $this->authorize('update', $task);

        $this->labels->detach($task, $label);

        return response()->noContent();
    }
}
