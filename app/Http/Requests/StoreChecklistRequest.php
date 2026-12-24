<?php

namespace App\Http\Requests;

use App\Models\Checklist;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class StoreChecklistRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            && ($this->user()?->can('create', [Checklist::class, $task]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->title)) {
            $this->merge(['title' => trim($this->title)]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tên danh sách kiểm tra.',
            'title.string' => 'Tên danh sách kiểm tra không hợp lệ.',
            'title.max' => 'Tên danh sách kiểm tra không được vượt quá :max ký tự.',
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'Tên danh sách kiểm tra'];
    }
}
