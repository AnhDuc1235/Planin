/**
 * Chuẩn hóa chuỗi để tìm kiếm tiếng Việt: bỏ dấu, đ -> d, chữ thường. "Nguyễn Đức" và "nguyen duc" khớp nhau.
 */
export function fold(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'd')
        .toLowerCase();
}
