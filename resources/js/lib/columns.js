/**
 * Tìm một thẻ theo id trong danh sách cột đang hiển thị (mảng `columns.value` của useBoardLists).
 * Trả về { list, task } hoặc null. Dùng cho các composable cập nhật thẻ sau khi gọi server (nhãn, người được giao...).
 */
export function findTask(columns, taskId) {
    for (const list of columns) {
        const task = list.tasks.find((item) => item.id === taskId);
        if (task) return { list, task };
    }

    return null;
}
