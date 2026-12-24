{{-- Phần Bình luận trong popup thẻ (chỉ hiển thị ở chế độ xem; người viết có thể sửa/xóa bình luận của mình) --}}
<section class="space-y-3 border-t border-gray-200 pt-4">
  <h3 class="text-sm font-bold text-[#091E42]">Bình luận ({{ $task->comments->count() }})</h3>

  @if ($canEdit)
    <form method="POST" action="{{ route('tasks.comments.store', $task) }}" class="space-y-2">
      @csrf
      <textarea
        name="content"
        rows="2"
        maxlength="10000"
        required
        placeholder="Viết bình luận..."
        class="w-full rounded-md border border-gray-300 px-3 py-2 text-xs focus:border-[#5865F2] focus:outline-none"
      ></textarea>
      <button type="submit" class="rounded-md bg-[#5865F2] hover:bg-[#4752C4] px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">
        Gửi bình luận
      </button>
    </form>
  @endif

  <ul class="space-y-2.5">
    @forelse ($task->comments as $comment)
      @php $isOwner = $canEdit && (int) $comment->user_id === (int) auth()->id(); @endphp
      <li class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-xs space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <div>
            <strong class="text-[#091E42]">{{ $comment->user?->name ?? 'Thành viên' }}</strong>
            <span class="text-gray-400 ml-1">{{ $comment->created_at?->diffForHumans() }}</span>
          </div>

          @if ($isOwner)
            <div class="flex items-center gap-3 shrink-0">
              <button
                type="button"
                onclick="toggleAddForm('commentText-{{ $comment->id }}', 'editCommentForm-{{ $comment->id }}', 'editCommentInput-{{ $comment->id }}')"
                class="text-[#5865F2] hover:underline cursor-pointer"
              >
                Sửa
              </button>
              <form method="POST" action="{{ route('comments.destroy', $comment) }}" onsubmit="return confirm('Xóa bình luận này?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-red-500 hover:underline cursor-pointer">Xóa</button>
              </form>
            </div>
          @endif
        </div>

        <p id="commentText-{{ $comment->id }}" class="whitespace-pre-line text-gray-700">{{ $comment->content }}</p>

        @if ($isOwner)
          <form
            id="editCommentForm-{{ $comment->id }}"
            method="POST"
            action="{{ route('comments.update', $comment) }}"
            class="hidden space-y-2 pt-1"
          >
            @csrf
            @method('PUT')
            <textarea
              id="editCommentInput-{{ $comment->id }}"
              name="content"
              rows="2"
              maxlength="10000"
              required
              class="w-full rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs focus:border-[#5865F2] focus:outline-none"
            >{{ $comment->content }}</textarea>
            <div class="flex items-center gap-2">
              <button type="submit" class="rounded bg-[#5865F2] hover:bg-[#4752C4] px-3 py-1 text-xs font-semibold text-white cursor-pointer">
                Lưu
              </button>
              <button
                type="button"
                onclick="toggleAddForm('editCommentForm-{{ $comment->id }}', 'commentText-{{ $comment->id }}')"
                class="rounded px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-200 cursor-pointer"
              >
                Hủy
              </button>
            </div>
          </form>
        @endif
      </li>
    @empty
      <p class="text-xs text-gray-400">Chưa có bình luận nào.</p>
    @endforelse
  </ul>
</section>
