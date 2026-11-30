<?php

namespace App\Services;

use App\Models\Board;
use App\Models\Label;
use App\Models\Task;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Nghiệp vụ NHÃN. Service không kiểm tra quyền (đã có LabelPolicy/TaskPolicy/FormRequest); chỉ lo dữ liệu.
 * Nhãn thuộc về bảng (labels.board_id) và được gán cho thẻ qua bảng trung gian task_labels (duy nhất theo
 * cặp task_id + label_id).
 */
class LabelService
{
    public function create(Board $board, string $name, string $color): Label
    {
        return Label::create([
            'board_id' => $board->getKey(),
            'name' => $name,
            'color' => $color,
        ]);
    }

    /**
     * Sửa nhãn. CHỈ áp dụng khóa có mặt trong $data (khóa vắng = giữ nguyên): name (string), color (string).
     *
     * @param  array{name?: string, color?: string}  $data  (đã validate)
     */
    public function update(Label $label, array $data): Label
    {
        if (array_key_exists('name', $data)) {
            $label->name = $data['name'];
        }

        if (array_key_exists('color', $data)) {
            $label->color = $data['color'];
        }

        $label->save();

        return $label;
    }

    /**
     * Xóa nhãn và gỡ khỏi mọi thẻ. Gỡ bảng trung gian một cách TƯỜNG MINH (không chỉ dựa vào ON DELETE CASCADE)
     * để đúng ở mọi cấu hình DB, kể cả khi khóa ngoại bị tắt (SQLite dev).
     */
    public function delete(Label $label): void
    {
        DB::transaction(function () use ($label) {
            $label->tasks()->detach();
            $label->delete();
        });
    }

    /** Gán nhãn cho thẻ. Idempotent: gán lại nhãn đã có thì không làm gì (không lỗi trùng). */
    public function attach(Task $task, Label $label): void
    {
        try {
            $task->labels()->syncWithoutDetaching([$label->getKey()]);
        } catch (UniqueConstraintViolationException) {
            // Hai request gán cùng lúc: bản ghi đã có, coi như xong.
        }
    }

    /** Gỡ nhãn khỏi thẻ. Idempotent: nhãn chưa gán thì không làm gì. */
    public function detach(Task $task, Label $label): void
    {
        $task->labels()->detach($label->getKey());
    }
}
