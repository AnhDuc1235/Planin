{{--
    TRANG BẢNG KANBAN (boards.show): 100% Blade + Form Laravel thuần + SortableJS kéo thả.
    Các phần nhỏ được tách gọn trong resources/views/boards/partials/.
--}}
@extends('layouts.board')

@section('title', $board->name . ' | Planin')

@section('content')
  <div class="h-full flex flex-col">

    <!-- THANH TIÊU ĐỀ BẢNG -->
    <div class="shrink-0 px-4 sm:px-6 py-3 bg-black/25 backdrop-blur-sm text-white flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1 min-w-0">
        <a
          href="{{ route('workspaces.show', $workspace) }}"
          class="p-1.5 rounded hover:bg-white/20 transition cursor-pointer"
          title="Về không gian làm việc &quot;{{ $workspace->name }}&quot;"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
        </a>

        <h1 class="text-lg font-bold truncate max-w-[60vw]">{{ $board->name }}</h1>

        @can('star', $board)
          <form method="POST" action="{{ route('boards.star', $board) }}">
            @csrf
            <button
              type="submit"
              class="p-1.5 rounded hover:bg-white/20 transition cursor-pointer {{ $isStarred ? 'text-yellow-300' : 'text-white' }}"
              title="{{ $isStarred ? 'Bỏ đánh dấu sao' : 'Đánh dấu sao' }}"
            >
              <svg class="w-4 h-4" fill="{{ $isStarred ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
              </svg>
            </button>
          </form>
        @endcan

        <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-white/20">{{ $board->visibility_label }}</span>
        <span class="text-xs text-white/85 truncate">
          {{ $workspace->name }} · Tạo bởi {{ $board->user?->name ?? 'không rõ' }}
        </span>
      </div>

      <div class="flex items-center gap-2">
        @can('editCards', $board)
          <a
            href="{{ route('boards.archived-items', $board) }}"
            class="rounded bg-white/20 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-white/30"
          >
            Lưu trữ
          </a>
        @endcan

        @can('update', $board)
          <button
            type="button"
            onclick="openModal('editBoardModal')"
            class="flex items-center space-x-1.5 px-3 py-1.5 rounded bg-white/20 hover:bg-white/30 text-xs font-semibold transition cursor-pointer"
          >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            <span>Sửa bảng</span>
          </button>
          <form method="POST" action="{{ route('boards.duplicate', $board) }}">
            @csrf
            <button type="submit" class="flex items-center space-x-1.5 px-3 py-1.5 rounded bg-white/20 hover:bg-white/30 text-xs font-semibold transition cursor-pointer">
              <span>Sao chép bảng</span>
            </button>
          </form>
        @endcan

        @can('restore', $board)
          <form method="POST" action="{{ route('boards.restore', $board) }}">
            @csrf
            <button type="submit" class="px-3 py-1.5 rounded bg-white text-[#091E42] hover:bg-gray-100 text-xs font-semibold transition cursor-pointer">
              Khôi phục bảng
            </button>
          </form>
        @endcan
      </div>
    </div>

    @if ($board->isArchived())
      <div class="shrink-0 px-4 sm:px-6 py-2 bg-yellow-100 text-yellow-900 text-xs font-medium">
        Bảng này đã được lưu trữ{{ $board->archived_at ? ' từ ' . $board->archived_at->format('d/m/Y') : '' }}. Hãy khôi phục để tiếp tục làm việc.
      </div>
    @endif

    @if ($errors->default->any())
      <div class="shrink-0 mx-4 sm:mx-6 mt-3 rounded-lg bg-red-50 border border-red-200 px-4 py-2 text-xs text-red-700 font-medium">
        {{ $errors->default->first() }}
      </div>
    @endif

    <!-- KHU VỰC CỘT VÀ THẺ KANBAN (cuộn ngang, kéo thả bằng SortableJS) -->
    <div id="board-canvas" class="relative flex-1 min-h-0 overflow-x-auto overflow-y-hidden p-4 sm:p-6">
      <div class="flex h-full items-start gap-3">

        <div
          id="kanban-lists"
          data-can-edit="{{ $canEdit ? '1' : '0' }}"
          class="flex h-full items-start gap-3"
        >
          @foreach ($lists as $list)
            @include('boards.partials.list-column', ['list' => $list])
          @endforeach
        </div>

        @if ($lists->isEmpty())
          <p class="rounded-lg bg-white/85 px-4 py-3 text-sm text-gray-700 shadow-2xs backdrop-blur-sm shrink-0">
            Bảng này chưa có cột nào.
          </p>
        @endif

        <!-- FORM THÊM CỘT MỚI -->
        @if ($canEdit)
          <div class="w-72 shrink-0">
            <button
              type="button"
              id="openAddListBtn"
              onclick="toggleAddForm('openAddListBtn', 'addListFormBox', 'addListNameInput')"
              class="flex w-full items-center gap-2 rounded-xl bg-white/80 px-4 py-3 text-left text-sm font-semibold text-[#091E42] shadow-sm backdrop-blur-sm transition hover:bg-white cursor-pointer"
            >
              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
              </svg>
              <span>Thêm cột</span>
            </button>

            <form
              id="addListFormBox"
              method="POST"
              action="{{ route('lists.store', $board) }}"
              class="hidden rounded-xl bg-[#F1F2F4] p-2.5 shadow-sm space-y-2"
            >
              @csrf
              <input
                id="addListNameInput"
                type="text"
                name="name"
                maxlength="150"
                required
                placeholder="Nhập tên cột..."
                class="w-full rounded-lg border-2 border-[#5865F2] bg-white px-2.5 py-1.5 text-sm text-[#091E42] outline-none placeholder:text-gray-400"
              />
              <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-[#5865F2] hover:bg-[#4752C4] px-3 py-1.5 text-sm font-semibold text-white transition cursor-pointer">
                  Thêm cột
                </button>
                <button
                  type="button"
                  onclick="toggleAddForm('addListFormBox', 'openAddListBtn')"
                  class="rounded-lg px-2 py-1.5 text-gray-500 hover:bg-black/5 hover:text-gray-700 cursor-pointer"
                  aria-label="Đóng"
                >✕</button>
              </div>
            </form>
          </div>
        @endif

      </div>
    </div>

    <!-- NÚT & KHUNG NHẬT KÝ HOẠT ĐỘNG CỦA BẢNG -->
    @include('boards.partials.board-activity')

  </div>

  <!-- POPUP CHI TIẾT THẺ (khi URL có ?task=ID) -->
  @if ($activeTask)
    @include('boards.partials.task-modal', ['task' => $activeTask])
  @endif

  @can('update', $board)
    @include('board.modal-board-edit')
  @endcan
@endsection
