@extends('layouts.guest')

@section('content')
<div class="min-h-screen flex flex-col font-sans bg-white text-[#091E42]">

    @include('layouts.navbar')

    <main class="flex-1">
        <div
          class="min-h-[calc(100vh-64px)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 bg-cover bg-center bg-no-repeat relative"
          style="background-image: url('/asset/hero-discord-bg.jpg');"
        >
          <div class="absolute inset-0 bg-[#1E1F22]/45"></div>
          <div class="relative z-10 max-w-sm w-full bg-white p-8 rounded-xl border border-gray-200 shadow-2xl">

            <div class="flex justify-center mb-5">
              <a href="/" class="cursor-pointer">
                <img
                  src="/logo/planin-logo-board-transparent.svg"
                  alt="Planin Logo"
                  class="h-10 w-auto object-contain"
                />
              </a>
            </div>

            <h2 class="text-base sm:text-lg font-bold text-[#091E42] text-center mb-6 leading-normal">
              Đăng nhập để tiếp tục
            </h2>

            @if ($errors->any())
              <div class="mb-4 p-2.5 bg-red-50 border border-red-200 text-red-600 rounded-md text-xs font-normal">
                {{ $errors->first() }}
              </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
              @csrf

              <div>
                <label class="block text-xs font-semibold text-[#172B4D] mb-1">
                  Email <span class="text-red-500">*</span>
                </label>
                <input
                  type="email"
                  name="email"
                  value="{{ old('email') }}"
                  required
                  placeholder="Nhập địa chỉ email"
                  class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] bg-white text-[#091E42] placeholder-gray-400 transition"
                />
              </div>

              <div>
                <label class="block text-xs font-semibold text-[#172B4D] mb-1">
                  Mật khẩu <span class="text-red-500">*</span>
                </label>
                <input
                  type="password"
                  name="password"
                  required
                  placeholder="Nhập mật khẩu"
                  class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] bg-white text-[#091E42] placeholder-gray-400 transition"
                />
              </div>

              <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center space-x-2 text-gray-600 cursor-pointer">
                  <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded border-gray-300 accent-[#5865F2]" />
                  <span>Ghi nhớ đăng nhập</span>
                </label>
                <a href="{{ route('password.request') }}" class="font-semibold text-[#5865F2] hover:underline cursor-pointer">
                  Quên mật khẩu?
                </a>
              </div>

              <button
                type="submit"
                class="w-full mt-2 py-2.5 px-4 bg-[#5865F2] hover:bg-[#4752C4] text-white text-sm font-semibold rounded-md transition duration-150 cursor-pointer"
              >
                Đăng nhập
              </button>
            </form>

            <div class="mt-6 text-center text-xs text-gray-500 space-y-2 border-t border-gray-100 pt-4 font-normal">
              <p>
                Chưa có tài khoản?
                <a href="{{ route('register') }}" class="font-semibold text-[#5865F2] hover:underline ml-1 cursor-pointer">
                  Đăng ký ngay
                </a>
              </p>

              <div>
                <a href="/" class="text-gray-400 hover:text-gray-600 transition cursor-pointer">
                  &larr; Quay lại Trang chủ
                </a>
              </div>
            </div>

          </div>
        </div>
    </main>

</div>
@endsection
