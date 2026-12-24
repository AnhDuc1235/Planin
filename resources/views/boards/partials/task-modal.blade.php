{{-- Popup chi tiết thẻ: mặc định là CHẾ ĐỘ XEM (?task=ID), có quyền sửa thì bấm "Chỉnh sửa" để sang CHẾ ĐỘ SỬA (?task=ID&mode=edit) --}}
@php
  $attachedLabelIds = $task->labels->pluck('id')->all();
  $attachedAssigneeIds = $task->assignees->pluck('id')->all();
  $dueDay = $task->due_date ? $task->due_date->format('Y-m-d') : '';
  $dueTime = $task->due_date ? $task->due_date->format('H:i') : '';

  $dueStatus = null;
  $dueBadgeClass = 'bg-gray-100 text-gray-700';
  if ($task->due_date) {
    if ($task->completed_at !== null) {
      $dueStatus = 'Hoàn thành';
      $dueBadgeClass = 'bg-green-600 text-white';
    } elseif ($task->due_date->isPast()) {
      $dueStatus = 'Quá hạn';
      $dueBadgeClass = 'bg-red-600 text-white';
    } elseif ($task->due_date->lte(now()->addHours(24))) {
      $dueStatus = 'Sắp hết hạn';
      $dueBadgeClass = 'bg-amber-400 text-[#091E42]';
    }
  }
@endphp

<div
  id="taskDetailModal"
  class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4 sm:py-10"
>
  <div class="w-full {{ $isEditMode ? 'max-w-3xl' : 'max-w-2xl' }} rounded-2xl bg-white shadow-2xl border border-gray-200 text-[#091E42] overflow-hidden my-auto">

    <!-- Header Modal -->
    <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-6 py-4 bg-gray-50">
      <div class="min-w-0 flex-1">
        <p class="text-xs text-gray-500">
          Trong cột <strong class="text-[#091E42]">{{ $task->taskList?->name }}</strong>
        </p>
        <h2 class="mt-0.5 text-lg font-bold text-[#091E42] break-words">{{ $task->title }}</h2>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        @if ($canEdit)
          @if ($isEditMode)
            <a
              href="{{ route('boards.show', ['board' => $board->id, 'task' => $task->id]) }}"
              class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 transition"
            >
              Chế độ xem
            </a>
          @else
            <a
              href="{{ route('boards.show', ['board' => $board->id, 'task' => $task->id, 'mode' => 'edit']) }}"
              class="rounded-md bg-[#5865F2] hover:bg-[#4752C4] px-3 py-1.5 text-xs font-semibold text-white transition"
            >
              Chỉnh sửa
            </a>
          @endif
        @endif

        <a
          href="{{ route('boards.show', $board) }}"
          class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-200 hover:text-gray-700 transition font-bold"
          title="Đóng"
        >✕</a>
      </div>
    </div>

    @if (! $isEditMode)
      {{-- ==================== CHẾ ĐỘ XEM THẺ ==================== --}}
      <div class="p-6 space-y-5">

        <!-- Trạng thái, độ ưu tiên, hạn chót -->
        <div class="flex flex-wrap items-center gap-2 text-xs">
          @if ($task->completed_at)
            <span class="rounded-full bg-green-100 px-2.5 py-1 font-semibold text-green-700">✓ Đã hoàn thành</span>
          @else
            <span class="rounded-full bg-gray-100 px-2.5 py-1 font-semibold text-gray-600">Đang thực hiện</span>
          @endif

          <span class="rounded-full bg-indigo-50 px-2.5 py-1 font-semibold text-[#5865F2]">
            Ưu tiên: {{ $priorities[$task->priority] ?? $task->priority }}
          </span>

          @if ($task->due_date)
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-semibold {{ $dueBadgeClass }}">
              <span>Hạn chót: {{ $task->due_date->format('d/m/Y H:i') }}</span>
              @if ($dueStatus)
                <span class="rounded bg-black/15 px-1.5 py-0.5 text-[10px] font-bold">{{ $dueStatus }}</span>
              @endif
            </span>
          @endif
        </div>

        <!-- Nhãn & Thành viên -->
        @if ($task->labels->isNotEmpty() || $task->assignees->isNotEmpty())
          <div class="flex flex-wrap gap-5">
            @if ($task->labels->isNotEmpty())
              <div>
                <p class="text-[11px] font-bold uppercase text-gray-500 mb-1">Nhãn màu</p>
                <div class="flex flex-wrap gap-1.5">
                  @foreach ($task->labels as $label)
                    <span class="rounded px-2.5 py-0.5 text-xs font-semibold text-white" style="background-color: {{ $label->color }};">
                      {{ $label->name }}
                    </span>
                  @endforeach
                </div>
              </div>
            @endif

            @if ($task->assignees->isNotEmpty())
              <div>
                <p class="text-[11px] font-bold uppercase text-gray-500 mb-1">Thành viên</p>
                <div class="flex flex-wrap gap-1.5">
                  @foreach ($task->assignees as $assignee)
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-[#5865F2]">
                      {{ $assignee->name }}
                    </span>
                  @endforeach
                </div>
              </div>
            @endif
          </div>
        @endif

        <!-- Mô tả -->
        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4">
          <p class="text-xs font-bold uppercase text-gray-500 mb-1.5">Mô tả</p>
          <p class="text-sm whitespace-pre-line text-gray-700">{{ $task->description ?: 'Chưa có mô tả.' }}</p>
        </div>

        <!-- Checklist (chỉ xem trong chế độ xem) -->
        @if ($task->checklists->isNotEmpty())
          @include('boards.partials.task-checklists', ['task' => $task, 'editing' => false])
        @endif

        <!-- Tệp đính kèm (cho xem & tải tệp) -->
        @include('boards.partials.task-attachments', ['task' => $task, 'editing' => false])

        <!-- Bình luận (luôn cho comment nếu có quyền) -->
        @include('boards.partials.task-comments', ['task' => $task, 'editing' => false])

        <!-- Nhật ký hoạt động của thẻ -->
        @if ($taskActivities->isNotEmpty())
          <section class="space-y-2 border-t border-gray-200 pt-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Hoạt động gần đây</h3>
            <ul class="space-y-1.5 text-xs text-gray-600 max-h-48 overflow-y-auto pr-1">
              @foreach ($taskActivities as $log)
                <li>
                  <strong class="text-[#091E42]">{{ $log->user?->name ?? 'Hệ thống' }}</strong>
                  {{ $log->description }}
                  <span class="text-gray-400">· {{ $log->created_at?->diffForHumans() }}</span>
                </li>
              @endforeach
            </ul>
          </section>
        @endif

      </div>
    @else
      {{-- ==================== CHẾ ĐỘ CHỈNH SỬA THẺ (chỉ có quyền mới vào được) ==================== --}}
      <div class="grid grid-cols-1 md:grid-cols-12 gap-6 p-6">

        <!-- CỘT TRÁI -->
        <div class="md:col-span-8 space-y-6">

          <!-- Form sửa thông tin chính của thẻ -->
          <form method="POST" action="{{ route('tasks.update', $task) }}" class="space-y-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="mode" value="edit" />

            @if ($errors->default->any())
              <div class="rounded-md border border-red-300 bg-red-50 px-3 py-2 text-xs text-red-700 font-medium">
                {{ $errors->default->first() }}
              </div>
            @endif

            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Tiêu đề thẻ</label>
              <input
                type="text"
                name="title"
                value="{{ old('title', $task->title) }}"
                maxlength="255"
                required
                class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#5865F2] focus:outline-none"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Độ ưu tiên</label>
                <select name="priority" class="w-full rounded-md border border-gray-300 bg-white px-2.5 py-2 text-sm focus:border-[#5865F2] focus:outline-none">
                  @foreach ($priorities as $value => $label)
                    <option value="{{ $value }}" @selected(old('priority', $task->priority) === $value)>{{ $label }}</option>
                  @endforeach
                </select>
              </div>

              <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Ngày hết hạn</label>
                <input
                  type="date"
                  name="due_date_day"
                  value="{{ old('due_date_day', $dueDay) }}"
                  class="w-full rounded-md border border-gray-300 bg-white px-2.5 py-2 text-sm focus:border-[#5865F2] focus:outline-none"
                />
              </div>

              <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Giờ (HH:MM)</label>
                <input
                  type="text"
                  name="due_date_time"
                  value="{{ old('due_date_time', $dueTime) }}"
                  maxlength="5"
                  placeholder="VD: 14:30"
                  class="w-full rounded-md border border-gray-300 bg-white px-2.5 py-2 text-sm focus:border-[#5865F2] focus:outline-none"
                />
              </div>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Mô tả</label>
              <textarea
                name="description"
                rows="3"
                maxlength="10000"
                placeholder="Nhập mô tả..."
                class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#5865F2] focus:outline-none"
              >{{ old('description', $task->description) }}</textarea>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
              <label class="inline-flex items-center gap-2 text-sm font-medium text-[#091E42] cursor-pointer">
                <input type="hidden" name="completed" value="0" />
                <input
                  type="checkbox"
                  name="completed"
                  value="1"
                  @checked(old('completed') !== null ? (bool) old('completed') : ($task->completed_at !== null))
                  class="h-4 w-4 rounded border-gray-300 accent-[#5865F2]"
                />
                <span>Đánh dấu đã hoàn thành</span>
              </label>

              <button type="submit" class="rounded-md bg-[#5865F2] hover:bg-[#4752C4] px-4 py-2 text-xs font-semibold text-white transition cursor-pointer">
                Lưu thay đổi
              </button>
            </div>
          </form>

          <!-- Checklist (chế độ sửa: thêm/tick/xóa) -->
          @include('boards.partials.task-checklists', ['task' => $task, 'editing' => true])

          <!-- Tệp đính kèm (chế độ sửa: tải lên/xóa/xem) -->
          @include('boards.partials.task-attachments', ['task' => $task, 'editing' => true])

        </div>

        <!-- CỘT PHẢI: NHÃN, THÀNH VIÊN & THAO TÁC THẺ -->
        <aside class="md:col-span-4 space-y-4">

          <!-- Chọn / Tạo Nhãn -->
          <div class="rounded-xl border border-gray-200 p-3 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Nhãn màu</h3>

            <div class="space-y-1.5 max-h-48 overflow-y-auto">
              @foreach ($labels as $label)
                @php $isAttached = in_array($label->id, $attachedLabelIds, true); @endphp
                <div class="flex items-center gap-1.5">
                  <form
                    method="POST"
                    action="{{ $isAttached ? route('tasks.labels.detach', [$task, $label]) : route('tasks.labels.attach', [$task, $label]) }}"
                    class="flex-1 min-w-0"
                  >
                    @csrf
                    @method($isAttached ? 'DELETE' : 'PUT')
                    <input type="hidden" name="mode" value="edit" />
                    <button
                      type="submit"
                      class="w-full flex items-center justify-between rounded px-2.5 py-1.5 text-xs font-semibold text-white transition hover:opacity-90 cursor-pointer"
                      style="background-color: {{ $label->color }};"
                    >
                      <span class="truncate">{{ $label->name }}</span>
                      @if ($isAttached) <span>✓</span> @endif
                    </button>
                  </form>

                  <form method="POST" action="{{ route('labels.destroy', $label) }}" onsubmit="return confirm('Xóa nhãn này khỏi cả bảng?');">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="task_id" value="{{ $task->id }}" />
                    <input type="hidden" name="mode" value="edit" />
                    <button type="submit" class="p-1 text-gray-400 hover:text-red-600 text-xs cursor-pointer" title="Xóa nhãn">✕</button>
                  </form>
                </div>
              @endforeach
            </div>

            <form method="POST" action="{{ route('labels.store', $board) }}" class="pt-2 border-t border-gray-100 space-y-2">
              @csrf
              <input type="hidden" name="task_id" value="{{ $task->id }}" />
              <input type="hidden" name="mode" value="edit" />
              <input
                type="text"
                name="name"
                maxlength="50"
                required
                placeholder="Tên nhãn mới..."
                class="w-full rounded border border-gray-300 px-2 py-1 text-xs focus:border-[#5865F2] focus:outline-none"
              />
              <div class="flex items-center gap-2">
                <select name="color" class="flex-1 rounded border border-gray-300 bg-white px-2 py-1 text-xs">
                  @foreach ($labelColors as $hex => $colorName)
                    <option value="{{ $hex }}">{{ $colorName }}</option>
                  @endforeach
                </select>
                <button type="submit" class="rounded bg-[#5865F2] hover:bg-[#4752C4] px-2.5 py-1 text-xs font-semibold text-white cursor-pointer">
                  Tạo
                </button>
              </div>
            </form>
          </div>

          <!-- Giao thành viên -->
          <div class="rounded-xl border border-gray-200 p-3 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Thành viên</h3>
            @if (count($members) === 0)
              <p class="text-xs text-gray-400">Không có thành viên nào.</p>
            @else
              <div class="space-y-1 max-h-48 overflow-y-auto">
                @foreach ($members as $member)
                  @php $assigned = in_array($member['id'], $attachedAssigneeIds, true); @endphp
                  <form
                    method="POST"
                    action="{{ $assigned ? route('tasks.assignees.detach', [$task, $member['id']]) : route('tasks.assignees.attach', [$task, $member['id']]) }}"
                  >
                    @csrf
                    @method($assigned ? 'DELETE' : 'PUT')
                    <input type="hidden" name="mode" value="edit" />
                    <button
                      type="submit"
                      class="w-full flex items-center justify-between gap-2 rounded px-2 py-1.5 text-xs transition cursor-pointer {{ $assigned ? 'bg-indigo-50 text-[#5865F2] font-semibold' : 'hover:bg-gray-100 text-gray-700' }}"
                    >
                      <span class="truncate">{{ $member['name'] }}</span>
                      @if ($assigned) <span>✓</span> @endif
                    </button>
                  </form>
                @endforeach
              </div>
            @endif
          </div>

          <!-- Thao tác khác với thẻ -->
          <div class="rounded-xl border border-gray-200 p-3 space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Thao tác</h3>

            <form method="POST" action="{{ route('tasks.duplicate', $task) }}">
              @csrf
              <button type="submit" class="w-full rounded bg-gray-100 hover:bg-gray-200 px-3 py-2 text-left text-xs font-semibold text-[#091E42] cursor-pointer">
                Sao chép thẻ
              </button>
            </form>

            <form method="POST" action="{{ route('tasks.archive', $task) }}">
              @csrf
              <button type="submit" class="w-full rounded bg-gray-100 hover:bg-gray-200 px-3 py-2 text-left text-xs font-semibold text-[#091E42] cursor-pointer">
                Lưu trữ thẻ
              </button>
            </form>

            <form
              method="POST"
              action="{{ route('tasks.destroy', $task) }}"
              onsubmit="return confirm('Xóa vĩnh viễn thẻ này?');"
            >
              @csrf
              @method('DELETE')
              <button type="submit" class="w-full rounded bg-red-50 hover:bg-red-100 px-3 py-2 text-left text-xs font-semibold text-red-600 cursor-pointer">
                Xóa thẻ
              </button>
            </form>
          </div>

        </aside>

      </div>
    @endif

  </div>
</div>
