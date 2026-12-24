<!-- Header nền trắng, điểm nhấn xanh Discord (#5865F2) -->
<header class="sticky top-0 z-50 bg-white border-b border-gray-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">

      <!-- Bên trái: Logo + 2 mục điều hướng -->
      <div class="flex items-center space-x-8">
        <a href="/" class="flex items-center cursor-pointer">
          <img
            src="/logo/planin-logo-board-transparent.svg"
            alt="Planin Logo"
            class="h-10 w-auto object-contain"
          />
        </a>

        <nav class="flex items-center space-x-6 text-sm font-medium text-gray-600">
          <a
            href="/#about"
            class="hover:text-[#5865F2] transition-colors cursor-pointer"
          >
            Giới thiệu
          </a>
          <a
            href="{{ route('workspaces.index') }}"
            class="hover:text-[#5865F2] transition-colors font-medium text-sm text-gray-600 cursor-pointer"
          >
            Đi tới Board
          </a>
        </nav>
      </div>

      <!-- Bên phải: Đăng nhập / Đăng ký / Vào Board -->
      <div class="flex items-center space-x-3">
        @guest
          <a
            href="{{ route('login') }}"
            class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-[#5865F2] transition-colors cursor-pointer"
          >
            Đăng nhập
          </a>

          <a
            href="{{ route('register') }}"
            class="px-4 py-2 text-sm font-semibold text-white bg-[#5865F2] hover:bg-[#4752C4] rounded-md transition-colors cursor-pointer"
          >
            Đăng ký
          </a>
        @else
          <a
            href="{{ route('workspaces.index') }}"
            class="px-4 py-2 text-sm font-semibold text-white bg-[#5865F2] hover:bg-[#4752C4] rounded-md transition-colors cursor-pointer"
          >
            Vào Board
          </a>

          <!-- Avatar tròn & menu tài khoản -->
          <div class="relative">
            <button
              type="button"
              onclick="toggleElement('userMenuDropdown')"
              class="w-9 h-9 rounded-full bg-[#5865F2] hover:bg-[#4752C4] text-white text-sm font-bold flex items-center justify-center cursor-pointer uppercase transition shadow-2xs"
              title="{{ Auth::user()->name }}"
            >
              {{ Auth::user()->initials }}
            </button>

            <div
              id="userMenuDropdown"
              class="hidden absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-md shadow-lg py-1 z-50 text-xs"
            >
              <div class="px-3 py-2 border-b border-gray-100">
                <p class="font-semibold text-[#091E42] truncate">{{ Auth::user()->name }}</p>
                <p class="text-gray-400 text-[11px] truncate">{{ Auth::user()->email }}</p>
              </div>

              <a href="{{ route('account.edit') }}" class="block px-3 py-2 text-gray-700 hover:bg-indigo-50 hover:text-[#5865F2] transition">
                Hồ sơ cá nhân
              </a>

              <a href="{{ route('workspaces.index') }}" class="block px-3 py-2 text-gray-700 hover:bg-indigo-50 hover:text-[#5865F2] transition">
                Không gian làm việc
              </a>

              <form method="POST" action="{{ route('logout') }}" class="block border-t border-gray-100">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-2 text-red-600 hover:bg-red-50 transition cursor-pointer font-medium">
                  Đăng xuất
                </button>
              </form>
            </div>
          </div>
        @endguest
      </div>

    </div>
  </div>
</header>
