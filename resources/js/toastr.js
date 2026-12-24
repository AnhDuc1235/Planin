import $ from 'jquery';
import toastr from 'toastr';
import 'toastr/build/toastr.min.css';

// Gắn jQuery và Toastr ra biến toàn cục để mọi trang đều dùng được
window.$ = $;
window.jQuery = $;
window.toastr = toastr;

// Cấu hình kiểu hiển thị của Toastr (góc trên bên phải, tự tắt sau 4 giây)
toastr.options = {
    closeButton: true,
    progressBar: true,
    positionClass: 'toast-top-right',
    timeOut: 4000,
    extendedTimeOut: 1500,
};

// Đọc danh sách thông báo flash từ thẻ <div id="flash-messages"> do Laravel tạo ra
function showFlashMessages() {
    const box = document.getElementById('flash-messages');
    if (!box) {
        return;
    }

    const raw = box.getAttribute('data-flashes');
    if (!raw) {
        return;
    }

    const list = JSON.parse(raw);
    for (let i = 0; i < list.length; i++) {
        const item = list[i];
        if (item.type === 'success') {
            toastr.success(item.message);
        } else if (item.type === 'error') {
            toastr.error(item.message);
        } else if (item.type === 'warning') {
            toastr.warning(item.message);
        } else if (item.type === 'info') {
            toastr.info(item.message);
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', showFlashMessages);
} else {
    showFlashMessages();
}
