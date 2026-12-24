@extends('layouts.app')

@section('title', 'Thẻ và cột đã lưu trữ | ' . $board->name)

@section('content')
  <main class="flex-1 bg-white overflow-y-auto px-6 sm:px-10 py-8 text-[#091E42]">
    <div class="max-w-4xl mx-auto w-full space-y-6">
      <div class="border-b border-gray-200 pb-3">
        <a href="{{ route('boards.show', $board) }}" class="text-xs font-semibold text-[#5865F2] hover:underline">
          ← {{ $board->name }}
        </a>
        <h1 class="mt-1 text-lg font-bold text-[#091E42]">Thẻ và cột đã lưu trữ</h1>
      </div>

      @if ($archivedLists->isEmpty() && $listsWithArchivedTasks->isEmpty())
        <p class="text-sm text-gray-500">Không có thẻ hoặc cột nào đã lưu trữ.</p>
      @endif

      @if ($archivedLists->isNotEmpty())
        <section class="space-y-3">
          <h2 class="text-sm font-bold text-[#091E42]">Cột đã lưu trữ</h2>
          <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 bg-white">
            @foreach ($archivedLists as $list)
              <li class="px-4 py-3">
                <div class="flex flex-wrap items-center gap-3">
                  <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-[#091E42]">{{ $list->name }}</p>
                    <p class="text-xs text-gray-500">{{ $list->tasks_count }} thẻ · Lưu trữ lúc {{ $list->archived_at?->format('d/m/Y H:i') }}</p>
                  </div>
                  <form method="POST" action="{{ route('lists.restore', $list) }}">
                    @csrf
                    <button type="submit" class="rounded bg-[#5865F2] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#4752C4]">
                      Khôi phục cột
                    </button>
                  </form>
                </div>

                @if ($list->archivedTasks->isNotEmpty())
                  <ul class="mt-3 space-y-1 border-l-2 border-gray-200 pl-3">
                    @foreach ($list->archivedTasks as $task)
                      <li class="text-xs text-gray-600">
                        {{ $task->title }}
                        <span class="text-gray-400">— khôi phục cột trước khi khôi phục thẻ</span>
                      </li>
                    @endforeach
                  </ul>
                @endif
              </li>
            @endforeach
          </ul>
        </section>
      @endif

      @if ($listsWithArchivedTasks->isNotEmpty())
        <section class="space-y-3">
          <h2 class="text-sm font-bold text-[#091E42]">Thẻ đã lưu trữ</h2>
          @foreach ($listsWithArchivedTasks as $list)
            <section class="overflow-hidden rounded-lg border border-gray-200 bg-white">
              <h3 class="border-b border-gray-200 bg-gray-50 px-4 py-2 text-xs font-semibold text-gray-700">{{ $list->name }}</h3>
              <ul class="divide-y divide-gray-200">
                @foreach ($list->archivedTasks as $task)
                  <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                      <p class="break-words text-sm font-medium text-[#091E42]">{{ $task->title }}</p>
                      <p class="text-xs text-gray-500">
                        {{ $task->creator?->name ?? 'Không rõ người tạo' }}
                        · Lưu trữ lúc {{ $task->archived_at?->format('d/m/Y H:i') }}
                      </p>
                    </div>
                    <form method="POST" action="{{ route('tasks.restore', $task) }}">
                      @csrf
                      <button type="submit" class="rounded bg-[#5865F2] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#4752C4]">
                        Khôi phục thẻ
                      </button>
                    </form>
                  </li>
                @endforeach
              </ul>
            </section>
          @endforeach
        </section>
      @endif
    </div>
  </main>
@endsection

@push('scripts')
  @include('board.scripts')
@endpush
