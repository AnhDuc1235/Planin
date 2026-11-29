<?php

namespace App\Http\Requests;

use App\Models\Label;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Sửa nhãn (LabelController@update, PUT /labels/{label}). Cả hai trường đều TÙY CHỌN ("sometimes"): chỉ trường
 * nào có trong request mới được sửa. Quy tắc name/color giống StoreLabelRequest (color chỉ nhận #RRGGBB).
 * Quyền: LabelPolicy@update (member trở lên, bảng chưa lưu trữ) kiểm tra ở authorize().
 * Không nhận board_id: không thể chuyển nhãn sang bảng khác.
 */
class UpdateLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $label = $this->route('label');

        return $label instanceof Label
            && ($this->user()?->can('update', $label) ?? false);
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
            'name' => ['sometimes', 'required', 'string', 'max:50'],
            'color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-F]{6}$/'],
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
