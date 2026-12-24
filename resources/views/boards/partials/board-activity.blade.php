{{-- Nút nổi và khung Nhật ký hoạt động của bảng --}}
<button
  type="button"
  onclick="toggleElement('boardActivityDrawer')"
  class="fixed right-4 bottom-4 z-30 flex items-center gap-1.5 rounded-full bg-[#091E42]/90 px-4 py-2 text-xs font-semibold text-white shadow-lg transition hover:bg-[#091E42] cursor-pointer"
>
  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
  </svg>
  <span>Hoạt động</span>
</button>

<aside
  id="boardActivityDrawer"
  class="hidden fixed top-16 right-0 bottom-0 z-40 w-80 max-w-[90vw] bg-white border-l border-gray-200 shadow-2xl flex flex-col text-[#091E42]"
>
  <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
    <h3 class="text-sm font-bold">Hoạt động của bảng</h3>
    <button type="button" onclick="toggleElement('boardActivityDrawer')" class="text-gray-400 hover:text-gray-700 font-bold cursor-pointer">✕</button>
  </div>

  <div class="flex-1 overflow-y-auto p-4 space-y-3">
    @forelse ($boardActivities as $log)
      <div class="border-b border-gray-100 pb-2.5 text-xs">
        <p class="text-gray-700">
          <strong class="text-[#091E42]">{{ $log->user?->name ?? 'Hệ thống' }}</strong>
          {{ $log->description }}
        </p>
        <p class="text-[11px] text-gray-400 mt-0.5">{{ $log->created_at?->diffForHumans() }}</p>
      </div>
    @empty
      <p class="text-xs text-gray-400">Chưa có hoạt động nào.</p>
    @endforelse
  </div>
</aside>
