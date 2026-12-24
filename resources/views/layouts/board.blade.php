{{--
    LAYOUT BẢNG KANBAN: toàn màn hình, nền theo phông của bảng, cột cuộn ngang.
    Nạp resources/js/kanban.js (kéo thả bằng SortableJS) và board.scripts (mở/đóng modal).
--}}
@extends('layouts.base')

@section('body_class', 'h-screen overflow-hidden flex flex-col bg-white text-[#091E42] antialiased font-sans')

@section('body')
    @push('head')
        @vite(['resources/js/kanban.js'])
    @endpush

    @include('board.header')

    <main
        class="flex-1 min-h-0 overflow-hidden"
        style="background: {{ \App\Models\Board::safeBackground($board->background ?? null) }};"
    >
        @yield('content')
    </main>

    <x-flash />

    @push('scripts')
        @include('board.scripts')
    @endpush
@endsection
