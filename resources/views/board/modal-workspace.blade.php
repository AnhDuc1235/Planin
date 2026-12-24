<!-- ============================================================== -->
<!-- POPUP MODAL TẠO KHÔNG GIAN LÀM VIỆC                            -->
<!-- ============================================================== -->
<div
  id="createWorkspaceModal"
  class="hidden fixed inset-0 bg-black/50 backdrop-blur-2xs flex items-center justify-center p-4 z-50 overflow-y-auto"
  onclick="if(event.target === this) closeModal('createWorkspaceModal')"
>
  <div class="bg-white rounded-2xl border border-gray-200 w-full max-w-4xl shadow-2xl relative overflow-hidden flex flex-col md:flex-row my-auto text-[#091E42]">

    <!-- Nút đóng (X) -->
    <button
      type="button"
      onclick="closeModal('createWorkspaceModal')"
      class="absolute top-4 right-4 w-9 h-9 rounded-full bg-white/80 hover:bg-white text-gray-600 hover:text-gray-900 flex items-center justify-center transition cursor-pointer z-20 shadow-xs"
      title="Đóng"
    >
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
      </svg>
    </button>

    <!-- CỘT TRÁI: FORM NHẬP THÔNG TIN -->
    <div class="w-full md:w-[56%] p-7 sm:p-10 flex flex-col justify-between">
      <div>
        <h2 class="text-2xl font-bold text-[#091E42] mb-6 leading-tight">
          Tạo không gian làm việc
        </h2>

        <form method="POST" action="{{ route('workspaces.store') }}" class="space-y-4">
          @csrf

          @if ($errors->createWorkspace->any())
            <div class="rounded-md border border-red-300 bg-red-50 px-3 py-2 text-xs text-red-700 space-y-0.5">
              @foreach ($errors->createWorkspace->all() as $error)
                <p>{{ $error }}</p>
              @endforeach
            </div>
          @endif

          <!-- 1. Tên Không gian làm việc -->
          <div>
            <label class="block text-xs font-bold text-[#091E42] mb-1.5">
              Tên không gian làm việc
            </label>
            <input
              name="name"
              type="text"
              placeholder="Nhập tên không gian làm việc"
              value="{{ old('name') }}"
              maxlength="150"
              class="w-full px-3.5 py-2.5 text-xs rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] focus:ring-1 focus:ring-[#5865F2] bg-white transition text-gray-800"
              required
            />
          </div>

          <!-- 2. Quyền xem -->
          <div>
            <label class="block text-xs font-bold text-[#091E42] mb-1.5">
              Quyền xem
            </label>
            <div class="relative">
              <select
                name="visibility"
                class="w-full px-3.5 py-2.5 text-xs rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] focus:ring-1 focus:ring-[#5865F2] bg-white transition cursor-pointer text-gray-700 appearance-none pr-8"
              >
                @foreach (\App\Models\Workspace::visibilityOptions() as $value => $label)
                  <option value="{{ $value }}" @selected(old('visibility', 'private') === $value)>{{ $label }}</option>
                @endforeach
              </select>
              <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none text-gray-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </div>
            </div>
          </div>

          <!-- 3. Mô tả (Tùy chọn) -->
          <div>
            <label class="block text-xs font-bold text-[#091E42] mb-1.5">
              Mô tả <span class="text-xs font-normal text-gray-400 ml-1">Tùy chọn</span>
            </label>
            <textarea
              name="description"
              rows="3"
              placeholder="Nhập mô tả..."
              maxlength="1000"
              class="w-full px-3.5 py-2 text-xs rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] focus:ring-1 focus:ring-[#5865F2] bg-white transition resize-none text-gray-800"
            >{{ old('description') }}</textarea>
          </div>

          <!-- Nút Tạo mới -->
          <div class="pt-2">
            <button
              type="submit"
              class="w-full py-2.5 rounded-md text-xs font-semibold transition cursor-pointer bg-[#5865F2] hover:bg-[#4752C4] text-white shadow-xs"
            >
              Tạo mới
            </button>
          </div>

        </form>
      </div>
    </div>

    <!-- CỘT PHẢI: HÌNH MINH HỌA XANH DISCORD -->
    <div
      class="hidden md:flex w-full md:w-[44%] bg-[#5865F2] bg-cover bg-center p-6 items-center justify-center relative overflow-hidden select-none"
      style="background-image: url('/asset/cta-discord-bg.jpg');"
    >
      <div class="absolute inset-0 bg-[#404EED]/45"></div>
      <div class="relative z-10 text-center px-4">
        <img
          src="/logo/planin-logo-board-transparent.svg"
          alt="Planin"
          class="h-10 w-auto mx-auto brightness-0 invert drop-shadow"
        />
      </div>
    </div>

  </div>
</div>

@if ($errors->createWorkspace->any())
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function () { openModal('createWorkspaceModal'); });
    </script>
  @endpush
@endif
