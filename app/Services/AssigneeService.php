<?php

namespace App\Services;

use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use App\Policies\BoardPolicy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Nghiệp vụ NGƯỜI ĐƯỢC GIAO (bảng task_assignees, duy nhất theo cặp task_id + user_id).
 * Service không kiểm tra quyền (đã có TaskPolicy::addAssignee); chỉ lo dữ liệu.
 *
 * Quy tắc "ai được giao" nằm ở BoardPolicy::assignableAs: thành viên workspace (mọi vai trò) VÀ xem được bảng.
 */
class AssigneeService
{
    public function __construct(private readonly BoardPolicy $boardPolicy)
    {
    }

    /**
     * Những người có thể được giao thẻ trong $board, sắp theo tên. Dùng cho danh sách chọn người trên Vue.
     * Chỉ tốn một truy vấn thành viên: lọc bằng vai trò (pivot) đã nạp, không tra vai trò từng người.
     *
     * @return Collection<int, User>
     */
    public function candidates(Board $board): Collection
    {
        $board->loadMissing('workspace.members');

        $workspace = $board->workspace;

        if (! $workspace) {
            return new Collection();
        }

        return $workspace->members
            ->filter(fn (User $member) => $this->boardPolicy->assignableAs(
                $board,
                WorkspaceRole::tryFrom((string) $member->pivot->role),
                (int) $member->getKey(),
            ))
            ->sortBy(fn (User $member) => mb_strtolower((string) $member->name))
            ->values();
    }

    /**
     * Gỡ khỏi MỌI thẻ của bảng những người không còn đủ điều kiện được giao (BoardPolicy::assignableAs). Gọi khi
     * quyền xem bảng đổi (vd. chuyển sang 'private' thì viewer/member không phải người tạo không còn thấy bảng):
     * tránh để một người đứng tên thẻ mà họ không xem được. Tính cả thẻ đã lưu trữ/xóa mềm (khôi phục sau này
     * sẽ không "sống lại" người không hợp lệ). KHÔNG gọi khi lưu trữ bảng: bảng sẽ được khôi phục và người được
     * giao phải còn nguyên.
     *
     * @return int  số lượt giao đã gỡ
     */
    public function pruneIneligible(Board $board): int
    {
        $eligible = $this->candidates($board)->pluck('id')->all();

        $taskIds = Task::withTrashed()
            ->select('tasks.id')
            ->whereIn('task_list_id', TaskList::withTrashed()->select('id')->where('board_id', $board->getKey()));

        return DB::table('task_assignees')
            ->whereIn('task_id', $taskIds)
            ->whereNotIn('user_id', $eligible)
            ->delete();
    }

    /** Giao thẻ cho $user. Idempotent: đã giao rồi thì không làm gì (không lỗi trùng). */
    public function attach(Task $task, User $user): void
    {
        try {
            $alreadyAssigned = $task->assignees()->whereKey($user->getKey())->exists();
            $task->assignees()->syncWithoutDetaching([$user->getKey()]);

            if (! $alreadyAssigned) {
                $actor = auth()->user();
                if ($actor instanceof User && (int) $actor->getKey() !== (int) $user->getKey()) {
                    $user->notify(new TaskAssignedNotification($task, $actor));
                }
            }
        } catch (UniqueConstraintViolationException) {
            // Hai request giao cùng lúc: bản ghi đã có, coi như xong.
        }
    }

    /** Bỏ giao thẻ cho $user. Idempotent: chưa giao thì không làm gì. */
    public function detach(Task $task, User $user): void
    {
        $task->assignees()->detach($user->getKey());
    }
}
