<?php

namespace App\Http\Requests;

use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreAttachmentRequest extends FormRequest
{
    private const MAX_SIZE_KB = 10240;

    private const ALLOWED_TYPES = [
        'csv',
        'doc',
        'docx',
        'gif',
        'jpeg',
        'jpg',
        'pdf',
        'png',
        'ppt',
        'pptx',
        'txt',
        'webp',
        'xls',
        'xlsx',
        'zip',
    ];

    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            && ($this->user()?->can('create', [Attachment::class, $task]) ?? false);
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                File::types(self::ALLOWED_TYPES)->max(self::MAX_SIZE_KB),
                'extensions:'.implode(',', self::ALLOWED_TYPES),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Vui lòng chọn tệp cần tải lên.',
            'file.file' => 'Tệp tải lên không hợp lệ.',
            'file.extensions' => 'Loại tệp này không được hỗ trợ.',
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'Tệp đính kèm'];
    }
}
