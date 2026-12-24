<?php

namespace App\Http\Requests;

use App\Models\ChecklistItem;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChecklistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('checklistItem');

        return $item instanceof ChecklistItem
            && ($this->user()?->can('update', $item) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $content = $this->input('content');
        if (is_string($content)) {
            $this->merge(['content' => trim($content)]);
        }
    }

    public function rules(): array
    {
        return [
            'content' => ['required_without:is_completed', 'string', 'max:255'],
            'is_completed' => ['required_without:content', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required_without' => 'Cung cấp nội dung hoặc trạng thái hoàn thành.',
            'content.string' => 'Nội dung mục kiểm tra không hợp lệ.',
            'content.max' => 'Nội dung mục kiểm tra không được vượt quá :max ký tự.',
            'is_completed.required_without' => 'Cung cấp nội dung hoặc trạng thái hoàn thành.',
            'is_completed.boolean' => 'Trạng thái hoàn thành không hợp lệ.',
        ];
    }

    public function attributes(): array
    {
        return [
            'content' => 'Nội dung mục kiểm tra',
            'is_completed' => 'Trạng thái hoàn thành',
        ];
    }
}
