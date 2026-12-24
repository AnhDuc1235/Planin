{{--
    Thông báo flash dùng thư viện Toastr. Dùng: <x-flash />
    Controller: return back()->with('success', 'Đã lưu.');
    Khóa hỗ trợ: success | error | warning | info | status (coi như success).
--}}
@php
    $flashes = [];
    foreach (['success', 'error', 'warning', 'info', 'status'] as $key) {
        $message = session($key);
        if (is_string($message) && $message !== '') {
            $flashes[] = [
                'type' => $key === 'status' ? 'success' : $key,
                'message' => $message,
            ];
        }
    }
@endphp

@if (count($flashes) > 0)
    <div
        id="flash-messages"
        class="hidden"
        data-flashes="{{ json_encode($flashes, JSON_UNESCAPED_UNICODE) }}"
    ></div>
@endif
