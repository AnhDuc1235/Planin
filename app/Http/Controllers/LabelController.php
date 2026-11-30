<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLabelRequest;
use App\Http\Requests\UpdateLabelRequest;
use App\Models\Board;
use App\Models\Label;
use App\Services\LabelService;
use App\Support\KanbanPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Nhãn của bảng (bước 11): thao tác NỀN do Vue gọi bằng fetch (session + CSRF, không token/API), trả JSON/204.
 * Route nằm trong routes/web.php, lồng NÔNG: tạo nhãn nằm dưới /boards/{board}/labels, sửa/xóa một nhãn nằm ở
 * /labels/{label}. Mọi action đều authorize bằng LabelPolicy trên đối tượng thật lấy từ route model binding
 * => đổi id trên URL không vượt được quyền (IDOR). Viewer/khách nhận 403.
 * Gán/gỡ nhãn cho thẻ là việc của TaskLabelController.
 */
class LabelController extends Controller
{
    public function __construct(private readonly LabelService $labels)
    {
    }

    /** Tạo nhãn. 201 + { label: {id, name, color} }. */
    public function store(StoreLabelRequest $request, Board $board): JsonResponse
    {
        $label = $this->labels->create($board, $request->validated('name'), $request->validated('color'));

        return response()->json(['label' => KanbanPayload::label($label)], 201);
    }

    /** Sửa nhãn. 200 + { label }. */
    public function update(UpdateLabelRequest $request, Label $label): JsonResponse
    {
        $label = $this->labels->update($label, $request->validated());

        return response()->json(['label' => KanbanPayload::label($label)]);
    }

    /** Xóa nhãn (gỡ khỏi mọi thẻ). 204. */
    public function destroy(Label $label): Response
    {
        $this->authorize('delete', $label);

        $this->labels->delete($label);

        return response()->noContent();
    }
}
