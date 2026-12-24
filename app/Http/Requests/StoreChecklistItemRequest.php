<?php

namespace App\Http\Requests;

use App\Models\Checklist;
use App\Models\ChecklistItem;
use Illuminate\Foundation\Http\FormRequest;

class StoreChecklistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $checklist = $this->route('checklist');

        return $checklist instanceof Checklist
            && ($this->user()?->can('create', [ChecklistItem::class, $checklist]) ?? false);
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
            'content' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'Vui lòng nhập nội dung mục kiểm tra.',
            'content.string' => 'Nội dung mục kiểm tra không hợp lệ.',
            'content.max' => 'Nội dung mục kiểm tra không được vượt quá :max ký tự.',
        ];
    }

    public function attributes(): array
    {
        return ['content' => 'Nội dung mục kiểm tra'];
    }
}
