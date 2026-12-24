<?php

/*
|--------------------------------------------------------------------------
| Cấu hình riêng của Planin
|--------------------------------------------------------------------------
| Giá trị lưu trong database luôn là KEY tiếng Anh (vd: 'admin', 'high'),
| còn nhãn hiển thị tiếng Việt nằm ở đây. Khi thêm/sửa giá trị enum trong
| migration, nhớ cập nhật mục tương ứng ở file này.
|
| Cách dùng:
|   config('planin.enums.task_priority.high')            // "Cao"
|   \App\Support\PlaninEnum::label('task_priority', 'high')
|   $task->priority_label                                // accessor trong model
*/

return [

    'enums' => [

        // users.role (quyền toàn hệ thống)
        'user_role' => [
            'admin' => 'Quản trị viên',
            'member' => 'Thành viên',
        ],

        // workspaces.visibility
        'workspace_visibility' => [
            'private' => 'Riêng tư',
            'public' => 'Công khai',
        ],

        // workspace_members.role (quyền trong từng workspace)
        'workspace_member_role' => [
            'admin' => 'Quản trị viên',
            'member' => 'Thành viên',
            'viewer' => 'Người xem',
        ],

        // boards.visibility
        'board_visibility' => [
            'private' => 'Riêng tư',
            'workspace' => 'Không gian làm việc',
            'public' => 'Công khai',
        ],

        // tasks.priority
        'task_priority' => [
            'low' => 'Thấp',
            'medium' => 'Trung bình',
            'high' => 'Cao',
            'urgent' => 'Khẩn cấp',
        ],
    ],

    // activity_logs.action (cột string, không phải enum DB nhưng cũng cần nhãn tiếng Việt)
    'activity_actions' => [
        'created' => 'Đã tạo',
        'updated' => 'Đã cập nhật',
        'moved' => 'Đã di chuyển',
        'completed' => 'Đã hoàn thành',
        'commented' => 'Đã bình luận',
        'member_added' => 'Đã thêm thành viên',
        'member_removed' => 'Đã xóa thành viên',
        'member_left' => 'Đã rời không gian làm việc',
        'role_changed' => 'Đã đổi vai trò',
        'archived' => 'Đã lưu trữ',
        'restored' => 'Đã khôi phục',
        'deleted' => 'Đã xóa',
    ],

    // Phông nền bảng (boards.background): giá trị CSS => tên hiển thị.
    'board_backgrounds' => [
        'linear-gradient(135deg, #404EED, #5865F2)' => 'Discord Blurple',
        'linear-gradient(135deg, #1E1F22, #2B2D31, #5865F2)' => 'Đêm Discord',
        'linear-gradient(135deg, #0079BF, #5067C5)' => 'Xanh dương',
        'linear-gradient(135deg, #0f2027, #203a43, #2c5364)' => 'Xanh đại dương',
        '#5865F2' => 'Blurple',
        '#4752C4' => 'Indigo đậm',
        '#2B2D31' => 'Than tối',
        '#0079BF' => 'Xanh biển',
    ],

    // Màu nhãn (labels.color) và màu workspace (workspaces.color)
    'label_colors' => [
        '#5865F2' => 'Blurple',
        '#57F287' => 'Xanh lá',
        '#FEE75C' => 'Vàng',
        '#FF9F1A' => 'Cam',
        '#ED4245' => 'Đỏ',
        '#00C2E0' => 'Xanh ngọc',
        '#0079BF' => 'Xanh dương',
        '#EB459E' => 'Hồng',
    ],

    'workspace_colors' => [
        '#5865F2',
        '#4752C4',
        '#0079BF',
        '#57F287',
        '#FF9F1A',
        '#ED4245',
    ],

    // Mật khẩu của các tài khoản mẫu do seeder tạo
    'seed_password' => 'password123',
];
