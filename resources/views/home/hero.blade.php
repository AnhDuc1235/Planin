<!-- ========================================== -->
<!-- 1. HERO SECTION (Nền ảnh xanh Discord cover toàn màn hình) -->
<!-- ========================================== -->
<section class="relative overflow-hidden py-28 md:py-36 lg:py-44 min-h-[540px] lg:min-h-[620px] flex items-center bg-[#4C59F2] border-b border-gray-200">

  <!-- Ảnh nền cover toàn bộ chiều ngang, lấy khung từ trên đầu nhân vật xuống chân -->
  <div class="pointer-events-none select-none absolute inset-0">
    <img
      src="/asset/hero-discord-bg.jpg"
      alt=""
      aria-hidden="true"
      class="w-full h-full object-cover object-[50%_35%]"
    />
    <div class="absolute inset-0 bg-[#3B46C8]/25"></div>
  </div>

  <!-- Nội dung căn giữa -->
  <div class="relative z-10 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-white leading-[1.2] mb-6 drop-shadow-sm">
      Lên kế hoạch, sắp xếp và hoàn thành mọi việc ở bất kỳ đâu.
    </h1>

    <p class="text-base sm:text-lg text-white/95 leading-relaxed mb-8 max-w-2xl mx-auto font-normal drop-shadow-xs">
      Loại bỏ hoàn toàn sự lộn xộn và hỗn độn — khai phóng tối đa hiệu suất làm việc của bạn cùng Planin.
    </p>

    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
      <a
        href="{{ route('register') }}"
        class="px-6 py-3 text-sm font-semibold text-[#404EED] bg-white hover:bg-indigo-50 rounded-md transition-colors cursor-pointer shadow-sm"
      >
        Dùng thử miễn phí
      </a>

      <a
        href="{{ route('workspaces.index') }}"
        class="text-sm font-semibold text-white hover:text-indigo-100 py-3 px-2 transition-colors cursor-pointer"
      >
        Đi tới Board &rarr;
      </a>
    </div>
  </div>

</section>
