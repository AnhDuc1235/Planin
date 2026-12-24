<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ArchivedItemsController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AssigneeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BoardStarController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ChecklistItemController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskLabelController;
use App\Http\Controllers\TaskListController;
use App\Http\Controllers\TaskListReorderController;
use App\Http\Controllers\TaskMoveController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceMemberController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (Dùng thuần Session - KHÔNG dùng API)
|--------------------------------------------------------------------------
*/

// 1. Trang chủ (Khách chưa đăng nhập vào xem trang chủ)
Route::get('/', function () {
    return view('home');
})->name('home');

// 2. Chỉ dành cho KHÁCH (đã đăng nhập thì middleware check.guest chuyển về /workspaces)
Route::middleware('check.guest')->group(function () {
    // Đăng nhập (AuthController / AuthService)
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    // Đăng ký tài khoản (AccountController / AccountService)
    Route::get('/register', [AccountController::class, 'create'])->name('register');
    Route::post('/register', [AccountController::class, 'store'])->name('register.post');

    // Quên / đặt lại mật khẩu. Tên route 'password.reset' là tên Laravel dùng để
    // dựng liên kết trong email, vì vậy KHÔNG đổi tên.
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// 3. Cần đăng nhập (middleware check.login; chưa đăng nhập -> /login, sau đó quay lại URL cũ)
Route::middleware('check.login')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    // Hồ sơ cá nhân: tên, avatar, đổi mật khẩu
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

    // Workspace (bước 4). Quyền kiểm tra bằng WorkspacePolicy; {workspace} chỉ nhận số.
    Route::pattern('workspace', '[0-9]+');
    Route::controller(WorkspaceController::class)->group(function () {
        Route::get('/workspaces', 'index')->name('workspaces.index');
        Route::post('/workspaces', 'store')->name('workspaces.store');
        Route::get('/workspaces/{workspace}', 'show')->name('workspaces.show');
        Route::put('/workspaces/{workspace}', 'update')->name('workspaces.update');
        Route::delete('/workspaces/{workspace}', 'destroy')->name('workspaces.destroy');
    });

    // Bảng (bước 6). Route lồng NÔNG: action cần workspace nằm dưới /workspaces/{workspace}/boards,
    // action trên một bảng cụ thể nằm ở /boards/{board}. Quyền kiểm tra bằng BoardPolicy
    // (trong FormRequest hoặc $this->authorize); {board} chỉ nhận số, bảng đã xóa mềm => 404.
    Route::pattern('board', '[0-9]+');
    Route::controller(BoardController::class)->group(function () {
        Route::get('/workspaces/{workspace}/boards', 'index')->name('boards.index');
        Route::get('/workspaces/{workspace}/boards/archived', 'archived')->name('boards.archived');
        Route::post('/workspaces/{workspace}/boards', 'store')->name('boards.store');

        Route::get('/boards/{board}', 'show')->name('boards.show');
        Route::get('/boards/{board}/archived-items', [ArchivedItemsController::class, 'index'])->name('boards.archived-items');
        Route::put('/boards/{board}', 'update')->name('boards.update');
        Route::post('/boards/{board}/archive', 'archive')->name('boards.archive');
        Route::post('/boards/{board}/restore', 'restore')->name('boards.restore');
        Route::delete('/boards/{board}', 'destroy')->name('boards.destroy');
        Route::post('/boards/{board}/duplicate', 'duplicate')->name('boards.duplicate');
        Route::get('/boards/{board}/snapshot', 'snapshot')->name('boards.snapshot');
    });
    Route::post('/boards/{board}/star', BoardStarController::class)->name('boards.star');
    Route::get('/boards/{board}/activity', [ActivityLogController::class, 'board'])->name('boards.activity');

    // Cột (bước 8): thao tác nền do Vue gọi (JSON/204). Thêm cột nằm dưới /boards/{board}, thao tác
    // trên một cột nằm ở /lists/{list}. Quyền kiểm tra bằng TaskListPolicy; {list} chỉ nhận số,
    // cột đã xóa mềm => 404.
    Route::pattern('list', '[0-9]+');
    Route::controller(TaskListController::class)->group(function () {
        Route::post('/boards/{board}/lists', 'store')->name('lists.store');
        Route::put('/lists/{list}', 'update')->name('lists.update');
        Route::post('/lists/{list}/archive', 'archive')->name('lists.archive');
        Route::post('/lists/{list}/restore', 'restore')->name('lists.restore');
        Route::delete('/lists/{list}', 'destroy')->name('lists.destroy');
        Route::post('/lists/{list}/duplicate', 'duplicate')->name('lists.duplicate');
    });
    // Kéo thả cột (bước 10): đổi thứ tự cột trong bảng. Body: position (chỉ số 0-based trong các cột đang hiển thị).
    Route::patch('/lists/{list}/move', TaskListReorderController::class)->name('lists.move');

    // Thẻ (bước 9): thao tác nền do Vue gọi (JSON/204). Thêm thẻ nằm dưới /lists/{list}, thao tác trên
    // một thẻ nằm ở /tasks/{task}. Quyền kiểm tra bằng TaskPolicy; {task} chỉ nhận số, thẻ đã xóa mềm => 404.
    Route::pattern('task', '[0-9]+');
    Route::controller(TaskController::class)->group(function () {
        Route::post('/lists/{list}/tasks', 'store')->name('tasks.store');
        Route::get('/tasks/{task}', 'show')->name('tasks.show');
        Route::put('/tasks/{task}', 'update')->name('tasks.update');
        Route::post('/tasks/{task}/archive', 'archive')->name('tasks.archive');
        Route::post('/tasks/{task}/restore', 'restore')->name('tasks.restore');
        Route::delete('/tasks/{task}', 'destroy')->name('tasks.destroy');
        Route::post('/tasks/{task}/duplicate', 'duplicate')->name('tasks.duplicate');
    });
    // Kéo thả thẻ (bước 10): đổi thứ tự trong cột hoặc chuyển sang cột khác cùng bảng.
    // Body: to_list_id, position (chỉ số 0-based trong các thẻ đang hiển thị của cột đích).
    Route::patch('/tasks/{task}/move', TaskMoveController::class)->name('tasks.move');
    Route::get('/tasks/{task}/activity', [ActivityLogController::class, 'task'])->name('tasks.activity');

    // Checklist và mục checklist: dữ liệu lồng theo thẻ/danh sách, quyền kiểm tra qua ChecklistPolicy.
    Route::pattern('checklist', '[0-9]+');
    Route::pattern('checklistItem', '[0-9]+');
    Route::get('/tasks/{task}/checklists', [ChecklistController::class, 'index'])->name('tasks.checklists.index');
    Route::post('/tasks/{task}/checklists', [ChecklistController::class, 'store'])->name('tasks.checklists.store');
    Route::put('/checklists/{checklist}', [ChecklistController::class, 'update'])->name('checklists.update');
    Route::delete('/checklists/{checklist}', [ChecklistController::class, 'destroy'])->name('checklists.destroy');
    Route::post('/checklists/{checklist}/items', [ChecklistItemController::class, 'store'])->name('checklists.items.store');
    Route::put('/checklist-items/{checklistItem}', [ChecklistItemController::class, 'update'])->name('checklist-items.update');
    Route::delete('/checklist-items/{checklistItem}', [ChecklistItemController::class, 'destroy'])->name('checklist-items.destroy');

    // Tệp đính kèm được lưu riêng trên private disk và chỉ tải xuống qua route có kiểm tra quyền.
    Route::pattern('attachment', '[0-9]+');
    Route::get('/tasks/{task}/attachments', [AttachmentController::class, 'index'])->name('tasks.attachments.index');
    Route::post('/tasks/{task}/attachments', [AttachmentController::class, 'store'])->name('tasks.attachments.store');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Bình luận thuộc thẻ; chỉ người tạo có thể sửa hoặc xóa bình luận của mình.
    Route::pattern('comment', '[0-9]+');
    Route::get('/tasks/{task}/comments', [CommentController::class, 'index'])->name('tasks.comments.index');
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])->name('tasks.comments.store');
    Route::put('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    // Nhãn và người được giao (bước 11): thao tác nền do Vue gọi (JSON/204), quyền kiểm tra bằng LabelPolicy /
    // TaskPolicy. Nhãn thuộc BẢNG: tạo nhãn nằm dưới /boards/{board}/labels, sửa/xóa ở /labels/{label}.
    // Gán/gỡ nhãn và giao/bỏ giao người là từng cặp (PUT = thêm, DELETE = bỏ, đều idempotent) nên hai
    // người thao tác khác nhau trên cùng một thẻ không ghi đè nhau. {label}, {assignee} chỉ nhận số.
    Route::pattern('label', '[0-9]+');
    Route::pattern('assignee', '[0-9]+');
    Route::controller(LabelController::class)->group(function () {
        Route::post('/boards/{board}/labels', 'store')->name('labels.store');
        Route::put('/labels/{label}', 'update')->name('labels.update');
        Route::delete('/labels/{label}', 'destroy')->name('labels.destroy');
    });
    Route::put('/tasks/{task}/labels/{label}', [TaskLabelController::class, 'attach'])->name('tasks.labels.attach');
    Route::delete('/tasks/{task}/labels/{label}', [TaskLabelController::class, 'detach'])->name('tasks.labels.detach');
    Route::put('/tasks/{task}/assignees/{assignee}', [AssigneeController::class, 'attach'])->name('tasks.assignees.attach');
    Route::delete('/tasks/{task}/assignees/{assignee}', [AssigneeController::class, 'detach'])->name('tasks.assignees.detach');

    // Thành viên workspace (bước 5): phải là thành viên (middleware) + Policy kiểm tra vai trò.
    Route::pattern('member', '[0-9]+');
    Route::middleware('workspace.member')
        ->controller(WorkspaceMemberController::class)
        ->group(function () {
            Route::post('/workspaces/{workspace}/members', 'store')->name('workspaces.members.store');
            Route::put('/workspaces/{workspace}/members/{member}', 'update')->name('workspaces.members.update');
            Route::delete('/workspaces/{workspace}/members/{member}', 'destroy')->name('workspaces.members.destroy');
            Route::post('/workspaces/{workspace}/leave', 'leave')->name('workspaces.leave');
        });
});

// 4. Route thử hạ tầng - CHỈ môi trường local (kiểm tra layout/Vue/trang lỗi)
if (app()->environment('local')) {
    Route::middleware('check.login')->prefix('_dev')->group(function () {
        Route::view('/vue-test', 'dev.vue-test')->name('dev.vue-test');
        Route::get('/abort/{code}', fn (int $code) => abort($code))
            ->whereIn('code', [403, 404, 419, 429, 500, 503])
            ->name('dev.abort');
    });
}
