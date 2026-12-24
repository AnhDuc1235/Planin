<!-- ============================================================== -->
<!-- HEADER THANH ĐIỀU HƯỚNG WORKSPACE (Nền trắng - Xanh Discord)   -->
<!-- ============================================================== -->
<header class="bg-white border-b border-gray-200 px-6 h-16 flex items-center justify-between sticky top-0 z-40 w-full text-[#091E42]">

  <!-- Bên trái: Logo Planin -->
  <div class="flex items-center shrink-0">
    <a href="/" class="flex items-center cursor-pointer">
      <img
        src="/logo/planin-logo-board-transparent.svg"
        alt="Planin Logo"
        class="h-10 sm:h-11 w-auto object-contain"
      />
    </a>
  </div>

  <!-- Ở GIỮA: Thanh tìm kiếm căn giữa Header -->
  <form method="GET" action="{{ route('search.index') }}" role="search" class="flex-1 max-w-md mx-auto px-4 hidden md:block">
    <div class="relative w-full">
      <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
      </span>
      <input
        type="text"
        name="q"
        value="{{ request('q') }}"
        maxlength="100"
        placeholder="Tìm kiếm"
        aria-label="Tìm kiếm thẻ và bảng"
        class="w-full pl-10 pr-3.5 py-2 text-sm bg-gray-50 border border-gray-300 text-[#091E42] placeholder-gray-400 rounded-lg focus:outline-none focus:border-[#5865F2] focus:bg-white transition"
      />
    </div>
  </form>

  <!-- Bên phải: Chuông thông báo & Avatar người dùng -->
  <div class="flex items-center space-x-3 shrink-0">
    @php
      $authUser = Auth::user();
      $recentNotifications = $authUser ? $authUser->notifications()->latest()->limit(15)->get() : collect();
      $unreadNotificationsCount = $authUser ? $authUser->unreadNotifications()->count() : 0;
    @endphp

    <!-- Chuông thông báo & Dropdown -->
    <div class="relative">
      <button
        type="button"
        onclick="toggleNotifications()"
        class="relative p-2 text-gray-600 hover:text-[#5865F2] hover:bg-gray-100 rounded-full transition cursor-pointer"
        title="Thông báo"
        aria-label="Thông báo"
      >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @if ($unreadNotificationsCount > 0)
          <span
            id="notificationsBadge"
            class="absolute top-1 right-1 min-w-4 h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center leading-none"
          >
            {{ $unreadNotificationsCount > 9 ? '9+' : $unreadNotificationsCount }}
          </span>
        @endif
      </button>

      <div
        id="notificationsDropdown"
        class="hidden absolute right-0 mt-2 w-80 bg-white border border-gray-200 rounded-lg shadow-xl z-50 overflow-hidden"
      >
        <div class="px-3.5 py-2.5 border-b border-gray-100">
          <span class="text-xs font-bold text-[#091E42]">Thông báo</span>
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-gray-100">
          @forelse ($recentNotifications as $notification)
            @php
              $notifType = $notification->data['type'] ?? '';
              $inviteStatus = $notification->data['status'] ?? '';
            @endphp

            <div class="px-3.5 py-2.5 flex items-start gap-2.5 {{ $notification->read_at === null ? 'bg-indigo-50/70' : '' }}">
              <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notification->read_at === null ? 'bg-[#5865F2]' : 'bg-transparent' }}"></span>
              <div class="min-w-0 flex-1 space-y-1.5">
                <p class="text-xs text-[#091E42] leading-snug">
                  {{ $notification->data['message'] ?? 'Bạn có thông báo mới.' }}
                </p>

                @if ($notifType === 'workspace_invite')
                  @if ($inviteStatus === 'pending')
                    <div class="flex items-center gap-2 pt-0.5">
                      <form method="POST" action="{{ route('notifications.accept', $notification->id) }}">
                        @csrf
                        <button type="submit" class="rounded bg-[#5865F2] hover:bg-[#4752C4] px-2.5 py-1 text-[11px] font-semibold text-white transition cursor-pointer">
                          Chấp nhận
                        </button>
                      </form>
                      <form method="POST" action="{{ route('notifications.decline', $notification->id) }}">
                        @csrf
                        <button type="submit" class="rounded bg-gray-100 hover:bg-gray-200 px-2.5 py-1 text-[11px] font-semibold text-gray-700 transition cursor-pointer">
                          Từ chối
                        </button>
                      </form>
                    </div>
                  @elseif ($inviteStatus === 'accepted')
                    <span class="inline-block rounded bg-green-100 px-2 py-0.5 text-[10px] font-semibold text-green-700">Đã chấp nhận</span>
                  @elseif ($inviteStatus === 'declined')
                    <span class="inline-block rounded bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600">Đã từ chối</span>
                  @endif
                @endif

                <p class="text-[10px] text-gray-400">
                  {{ $notification->created_at?->diffForHumans() }}
                </p>
              </div>
            </div>
          @empty
            <p class="px-4 py-6 text-center text-xs text-gray-400">
              Chưa có thông báo nào.
            </p>
          @endforelse
        </div>
      </div>
    </div>

    <!-- Avatar người dùng & Menu dropdown đăng xuất -->
    <div class="relative">
      <button
        type="button"
        onclick="toggleElement('userMenuDropdown')"
        class="w-9 h-9 rounded-full overflow-hidden bg-[#5865F2] text-white text-sm font-bold flex items-center justify-center cursor-pointer uppercase hover:bg-[#4752C4] transition shadow-2xs"
        title="Tài khoản"
      >
        @if (Auth::user()?->avatar_url)
          <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}" class="w-full h-full object-cover" />
        @else
          {{ Auth::user()?->initials ?? 'PL' }}
        @endif
      </button>

      <!-- Dropdown tài khoản -->
      <div
        id="userMenuDropdown"
        class="hidden absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-md shadow-lg py-1 z-50 text-xs"
      >
        <div class="px-3 py-2 border-b border-gray-100">
          <p class="font-semibold text-[#091E42] truncate">{{ Auth::user()->name ?? 'Thành viên' }}</p>
          <p class="text-gray-400 text-[11px] truncate">{{ Auth::user()->email ?? 'user@example.com' }}</p>
        </div>

        <a href="{{ route('account.edit') }}" class="block px-3 py-2 text-gray-700 hover:bg-indigo-50 hover:text-[#5865F2] transition cursor-pointer">
          Hồ sơ cá nhân
        </a>

        <a href="/" class="block px-3 py-2 text-gray-700 hover:bg-indigo-50 hover:text-[#5865F2] transition cursor-pointer">
          Về Trang chủ
        </a>

        <!-- Form Đăng xuất thuần Session Laravel -->
        <form method="POST" action="{{ route('logout') }}" class="block border-t border-gray-100">
          @csrf
          <button
            type="submit"
            class="w-full text-left px-3 py-2 text-red-600 hover:bg-red-50 transition cursor-pointer font-medium"
          >
            Đăng xuất
          </button>
        </form>
      </div>
    </div>
  </div>

</header>
