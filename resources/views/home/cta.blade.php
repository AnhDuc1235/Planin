<!-- ============================================================== -->
<!-- 4. PRE-FOOTER CTA (Ảnh Kanban tông Discord làm nền)            -->
<!-- ============================================================== -->
<section class="relative overflow-hidden py-24 bg-[#404EED] border-b border-gray-200">

  <!-- Ảnh nền Kanban tông Discord Blurple -->
  <div class="pointer-events-none select-none absolute inset-0">
    <img
      src="/asset/cta-discord-bg.jpg"
      alt=""
      aria-hidden="true"
      class="w-full h-full object-cover object-center"
    />
    <div class="absolute inset-0 bg-[#404EED]/25"></div>
  </div>

  <div class="relative z-10 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">

    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white leading-[1.25] mb-6 drop-shadow-xs">
      Bắt đầu cùng Planin ngay hôm nay
    </h2>

    <form action="{{ route('register') }}" method="GET" class="max-w-md mx-auto flex flex-col sm:flex-row gap-3 mb-4">
      <input
        type="email"
        name="email"
        placeholder="Nhập email của bạn..."
        required
        class="flex-1 px-4 py-2.5 rounded-md border border-white/80 focus:outline-none focus:ring-2 focus:ring-white text-sm bg-white text-[#091E42] placeholder-gray-400 shadow-sm"
      />
      <button
        type="submit"
        class="px-5 py-2.5 text-sm font-semibold text-[#404EED] bg-white hover:bg-indigo-50 rounded-md transition-colors whitespace-nowrap cursor-pointer shadow-sm"
      >
        Đăng ký miễn phí
      </button>
    </form>

    <p class="text-xs text-white/85 font-normal">
      Bằng việc đăng ký, bạn đồng ý với
      <a href="#" class="text-white underline cursor-pointer">Chính sách quyền riêng tư</a> của Planin.
    </p>

  </div>
</section>
