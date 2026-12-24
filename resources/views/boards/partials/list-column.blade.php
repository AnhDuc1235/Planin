{{-- Một cột công việc trên bảng Kanban --}}
@php
  $taskCount = $list->activeTasks->count();
  $wipReached = $list->wip_limit !== null && $taskCount >= $list->wip_limit;
@endphp

<section
  class="kanban-list flex max-h-full w-72 shrink-0 flex-col rounded-xl bg-[#F1F2F4] shadow-sm"
  data-list-id="{{ $list->id }}"
  aria-label="Cột {{ $list->name }}"
>
  <!-- Tiêu đề cột (vùng kéo thả cột: .column-handle) -->
  <header class="column-handle flex items-center justify-between gap-2 px-2.5 pt-3 pb-2 {{ $canEdit ? 'cursor-grab' : '' }}">
    <h2 class="min-w-0 flex-1 text-sm font-bold text-[#091E42]">
      @if ($canEdit)
        <button
          type="button"
          onclick="toggleElement('editListBox_{{ $list->id }}')"
          class="block w-full truncate rounded px-1.5 py-0.5 text-left transition hover:bg-black/5 cursor-pointer"
          title="Bấm để đổi tên hoặc giới hạn WIP"
        >
          {{ $list->name }}
        </button>
      @else
        <span class="block truncate px-1.5 py-0.5">{{ $list->name }}</span>
      @endif
    </h2>

    <span
      class="shrink-0 rounded-full bg-white px-2 py-0.5 text-xs font-medium {{ $wipReached ? 'ring-2 ring-red-400 text-red-700' : 'text-gray-500' }}"
      title="{{ $list->wip_limit === null ? $taskCount . ' thẻ' : $taskCount . '/' . $list->wip_limit . ' thẻ (WIP)' }}"
    >
      {{ $taskCount }}@if ($list->wip_limit !== null)/{{ $list->wip_limit }}@endif
    </span>

    @if ($canEdit)
      <div class="relative shrink-0">
        <button
          type="button"
          onclick="toggleElement('listMenu_{{ $list->id }}')"
          class="rounded p-1 text-gray-500 transition hover:bg-black/5 hover:text-gray-700 cursor-pointer"
          aria-label="Thao tác với cột"
        >
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0z" />
          </svg>
        </button>

        <div
          id="listMenu_{{ $list->id }}"
          class="board-popover hidden absolute right-0 z-30 mt-1 w-48 rounded-lg bg-white p-1 text-xs shadow-lg ring-1 ring-black/10"
        >
          <button
            type="button"
            onclick="toggleElement('listMenu_{{ $list->id }}'); toggleElement('editListBox_{{ $list->id }}')"
            class="block w-full rounded px-3 py-2 text-left text-[#091E42] hover:bg-gray-100 cursor-pointer"
          >
            Đổi tên / Giới hạn WIP
          </button>

          <form method="POST" action="{{ route('lists.duplicate', $list) }}">
            @csrf
            <button type="submit" class="block w-full rounded px-3 py-2 text-left text-[#091E42] hover:bg-gray-100 cursor-pointer">
              Sao chép cột
            </button>
          </form>

          <form method="POST" action="{{ route('lists.archive', $list) }}">
            @csrf
            <button type="submit" class="block w-full rounded px-3 py-2 text-left text-[#091E42] hover:bg-gray-100 cursor-pointer">
              Lưu trữ cột
            </button>
          </form>

          <form
            method="POST"
            action="{{ route('lists.destroy', $list) }}"
            onsubmit="return confirm('Xóa cột này? Các thẻ trong cột cũng sẽ bị ẩn khỏi bảng.');"
          >
            @csrf
            @method('DELETE')
            <button type="submit" class="block w-full rounded px-3 py-2 text-left text-red-600 hover:bg-red-50 cursor-pointer">
              Xóa cột
            </button>
          </form>
        </div>
      </div>
    @endif
  </header>

  <!-- Form đổi tên cột + giới hạn WIP (ẩn mặc định) -->
  @if ($canEdit)
    <form
      id="editListBox_{{ $list->id }}"
      method="POST"
      action="{{ route('lists.update', $list) }}"
      class="hidden mx-2 mb-2 rounded-lg bg-white p-2.5 shadow-sm border border-gray-200 space-y-2"
    >
      @csrf
      @method('PUT')
      <input
        type="text"
        name="name"
        value="{{ $list->name }}"
        maxlength="150"
        required
        placeholder="Tên cột"
        class="w-full rounded border border-gray-300 px-2 py-1 text-xs text-[#091E42] focus:border-[#5865F2] focus:outline-none"
      />
      <input
        type="number"
        name="wip_limit"
        value="{{ $list->wip_limit }}"
        min="1"
        max="10000"
        placeholder="Giới hạn WIP"
        class="w-full rounded border border-gray-300 px-2 py-1 text-xs text-[#091E42] focus:border-[#5865F2] focus:outline-none"
      />
      <div class="flex items-center gap-1.5">
        <button type="submit" class="rounded bg-[#5865F2] hover:bg-[#4752C4] px-2.5 py-1 text-xs font-semibold text-white cursor-pointer">
          Lưu
        </button>
        <button type="button" onclick="toggleElement('editListBox_{{ $list->id }}')" class="rounded px-2 py-1 text-xs text-gray-500 hover:bg-gray-100 cursor-pointer">
          Hủy
        </button>
      </div>
    </form>
  @endif

  <!-- Danh sách thẻ (cuộn dọc + vùng kéo thả SortableJS) -->
  <div class="min-h-0 flex-1 overflow-y-auto px-2 pb-2 [scrollbar-width:thin]">
    <ul
      class="kanban-tasks min-h-10 space-y-2"
      data-list-id="{{ $list->id }}"
    >
      @foreach ($list->activeTasks as $task)
        @include('boards.partials.task-card', ['task' => $task])
      @endforeach
    </ul>

    @if ($list->activeTasks->isEmpty())
      <p class="empty-list-hint pointer-events-none px-1 -mt-8 pb-2 text-xs text-gray-400">
        Chưa có thẻ nào
      </p>
    @endif
  </div>

  <!-- Ô thêm thẻ mới ở cuối cột -->
  @if ($canEdit)
    <div class="shrink-0 px-2 pb-2">
      <button
        type="button"
        id="openAddTaskBtn_{{ $list->id }}"
        onclick="toggleAddForm('openAddTaskBtn_{{ $list->id }}', 'addTaskForm_{{ $list->id }}', 'addTaskInput_{{ $list->id }}')"
        class="flex w-full items-center gap-1.5 rounded-lg px-2 py-1.5 text-left text-sm text-gray-600 transition hover:bg-black/5 hover:text-[#091E42] cursor-pointer"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
        </svg>
        <span>Thêm thẻ</span>
      </button>

      <form
        id="addTaskForm_{{ $list->id }}"
        method="POST"
        action="{{ route('tasks.store', $list) }}"
        class="hidden space-y-1.5"
      >
        @csrf
        <textarea
          id="addTaskInput_{{ $list->id }}"
          name="title"
          rows="2"
          maxlength="255"
          required
          placeholder="Nhập tiêu đề thẻ..."
          class="w-full resize-none rounded-lg border-2 border-[#5865F2] bg-white px-2.5 py-1.5 text-sm text-[#091E42] shadow-sm outline-none placeholder:text-gray-400"
        ></textarea>
        <div class="flex items-center gap-2">
          <button type="submit" class="rounded-lg bg-[#5865F2] hover:bg-[#4752C4] px-3 py-1.5 text-sm font-semibold text-white transition cursor-pointer">
            Thêm thẻ
          </button>
          <button
            type="button"
            onclick="toggleAddForm('addTaskForm_{{ $list->id }}', 'openAddTaskBtn_{{ $list->id }}')"
            class="rounded-lg px-2 py-1.5 text-gray-500 hover:bg-black/5 hover:text-gray-700 cursor-pointer"
            aria-label="Đóng"
          >✕</button>
        </div>
      </form>
    </div>
  @endif
</section>
