<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\Label;
use App\Models\User;

/**
 * Quyền thao tác NHÃN. Nhãn thuộc về BẢNG (labels.board_id) nên quyền dựa vào bảng: mọi quyền đều gọi lại
 * BoardPolicy::editCards (member trở lên, xem được bảng, bảng chưa lưu trữ). Viewer, khách xem bảng public và
 * người ngoài workspace bị từ chối; bảng đã lưu trữ thì không ai sửa được nhãn.
 *
 *   create : tạo nhãn trong bảng   (gọi can('create', [Label::class, $board]))
 *   update : sửa tên/màu nhãn
 *   delete : xóa nhãn (gỡ khỏi mọi thẻ của bảng)
 *
 * Gán/gỡ nhãn cho thẻ do TaskPolicy (addLabel) quyết định, không nằm ở đây.
 * Bảng đã xóa mềm thì $label->board là null => từ chối.
 */
class LabelPolicy
{
    public function create(User $user, Board $board): bool
    {
        return $user->can('editCards', $board);
    }

    public function update(User $user, Label $label): bool
    {
        return $this->editCards($user, $label);
    }

    public function delete(User $user, Label $label): bool
    {
        return $this->editCards($user, $label);
    }

    private function editCards(User $user, Label $label): bool
    {
        $board = $label->board;

        return $board !== null && $user->can('editCards', $board);
    }
}
