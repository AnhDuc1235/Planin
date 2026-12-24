<!-- Footer nền trắng, điểm nhấn xanh Discord (#5865F2) -->
<footer class="bg-white text-gray-700 py-12 border-t border-gray-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 md:grid-cols-5 gap-8 mb-10">

      <!-- Cột 1: Logo -->
      <div class="col-span-2 md:col-span-1">
        <div class="mb-4">
          <a href="/" class="cursor-pointer inline-block">
            <img
              src="/logo/planin-logo-board-transparent.svg"
              alt="Planin Logo"
              class="h-7 w-auto"
            />
          </a>
        </div>
        <p class="text-xs text-gray-500 leading-relaxed font-normal">
          Nền tảng quản lý công việc và kế hoạch trực quan cho cá nhân và nhóm.
        </p>
      </div>

      <!-- Cột 2: Về Planin -->
      <div>
        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#091E42] mb-3">Về Planin</h4>
        <ul class="space-y-2 text-xs text-gray-500 font-normal">
          <li><a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Giới thiệu</a></li>
          <li><a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Đội ngũ</a></li>
          <li><a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Tin tức</a></li>
        </ul>
      </div>

      <!-- Cột 3: Sản phẩm -->
      <div>
        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#091E42] mb-3">Sản phẩm</h4>
        <ul class="space-y-2 text-xs text-gray-500 font-normal">
          <li><a href="/#about" class="hover:text-[#5865F2] transition-colors cursor-pointer">Tính năng</a></li>
          <li><a href="{{ route('workspaces.index') }}" class="hover:text-[#5865F2] transition-colors cursor-pointer">Bảng Kanban</a></li>
        </ul>
      </div>

      <!-- Cột 4: Ứng dụng -->
      <div>
        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#091E42] mb-3">Ứng dụng</h4>
        <ul class="space-y-2 text-xs text-gray-500 font-normal">
          <li><a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Desktop</a></li>
          <li><a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Di động</a></li>
        </ul>
      </div>

      <!-- Cột 5: Liên hệ -->
      <div>
        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#091E42] mb-3">Liên hệ</h4>
        <ul class="space-y-2 text-xs text-gray-500 font-normal">
          <li><a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Trợ giúp</a></li>
          <li><a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Hỗ trợ 24/7</a></li>
        </ul>
      </div>

    </div>

    <!-- Dòng bản quyền -->
    <div class="pt-8 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-500 font-normal">
      <p>© 2026 Planin.</p>
      <div class="flex space-x-6 mt-4 sm:mt-0">
        <a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Chính sách bảo mật</a>
        <a href="#" class="hover:text-[#5865F2] transition-colors cursor-pointer">Điều khoản dịch vụ</a>
      </div>
    </div>
  </div>
</footer>
