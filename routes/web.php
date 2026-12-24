<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AssigneeController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskListController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceMemberController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (100% Laravel MVC thuần Session + CSRF)
|--------------------------------------------------------------------------
*/

// 1. Trang chủ
Route::get('/', fn () => view('home'))->name('home');

// 2. Khách chưa đăng nhập
Route::middleware('check.guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::get('/register', [AccountController::class, 'create'])->name('register');
    Route::post('/register', [AccountController::class, 'store'])->name('register.post');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// 3. Đã đăng nhập
Route::middleware('check.login')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    // Thông báo (đọc + chấp nhận/từ chối lời mời workspace)
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/accept', [NotificationController::class, 'accept'])->name('notifications.accept');
    Route::post('/notifications/{id}/decline', [NotificationController::class, 'decline'])->name('notifications.decline');

    // Hồ sơ cá nhân
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

    // Không gian làm việc (Workspace)
    Route::pattern('workspace', '[0-9]+');
    Route::controller(WorkspaceController::class)->group(function () {
        Route::get('/workspaces', 'index')->name('workspaces.index');
        Route::post('/workspaces', 'store')->name('workspaces.store');
        Route::get('/workspaces/{workspace}', 'show')->name('workspaces.show');
        Route::put('/workspaces/{workspace}', 'update')->name('workspaces.update');
        Route::delete('/workspaces/{workspace}', 'destroy')->name('workspaces.destroy');
    });

    // Thành viên Workspace
    Route::pattern('member', '[0-9]+');
    Route::middleware('workspace.member')->controller(WorkspaceMemberController::class)->group(function () {
        Route::post('/workspaces/{workspace}/members', 'store')->name('workspaces.members.store');
        Route::put('/workspaces/{workspace}/members/{member}', 'update')->name('workspaces.members.update');
        Route::delete('/workspaces/{workspace}/members/{member}', 'destroy')->name('workspaces.members.destroy');
        Route::post('/workspaces/{workspace}/leave', 'leave')->name('workspaces.leave');
    });

    // Bảng (Board)
    Route::pattern('board', '[0-9]+');
    Route::controller(BoardController::class)->group(function () {
        Route::get('/workspaces/{workspace}/boards', 'index')->name('boards.index');
        Route::get('/workspaces/{workspace}/boards/archived', 'archived')->name('boards.archived');
        Route::post('/workspaces/{workspace}/boards', 'store')->name('boards.store');

        Route::get('/boards/{board}', 'show')->name('boards.show');
        Route::get('/boards/{board}/archived-items', 'archivedItems')->name('boards.archived-items');
        Route::put('/boards/{board}', 'update')->name('boards.update');
        Route::post('/boards/{board}/archive', 'archive')->name('boards.archive');
        Route::post('/boards/{board}/restore', 'restore')->name('boards.restore');
        Route::delete('/boards/{board}', 'destroy')->name('boards.destroy');
        Route::post('/boards/{board}/duplicate', 'duplicate')->name('boards.duplicate');
        Route::post('/boards/{board}/star', 'toggleStar')->name('boards.star');
    });

    // Cột công việc (TaskList)
    Route::pattern('list', '[0-9]+');
    Route::controller(TaskListController::class)->group(function () {
        Route::post('/boards/{board}/lists', 'store')->name('lists.store');
        Route::put('/lists/{list}', 'update')->name('lists.update');
        Route::patch('/lists/{list}/move', 'move')->name('lists.move');
        Route::post('/lists/{list}/archive', 'archive')->name('lists.archive');
        Route::post('/lists/{list}/restore', 'restore')->name('lists.restore');
        Route::post('/lists/{list}/duplicate', 'duplicate')->name('lists.duplicate');
        Route::delete('/lists/{list}', 'destroy')->name('lists.destroy');
    });

    // Thẻ công việc (Task)
    Route::pattern('task', '[0-9]+');
    Route::controller(TaskController::class)->group(function () {
        Route::post('/lists/{list}/tasks', 'store')->name('tasks.store');
        Route::put('/tasks/{task}', 'update')->name('tasks.update');
        Route::patch('/tasks/{task}/move', 'move')->name('tasks.move');
        Route::post('/tasks/{task}/archive', 'archive')->name('tasks.archive');
        Route::post('/tasks/{task}/restore', 'restore')->name('tasks.restore');
        Route::post('/tasks/{task}/duplicate', 'duplicate')->name('tasks.duplicate');
        Route::delete('/tasks/{task}', 'destroy')->name('tasks.destroy');
    });

    // Nhãn (Label) & Người được giao (Assignee)
    Route::pattern('label', '[0-9]+');
    Route::pattern('assignee', '[0-9]+');
    Route::controller(LabelController::class)->group(function () {
        Route::post('/boards/{board}/labels', 'store')->name('labels.store');
        Route::put('/labels/{label}', 'update')->name('labels.update');
        Route::delete('/labels/{label}', 'destroy')->name('labels.destroy');
        Route::put('/tasks/{task}/labels/{label}', 'attach')->name('tasks.labels.attach');
        Route::delete('/tasks/{task}/labels/{label}', 'detach')->name('tasks.labels.detach');
    });
    Route::put('/tasks/{task}/assignees/{assignee}', [AssigneeController::class, 'attach'])->name('tasks.assignees.attach');
    Route::delete('/tasks/{task}/assignees/{assignee}', [AssigneeController::class, 'detach'])->name('tasks.assignees.detach');

    // Danh sách kiểm tra (Checklist & Item)
    Route::pattern('checklist', '[0-9]+');
    Route::pattern('checklistItem', '[0-9]+');
    Route::controller(ChecklistController::class)->group(function () {
        Route::post('/tasks/{task}/checklists', 'store')->name('tasks.checklists.store');
        Route::put('/checklists/{checklist}', 'update')->name('checklists.update');
        Route::delete('/checklists/{checklist}', 'destroy')->name('checklists.destroy');
        Route::post('/checklists/{checklist}/items', 'storeItem')->name('checklists.items.store');
        Route::put('/checklist-items/{checklistItem}', 'updateItem')->name('checklist-items.update');
        Route::delete('/checklist-items/{checklistItem}', 'destroyItem')->name('checklist-items.destroy');
    });

    // Tệp đính kèm (Attachment)
    Route::pattern('attachment', '[0-9]+');
    Route::controller(AttachmentController::class)->group(function () {
        Route::post('/tasks/{task}/attachments', 'store')->name('tasks.attachments.store');
        Route::get('/attachments/{attachment}/download', 'download')->name('attachments.download');
        Route::delete('/attachments/{attachment}', 'destroy')->name('attachments.destroy');
    });

    // Bình luận (Comment)
    Route::pattern('comment', '[0-9]+');
    Route::controller(CommentController::class)->group(function () {
        Route::post('/tasks/{task}/comments', 'store')->name('tasks.comments.store');
        Route::put('/comments/{comment}', 'update')->name('comments.update');
        Route::delete('/comments/{comment}', 'destroy')->name('comments.destroy');
    });
});
