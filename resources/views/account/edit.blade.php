@extends('layouts.app')

@section('title', 'Hồ sơ cá nhân - Planin')

@section('content')
<div class="flex-1 min-w-0 px-4 sm:px-8 py-8 bg-white text-[#091E42]">
  <div class="max-w-2xl mx-auto space-y-8">

    <h1 class="text-xl font-bold text-[#091E42]">Hồ sơ cá nhân</h1>

    {{-- 1. THÔNG TIN CÁ NHÂN --}}
    <section class="bg-white border border-gray-200 rounded-xl p-6 shadow-xs">
      <h2 class="text-sm font-bold text-[#091E42] mb-4">Thông tin cá nhân</h2>

      @if ($errors->any())
        <div class="mb-4 p-2.5 bg-red-50 border border-red-200 text-red-600 rounded-md text-xs font-normal">
          <ul class="list-disc pl-4 space-y-0.5">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form method="POST" action="{{ route('account.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="flex items-center space-x-3">
          <div class="w-14 h-14 rounded-full bg-[#5865F2] text-white text-lg font-bold flex items-center justify-center shrink-0 uppercase">
            {{ $user->initials }}
          </div>
          <div class="min-w-0">
            <p class="text-sm font-bold text-[#091E42] truncate">{{ $user->name }}</p>
            <p class="text-xs text-gray-500 truncate">{{ $user->email }}</p>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-[#172B4D] mb-1">
            Họ và tên <span class="text-red-500">*</span>
          </label>
          <input
            type="text"
            name="name"
            value="{{ old('name', $user->name) }}"
            required
            maxlength="100"
            class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] bg-white text-[#091E42] transition"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-[#172B4D] mb-1">Email</label>
          <input
            type="email"
            value="{{ $user->email }}"
            disabled
            class="w-full px-3 py-2 text-sm rounded-md border border-gray-200 bg-gray-50 text-gray-500 cursor-not-allowed"
          />
        </div>

        <button
          type="submit"
          class="py-2.5 px-5 bg-[#5865F2] hover:bg-[#4752C4] text-white text-sm font-semibold rounded-md transition cursor-pointer"
        >
          Lưu thay đổi
        </button>
      </form>
    </section>

    {{-- 2. ĐỔI MẬT KHẨU --}}
    <section class="bg-white border border-gray-200 rounded-xl p-6 shadow-xs">
      <h2 class="text-sm font-bold text-[#091E42] mb-4">Đổi mật khẩu</h2>

      @if ($errors->updatePassword->any())
        <div class="mb-4 p-2.5 bg-red-50 border border-red-200 text-red-600 rounded-md text-xs font-normal">
          <ul class="list-disc pl-4 space-y-0.5">
            @foreach ($errors->updatePassword->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
          <label class="block text-xs font-semibold text-[#172B4D] mb-1">
            Mật khẩu hiện tại <span class="text-red-500">*</span>
          </label>
          <input
            type="password"
            name="current_password"
            required
            autocomplete="current-password"
            class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] bg-white text-[#091E42] transition"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-[#172B4D] mb-1">
            Mật khẩu mới <span class="text-red-500">*</span>
          </label>
          <input
            type="password"
            name="password"
            required
            minlength="8"
            autocomplete="new-password"
            placeholder="Tối thiểu 8 ký tự"
            class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] bg-white text-[#091E42] placeholder-gray-400 transition"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-[#172B4D] mb-1">
            Nhập lại mật khẩu mới <span class="text-red-500">*</span>
          </label>
          <input
            type="password"
            name="password_confirmation"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:border-[#5865F2] bg-white text-[#091E42] transition"
          />
        </div>

        <button
          type="submit"
          class="py-2.5 px-5 bg-[#5865F2] hover:bg-[#4752C4] text-white text-sm font-semibold rounded-md transition cursor-pointer"
        >
          Đổi mật khẩu
        </button>
      </form>
    </section>

  </div>
</div>
@endsection

@push('scripts')
  @include('board.scripts')
@endpush
