<?php

namespace App\Http\Requests;

use App\Models\Board;
use App\Models\Label;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Tạo nhãn trong bảng (LabelController@store, POST /boards/{board}/labels).
 * Nhận name và color. board_id lấy từ URL, không nhận từ input.
 * Quyền: LabelPolicy@create (member trở lên, bảng chưa lưu trữ) kiểm tra ở authorize(),
 * nên viewer nhận 403 trước khi bị validate.
 *
 * color: CHỈ nhận dạng #RRGGBB (6 chữ số hex), tự đổi sang chữ HOA. Giao diện chỉ cho chọn trong bảng màu
 * config('planin.label_colors'), nhưng server không tin giao diện: chuỗi khác (tên màu, rgb(), url(),
 * dấu ngoặc...) bị từ chối để không thể chèn CSS tùy ý vào style của thẻ.
 */
class StoreLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        // {board} đã được route model binding thành model trước khi Request này chạy.
        $board = $this->route('board');

        return $board instanceof Board
            && ($this->user()?->can('create', [Label::class, $board]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'name' => is_string($this->name) ? trim($this->name) : null,
            'color' => is_string($this->color) ? strtoupper(trim($this->color)) : null,
        ], fn ($value) => $value !== null));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-F]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên nhãn.',
            'name.string' => 'Tên nhãn không hợp lệ.',
            'name.max' => 'Tên nhãn không được vượt quá :max ký tự.',
            'color.required' => 'Vui lòng chọn màu cho nhãn.',
            'color.string' => 'Màu nhãn không hợp lệ.',
            'color.regex' => 'Màu nhãn không hợp lệ.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Tên nhãn',
            'color' => 'Màu nhãn',
        ];
    }
}
