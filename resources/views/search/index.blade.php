@extends('layouts.app')

@section('title', 'Tìm kiếm | Planin')

@section('content')
  <main class="flex-1 overflow-y-auto bg-white px-6 py-8 sm:px-10 text-[#091E42]">
    <div class="mx-auto w-full max-w-5xl space-y-6">
      <header class="border-b border-gray-200 pb-3">
        <h1 class="text-lg font-bold text-[#091E42]">Tìm kiếm</h1>
      </header>

      <form method="GET" action="{{ route('search.index') }}" class="grid gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4 sm:grid-cols-2 lg:grid-cols-5">
        @if ($errors->any())
          <p role="alert" class="rounded-md bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700 sm:col-span-2 lg:col-span-5">
            {{ $errors->first() }}
          </p>
        @endif

        <label class="min-w-0 lg:col-span-2">
          <span class="mb-1 block text-xs font-semibold text-gray-700">Từ khóa</span>
          <input
            type="search"
            name="q"
            value="{{ $keyword }}"
            maxlength="100"
            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-[#091E42] placeholder-gray-400 outline-none focus:border-[#5865F2]"
            placeholder="Nhập từ khóa..."
          />
        </label>

        <label>
          <span class="mb-1 block text-xs font-semibold text-gray-700">Nhãn</span>
          <select name="label_id" class="w-full rounded-md border border-gray-300 bg-white px-2 py-2 text-sm text-[#091E42]">
            <option value="">Tất cả</option>
            @foreach ($labels as $label)
              <option value="{{ $label->id }}" @selected((string) ($filters['label_id'] ?? '') === (string) $label->id)>
                {{ $label->name }} · {{ $label->board?->name }}
              </option>
            @endforeach
          </select>
        </label>

        <label>
          <span class="mb-1 block text-xs font-semibold text-gray-700">Người được giao</span>
          <select name="assignee_id" class="w-full rounded-md border border-gray-300 bg-white px-2 py-2 text-sm text-[#091E42]">
            <option value="">Tất cả</option>
            @foreach ($people as $person)
              <option value="{{ $person->id }}" @selected((string) ($filters['assignee_id'] ?? '') === (string) $person->id)>
                {{ $person->name }}
              </option>
            @endforeach
          </select>
        </label>

        <label>
          <span class="mb-1 block text-xs font-semibold text-gray-700">Hạn chót</span>
          <select name="due" class="w-full rounded-md border border-gray-300 bg-white px-2 py-2 text-sm text-[#091E42]">
            <option value="">Tất cả</option>
            <option value="overdue" @selected(($filters['due'] ?? '') === 'overdue')>Đã quá hạn</option>
            <option value="today" @selected(($filters['due'] ?? '') === 'today')>Hôm nay</option>
            <option value="next_7_days" @selected(($filters['due'] ?? '') === 'next_7_days')>7 ngày tới</option>
            <option value="no_date" @selected(($filters['due'] ?? '') === 'no_date')>Chưa đặt hạn</option>
          </select>
        </label>

        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
          <button type="submit" class="rounded-md bg-[#5865F2] px-4 py-2 text-sm font-semibold text-white hover:bg-[#4752C4]">
            Tìm
          </button>
          <a href="{{ route('search.index') }}" class="rounded-md px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-200">
            Xóa bộ lọc
          </a>
        </div>
      </form>

      @if ($keyword !== '' && $boards->isNotEmpty())
        <section class="space-y-2">
          <h2 class="text-sm font-bold text-[#091E42]">Bảng</h2>
          <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 bg-white">
            @foreach ($boards as $board)
              <li class="px-4 py-3">
                <a href="{{ route('boards.show', $board) }}" class="text-sm font-semibold text-[#5865F2] hover:underline">
                  {{ $board->name }}
                </a>
                <p class="text-xs text-gray-500">{{ $board->workspace?->name }}</p>
              </li>
            @endforeach
          </ul>
        </section>
      @endif

      <section class="space-y-3">
        <h2 class="text-sm font-bold text-[#091E42]">Thẻ</h2>
        @if (! $hasFilters)
          <p class="text-sm text-gray-500">Nhập từ khóa hoặc chọn bộ lọc để tìm thẻ.</p>
        @elseif ($tasks->isEmpty())
          <p class="text-sm text-gray-500">Không tìm thấy thẻ phù hợp.</p>
        @else
          <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 bg-white">
            @foreach ($tasks as $task)
              <li class="px-4 py-3">
                <a href="{{ route('boards.show', $task->taskList->board) }}?task={{ $task->id }}" class="text-sm font-semibold text-[#5865F2] hover:underline">
                  {{ $task->title }}
                </a>
                <p class="mt-0.5 text-xs text-gray-500">
                  {{ $task->taskList->board->name }} · {{ $task->taskList->name }}
                  @if ($task->due_date)
                    · Hạn {{ $task->due_date->format('d/m/Y H:i') }}
                  @endif
                </p>
                @if ($task->labels->isNotEmpty())
                  <p class="mt-1 text-xs text-gray-600">Nhãn: {{ $task->labels->pluck('name')->join(', ') }}</p>
                @endif
                @if ($task->assignees->isNotEmpty())
                  <p class="mt-1 text-xs text-gray-600">Người được giao: {{ $task->assignees->pluck('name')->join(', ') }}</p>
                @endif
              </li>
            @endforeach
          </ul>
          {{ $tasks->links() }}
        @endif
      </section>
    </div>
  </main>
@endsection

@push('scripts')
  @include('board.scripts')
@endpush
