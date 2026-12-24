{{-- Phần Tệp đính kèm trong popup thẻ (cho xem trực tiếp & tải xuống; chỉ chế độ sửa mới tải lên/xóa) --}}
@php $allowModify = ! empty($editing) && $canEdit; @endphp

<section class="space-y-3 border-t border-gray-200 pt-4">
  <h3 class="text-sm font-bold text-[#091E42]">Tệp đính kèm ({{ $task->attachments->count() }})</h3>

  @if ($task->attachments->isNotEmpty())
    <ul class="space-y-2">
      @foreach ($task->attachments as $attachment)
        @php
          $ext = strtolower(pathinfo($attachment->file_name, PATHINFO_EXTENSION));
          $canPreview = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt'], true);
        @endphp
        <li class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2 text-xs">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-[#091E42] truncate">{{ $attachment->file_name }}</p>
            <p class="text-gray-400">
              {{ $attachment->file_size }} KB · {{ $attachment->user?->name ?? 'Thành viên' }}
            </p>
          </div>
          <div class="flex items-center gap-3 shrink-0">
            @if ($canPreview)
              <a
                href="{{ route('attachments.download', ['attachment' => $attachment->id, 'inline' => 1]) }}"
                target="_blank"
                class="font-semibold text-[#5865F2] hover:underline"
              >
                Xem
              </a>
            @endif
            <a href="{{ route('attachments.download', $attachment) }}" class="font-medium text-gray-600 hover:text-[#091E42] hover:underline">
              Tải về
            </a>
            @if ($allowModify)
              <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" onsubmit="return confirm('Xóa tệp đính kèm này?');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="mode" value="edit" />
                <button type="submit" class="text-red-500 hover:underline cursor-pointer">Xóa</button>
              </form>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  @elseif (! $allowModify)
    <p class="text-xs text-gray-400">Chưa có tệp đính kèm.</p>
  @endif

  @if ($allowModify)
    <form method="POST" action="{{ route('tasks.attachments.store', $task) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
      @csrf
      <input type="hidden" name="mode" value="edit" />
      <input
        type="file"
        name="file"
        required
        class="flex-1 min-w-0 text-xs text-gray-600 file:mr-2 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#5865F2] hover:file:bg-indigo-100"
      />
      <button type="submit" class="rounded-md bg-gray-100 hover:bg-gray-200 px-3 py-1.5 text-xs font-semibold text-[#091E42] cursor-pointer">
        Tải lên
      </button>
    </form>
  @endif
</section>
