{{--
    Các trường dùng chung của form TẠO và form SỬA bảng: xem trước, phông nền, tiêu đề, quyền xem.
--}}
@php
  $presets = \App\Models\Board::backgroundPresets();
  $gradientBackgrounds = array_filter($presets, fn ($label, $value) => str_starts_with($value, 'linear-gradient'), ARRAY_FILTER_USE_BOTH);
  $colorBackgrounds = array_diff_key($presets, $gradientBackgrounds);
  $visibilityOptions = \App\Models\Board::visibilityOptions();
@endphp

<!-- HỘP XEM TRƯỚC BẢNG -->
<div
  id="{{ $prefix }}PreviewBox"
  class="w-full h-32 rounded-lg p-2.5 flex flex-col justify-between transition-all duration-300 relative overflow-hidden"
  style="background: {{ $background }};"
>
  <div class="flex justify-center">
    <div class="bg-white/20 backdrop-blur-xs px-2 py-0.5 rounded flex items-center gap-1">
      <img src="/logo/planin-logo-board-transparent.svg" alt="Planin" class="h-3 w-auto brightness-0 invert" />
    </div>
  </div>

  <div class="grid grid-cols-3 gap-1.5 h-20 items-end">
    <div class="bg-white/90 rounded p-1 h-full flex flex-col gap-1 shadow-2xs">
      <div class="h-1.5 bg-gray-300 rounded w-8"></div>
      <div class="h-2.5 bg-gray-200 rounded w-full"></div>
      <div class="h-2.5 bg-gray-200 rounded w-full"></div>
    </div>
    <div class="bg-white/90 rounded p-1 h-full flex flex-col gap-1 shadow-2xs">
      <div class="h-1.5 bg-gray-300 rounded w-8"></div>
      <div class="h-2.5 bg-gray-200 rounded w-full"></div>
      <div class="h-2 bg-gray-200 rounded w-3/4"></div>
    </div>
    <div class="bg-white/90 rounded p-1 h-full flex flex-col gap-1 shadow-2xs">
      <div class="h-1.5 bg-gray-300 rounded w-8"></div>
      <div class="h-3 bg-gray-200 rounded w-full"></div>
    </div>
  </div>
</div>

<!-- CHỌN PHÔNG NỀN (dùng radio HTML thuần, không cần JS vòng lặp) -->
<div>
  <label class="block text-xs font-semibold text-gray-700 mb-1.5">Phông nền</label>

  <div class="grid grid-cols-4 gap-1.5 mb-2">
    @foreach ($gradientBackgrounds as $value => $label)
      <label class="cursor-pointer" title="{{ $label }}">
        <input
          type="radio"
          name="background"
          value="{{ $value }}"
          @checked($background === $value)
          onchange="document.getElementById('{{ $prefix }}PreviewBox').style.background = this.value"
          class="sr-only peer"
        />
        <span
          class="flex h-10 items-center justify-center rounded border border-transparent transition hover:opacity-90 peer-checked:border-gray-900 peer-checked:ring-2 peer-checked:ring-[#5865F2]"
          style="background: {{ $value }};"
        ></span>
      </label>
    @endforeach
  </div>

  <div class="grid grid-cols-4 gap-1.5">
    @foreach ($colorBackgrounds as $value => $label)
      <label class="cursor-pointer" title="{{ $label }}">
        <input
          type="radio"
          name="background"
          value="{{ $value }}"
          @checked($background === $value)
          onchange="document.getElementById('{{ $prefix }}PreviewBox').style.background = this.value"
          class="sr-only peer"
        />
        <span
          class="flex h-8 items-center justify-center rounded border border-transparent transition hover:opacity-90 peer-checked:border-gray-900 peer-checked:ring-2 peer-checked:ring-[#5865F2]"
          style="background-color: {{ $value }};"
        ></span>
      </label>
    @endforeach
  </div>
</div>

<!-- TIÊU ĐỀ BẢNG -->
<div>
  <label class="block text-xs font-semibold text-gray-700 mb-1">
    Tiêu đề bảng <span class="text-red-500">*</span>
  </label>
  <input
    name="name"
    type="text"
    maxlength="150"
    value="{{ $name }}"
    placeholder="Nhập tiêu đề bảng"
    required
    class="w-full px-3 py-1.5 text-xs rounded border border-gray-300 focus:border-[#5865F2] focus:outline-none transition bg-white text-[#091E42]"
  />
</div>

<!-- QUYỀN XEM (dùng select HTML thuần) -->
<div>
  <label class="block text-xs font-semibold text-gray-700 mb-1">Quyền xem</label>
  <select
    name="visibility"
    class="w-full px-3 py-2 text-xs rounded border border-gray-300 bg-white text-[#091E42] focus:border-[#5865F2] focus:outline-none cursor-pointer"
  >
    @foreach ($visibilityOptions as $type => $label)
      <option value="{{ $type }}" @selected($visibility === $type)>{{ $label }}</option>
    @endforeach
  </select>
</div>

<!-- NÚT GỬI -->
<div class="pt-2">
  <button
    type="submit"
    class="w-full py-2.5 rounded text-xs font-semibold transition cursor-pointer bg-[#5865F2] hover:bg-[#4752C4] text-white"
  >
    {{ $submitLabel }}
  </button>
</div>
