import { http, HttpError } from '@/lib/http';
import { errorMessage } from '@/lib/errors';
import { findTask } from '@/lib/columns';

/**
 * NGƯỜI ĐƯỢC GIAO của thẻ (bước 11). Gọi backend bằng fetch (session + CSRF), KHÔNG tải lại trang.
 * `columns` là ref do useBoardLists tạo. Mỗi thao tác trả về `null` nếu thành công, hoặc chuỗi lỗi tiếng Việt.
 * Dữ liệu cục bộ chỉ đổi SAU khi server xác nhận; chỉ sửa thuộc tính trên đối tượng thẻ sẵn có (không thay đối
 * tượng) nên không ảnh hưởng thao tác kéo thả.
 */
export function useBoardAssignees(columns) {
    /** Giao thẻ cho `user` ({id, name, initials, avatar_url}). Idempotent. */
    async function attachAssignee(task, user) {
        try {
            await http.put(`/tasks/${task.id}/assignees/${user.id}`);
        } catch (error) {
            return errorMessage(error);
        }

        const card = findTask(columns.value, task.id)?.task;
        if (card && !card.assignees.some((item) => item.id === user.id)) {
            card.assignees.push({ id: user.id, name: user.name, initials: user.initials, avatar_url: user.avatar_url });
        }
        return null;
    }

    /** Bỏ giao thẻ cho `user`. Idempotent; 404 (thẻ/người không còn) thì chỉ cần gỡ khỏi giao diện. */
    async function detachAssignee(task, user) {
        try {
            await http.delete(`/tasks/${task.id}/assignees/${user.id}`);
        } catch (error) {
            if (!(error instanceof HttpError && error.status === 404)) return errorMessage(error);
        }

        const card = findTask(columns.value, task.id)?.task;
        if (card) card.assignees = card.assignees.filter((item) => item.id !== user.id);
        return null;
    }

    return { attachAssignee, detachAssignee };
}
