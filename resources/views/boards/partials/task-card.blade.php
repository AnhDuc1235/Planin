{{-- Một thẻ công việc hiển thị trên cột Kanban --}}
@php
  $isDone = $task->completed_at !== null;
  $due = $task->due_date;
  $dueClass = 'bg-gray-100 text-gray-600';
  $dueLabel = null;
  $dueStatus = null;
  if ($due) {
    $dueLabel = $due->year !== now()->year ? $due->format('d/m/Y H:i') : $due->format('d/m H:i');
    if ($isDone) {
      $dueClass = 'bg-green-600 text-white';
      $dueStatus = 'Hoàn thành';
    } elseif ($due->isPast()) {
      $dueClass = 'bg-red-600 text-white';
      $dueStatus = 'Quá hạn';
    } elseif ($due->lte(now()->addHours(24))) {
      $dueClass = 'bg-amber-400 text-[#091E42]';
      $dueStatus = 'Sắp hết hạn';
    }
  }

  $priorityStyles = [
    'urgent' => ['Khẩn cấp', 'bg-red-100 text-red-700'],
    'high' => ['Cao', 'bg-amber-100 text-amber-800'],
    'low' => ['Thấp', 'bg-slate-100 text-slate-600'],
  ];
  $priorityBadge = $priorityStyles[$task->priority] ?? null;

  $shownAssignees = $task->assignees->take(3);
  $extraAssignees = max(0, $task->assignees->count() - 3);
  $hasFooter = $priorityBadge || $dueLabel || $task->comments_count > 0 || $task->attachments_count > 0 || $task->checklists_count > 0 || $task->assignees->isNotEmpty();
@endphp

<li class="kanban-task" data-task-id="{{ $task->id }}">
  <!-- Bấm vào thẻ: mở CHẾ ĐỘ XEM -->
  <a
    href="{{ route('boards.show', ['board' => $board->id, 'task' => $task->id]) }}"
    class="block rounded-lg bg-white p-2.5 shadow-sm ring-1 ring-black/5 transition hover:ring-[#5865F2]/60"
  >
    <!-- Nhãn màu -->
    @if ($task->labels->isNotEmpty())
      <ul class="mb-1.5 flex flex-wrap gap-1">
        @foreach ($task->labels as $label)
          <li
            class="max-w-full truncate rounded px-2 py-0.5 text-[10px] font-semibold leading-4 text-white"
            style="background-color: {{ $label->color }};"
            title="{{ $label->name }}"
          >
            {{ $label->name }}
          </li>
        @endforeach
      </ul>
    @endif

    <!-- Tiêu đề + dấu hoàn thành -->
    <h3 class="flex items-start gap-1.5 text-sm leading-snug text-[#091E42] break-words">
      @if ($isDone)
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-green-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
      @endif
      <span class="min-w-0 {{ $isDone ? 'text-gray-500 line-through' : '' }}">{{ $task->title }}</span>
    </h3>

    <!-- Hạn chót, độ ưu tiên, bình luận, tệp, checklist, thành viên -->
    @if ($hasFooter)
      <div class="mt-2 flex items-center justify-between gap-2">
        <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">
          @if ($priorityBadge)
            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $priorityBadge[1] }}">
              {{ $priorityBadge[0] }}
            </span>
          @endif

          @if ($dueLabel)
            <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 font-medium {{ $dueClass }}" title="{{ $dueStatus ? $dueStatus . ': ' . $dueLabel : $dueLabel }}">
              <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <span>{{ $dueLabel }}</span>
              @if ($dueStatus === 'Quá hạn' || $dueStatus === 'Sắp hết hạn')
                <span class="font-bold">· {{ $dueStatus }}</span>
              @endif
            </span>
          @endif

          @if ($task->comments_count > 0)
            <span class="inline-flex items-center gap-1" title="{{ $task->comments_count }} bình luận">
              <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l3-3h11a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v14z" />
              </svg>
              {{ $task->comments_count }}
            </span>
          @endif

          @if ($task->attachments_count > 0)
            <span class="inline-flex items-center gap-1" title="{{ $task->attachments_count }} tệp đính kèm">
              <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
              </svg>
              {{ $task->attachments_count }}
            </span>
          @endif

          @if ($task->checklists_count > 0)
            <span class="inline-flex items-center gap-1">
              <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H6a2 2 0 00-2 2v11a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-3M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-7 9l2 2 4-4" />
              </svg>
              {{ $task->checklist_items_count > 0 ? $task->completed_checklist_items_count . '/' . $task->checklist_items_count : $task->checklists_count }}
            </span>
          @endif
        </div>

        @if ($shownAssignees->isNotEmpty())
          <div class="flex shrink-0 -space-x-1.5">
            @foreach ($shownAssignees as $assignee)
              <span
                class="inline-flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#5865F2] text-[10px] font-bold uppercase text-white ring-2 ring-white"
                title="{{ $assignee->name }}"
              >
                @if ($assignee->avatar_url)
                  <img src="{{ $assignee->avatar_url }}" alt="{{ $assignee->name }}" class="h-full w-full object-cover" />
                @else
                  {{ $assignee->initials }}
                @endif
              </span>
            @endforeach
            @if ($extraAssignees > 0)
              <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-gray-200 px-1 text-[10px] font-semibold text-gray-600 ring-2 ring-white">
                +{{ $extraAssignees }}
              </span>
            @endif
          </div>
        @endif
      </div>
    @endif
  </a>
</li>
