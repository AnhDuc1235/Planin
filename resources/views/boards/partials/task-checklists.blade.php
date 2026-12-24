{{-- Phần Danh sách kiểm tra (Checklist) trong popup thẻ --}}
@php $allowModify = ! empty($editing) && $canEdit; @endphp

<section class="space-y-4">
  <div class="flex items-center justify-between">
    <h3 class="text-sm font-bold text-[#091E42]">Danh sách kiểm tra</h3>
  </div>

  @foreach ($task->checklists as $checklist)
    @php
      $total = $checklist->items->count();
      $done = $checklist->items->where('is_completed', true)->count();
      $percent = $total > 0 ? round(($done / $total) * 100) : 0;
    @endphp

    <div class="rounded-xl border border-gray-200 p-3.5 space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h4 class="text-sm font-semibold text-[#091E42]">{{ $checklist->title }}</h4>
        @if ($allowModify)
          <form method="POST" action="{{ route('checklists.destroy', $checklist) }}" onsubmit="return confirm('Xóa danh sách kiểm tra này?');">
            @csrf
            @method('DELETE')
            <input type="hidden" name="mode" value="edit" />
            <button type="submit" class="rounded px-2 py-1 text-xs text-red-600 hover:bg-red-50 cursor-pointer">Xóa</button>
          </form>
        @endif
      </div>

      <!-- Thanh tiến độ -->
      <div class="flex items-center gap-2">
        <span class="text-[11px] font-medium text-gray-500 w-9">{{ $percent }}%</span>
        <div class="h-1.5 flex-1 rounded-full bg-gray-200 overflow-hidden">
          <div class="h-full rounded-full {{ $percent === 100 ? 'bg-green-500' : 'bg-[#5865F2]' }}" style="width: {{ $percent }}%"></div>
        </div>
      </div>

      <!-- Các mục con -->
      <ul class="space-y-1.5">
        @foreach ($checklist->items as $item)
          <li class="flex items-center justify-between gap-2 text-sm">
            @if ($allowModify)
              <form method="POST" action="{{ route('checklist-items.update', $item) }}" class="flex items-center gap-2 flex-1 min-w-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="mode" value="edit" />
                <input type="hidden" name="is_completed" value="{{ $item->is_completed ? '0' : '1' }}" />
                <input
                  type="checkbox"
                  @checked($item->is_completed)
                  onchange="this.form.submit()"
                  class="h-4 w-4 rounded border-gray-300 accent-[#5865F2] cursor-pointer"
                />
                <span class="truncate {{ $item->is_completed ? 'line-through text-gray-400' : 'text-[#091E42]' }}">
                  {{ $item->content }}
                </span>
              </form>

              <form method="POST" action="{{ route('checklist-items.destroy', $item) }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="mode" value="edit" />
                <button type="submit" class="text-gray-400 hover:text-red-600 text-xs px-1 cursor-pointer" title="Xóa mục">✕</button>
              </form>
            @else
              <span class="{{ $item->is_completed ? 'line-through text-gray-400' : 'text-[#091E42]' }}">
                {{ $item->is_completed ? '☑' : '☐' }} {{ $item->content }}
              </span>
            @endif
          </li>
        @endforeach
      </ul>

      <!-- Thêm mục con -->
      @if ($allowModify)
        <form method="POST" action="{{ route('checklists.items.store', $checklist) }}" class="flex gap-2 pt-1">
          @csrf
          <input type="hidden" name="mode" value="edit" />
          <input
            type="text"
            name="content"
            maxlength="255"
            required
            placeholder="Thêm mục cần làm..."
            class="flex-1 rounded-md border border-gray-300 px-2.5 py-1.5 text-xs focus:border-[#5865F2] focus:outline-none"
          />
          <button type="submit" class="rounded-md bg-gray-100 hover:bg-gray-200 px-3 py-1.5 text-xs font-semibold text-[#091E42] cursor-pointer">
            Thêm
          </button>
        </form>
      @endif
    </div>
  @endforeach

  <!-- Thêm danh sách kiểm tra mới -->
  @if ($allowModify)
    <form method="POST" action="{{ route('tasks.checklists.store', $task) }}" class="flex gap-2">
      @csrf
      <input type="hidden" name="mode" value="edit" />
      <input
        type="text"
        name="title"
        maxlength="150"
        required
        placeholder="Tên danh sách kiểm tra mới..."
        class="flex-1 rounded-md border border-gray-300 px-3 py-1.5 text-xs focus:border-[#5865F2] focus:outline-none"
      />
      <button type="submit" class="rounded-md bg-[#5865F2] hover:bg-[#4752C4] px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
        + Checklist
      </button>
    </form>
  @endif
</section>
