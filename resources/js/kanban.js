import Sortable from 'sortablejs';

// 1. Ẩn 1 phần tử, hiện form và đặt con trỏ vào ô nhập (dùng cho Thêm cột / Thêm thẻ / Sửa bình luận)
window.toggleAddForm = function (hideId, showId, focusId) {
    const hideEl = document.getElementById(hideId);
    const showEl = document.getElementById(showId);

    if (hideEl) hideEl.classList.add('hidden');
    if (showEl) showEl.classList.remove('hidden');

    if (focusId) {
        const input = document.getElementById(focusId);
        if (input) input.focus();
    }
};

// 2. Gửi vị trí mới lên Laravel sau khi kéo thả cột hoặc thẻ
async function savePosition(url, data) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    const csrf = meta ? meta.getAttribute('content') : '';

    try {
        const res = await fetch(url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(data),
        });

        if (!res.ok) {
            const body = await res.json().catch(() => ({}));
            if (window.toastr) {
                window.toastr.error(body.message || 'Không thể lưu vị trí mới.');
            }
            setTimeout(() => window.location.reload(), 800);
        }
    } catch {
        if (window.toastr) window.toastr.error('Mất kết nối máy chủ.');
        setTimeout(() => window.location.reload(), 800);
    }
}

// 3. Bật kéo thả cột và thẻ bằng SortableJS (chỉ bật khi user có quyền sửa bảng)
const listsBox = document.getElementById('kanban-lists');
if (listsBox && listsBox.dataset.canEdit === '1') {
    new Sortable(listsBox, {
        animation: 150,
        handle: '.column-handle',
        draggable: '.kanban-list',
        ghostClass: 'opacity-40',
        onEnd(event) {
            if (event.oldIndex === event.newIndex) return;
            savePosition('/lists/' + event.item.dataset.listId + '/move', {
                position: event.newIndex,
            });
        },
    });

    for (const taskList of document.querySelectorAll('.kanban-tasks')) {
        new Sortable(taskList, {
            group: 'kanban-tasks',
            animation: 150,
            draggable: '.kanban-task',
            ghostClass: 'opacity-40',
            onEnd(event) {
                if (event.from === event.to && event.oldIndex === event.newIndex) return;
                savePosition('/tasks/' + event.item.dataset.taskId + '/move', {
                    to_list_id: Number(event.to.dataset.listId),
                    position: event.newIndex,
                });
            },
        });
    }
}

// 4. Đóng menu "..." của cột khi bấm ra ngoài
document.addEventListener('click', function (event) {
    for (const menu of document.querySelectorAll('.board-popover')) {
        const clickedBtn = event.target.closest('[onclick*="' + menu.id + '"]');
        if (!menu.contains(event.target) && !clickedBtn) {
            menu.classList.add('hidden');
        }
    }
});
