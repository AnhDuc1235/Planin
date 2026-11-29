import { ref } from 'vue';
import { http, HttpError } from '@/lib/http';
import { errorMessage } from '@/lib/errors';
import { findTask } from '@/lib/columns';

/**
 * NHÃN của bảng và việc gán/gỡ nhãn cho thẻ (bước 11). Gọi backend bằng fetch (session + CSRF), KHÔNG tải lại
 * trang. `columns` là ref do useBoardLists tạo (nguồn dữ liệu duy nhất của bảng); `labels` là danh sách nhãn
 * của bảng (kể cả nhãn chưa gán thẻ nào) cho popover chọn nhãn.
 *
 * Mỗi thao tác trả về `null` nếu thành công, hoặc chuỗi lỗi tiếng Việt (không ném lỗi ra ngoài). Dữ liệu cục bộ
 * chỉ đổi SAU khi server xác nhận. Mỗi thẻ giữ BẢN SAO riêng của nhãn ({id, name, color}) nên sửa/xóa nhãn phải
 * cập nhật cả các thẻ đang dùng nhãn đó. Chỉ sửa thuộc tính trên đối tượng thẻ sẵn có (không thay đối tượng)
 * nên không ảnh hưởng thao tác kéo thả đang giữ tham chiếu thẻ.
 */
export function useBoardLabels(columns, boardId, initialLabels = []) {
    const labels = ref(initialLabels.map((label) => ({ ...label })));

    const isNotFound = (error) => error instanceof HttpError && error.status === 404;

    function eachCard(callback) {
        columns.value.forEach((list) => list.tasks.forEach(callback));
    }

    function removeFromCards(labelId) {
        eachCard((task) => {
            task.labels = task.labels.filter((label) => label.id !== labelId);
        });
    }

    /** Tạo nhãn mới của bảng (chưa gán cho thẻ nào). */
    async function createLabel(name, color) {
        try {
            const data = await http.post(`/boards/${boardId}/labels`, { name, color });
            labels.value.push({ ...data.label });
            return null;
        } catch (error) {
            return errorMessage(error);
        }
    }

    /** Sửa tên/màu nhãn. Chỉ gửi trường đã đổi; không đổi gì thì không gọi server. */
    async function updateLabel(label, { name, color }) {
        const fields = {};
        if (name !== undefined && name !== label.name) fields.name = name;
        if (color !== undefined && color !== label.color) fields.color = color;
        if (Object.keys(fields).length === 0) return null;

        try {
            const data = await http.put(`/labels/${label.id}`, fields);
            const updated = data.label;

            const target = labels.value.find((item) => item.id === label.id);
            if (target) Object.assign(target, updated);
            eachCard((task) => {
                task.labels.forEach((item) => {
                    if (item.id === label.id) Object.assign(item, updated);
                });
            });
            return null;
        } catch (error) {
            return errorMessage(error);
        }
    }

    /** Xóa nhãn khỏi bảng và khỏi mọi thẻ. Nhãn đã không còn (404) thì coi như xong. */
    async function deleteLabel(label) {
        try {
            await http.delete(`/labels/${label.id}`);
        } catch (error) {
            if (!isNotFound(error)) return errorMessage(error);
        }

        labels.value = labels.value.filter((item) => item.id !== label.id);
        removeFromCards(label.id);
        return null;
    }

    /** Gán nhãn cho thẻ (idempotent). */
    async function attachLabel(task, label) {
        try {
            await http.put(`/tasks/${task.id}/labels/${label.id}`);
        } catch (error) {
            return errorMessage(error);
        }

        const card = findTask(columns.value, task.id)?.task;
        if (card && !card.labels.some((item) => item.id === label.id)) {
            card.labels.push({ id: label.id, name: label.name, color: label.color });
        }
        return null;
    }

    /** Gỡ nhãn khỏi thẻ (idempotent). */
    async function detachLabel(task, label) {
        try {
            await http.delete(`/tasks/${task.id}/labels/${label.id}`);
        } catch (error) {
            if (!isNotFound(error)) return errorMessage(error);
        }

        const card = findTask(columns.value, task.id)?.task;
        if (card) card.labels = card.labels.filter((item) => item.id !== label.id);
        return null;
    }

    return { labels, createLabel, updateLabel, deleteLabel, attachLabel, detachLabel };
}
