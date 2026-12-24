<script setup>
import { computed, inject, nextTick, onBeforeUnmount, onMounted, provide, reactive, ref } from 'vue';
import ActivityFeed from '@/components/ActivityFeed.vue';
import AssigneePopover from '@/components/AssigneePopover.vue';
import AttachmentSection from '@/components/AttachmentSection.vue';
import ChecklistSection from '@/components/ChecklistSection.vue';
import LabelPopover from '@/components/LabelPopover.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { readableTextColor } from '@/lib/colors';
import { dueInfo, toInputValue } from '@/lib/dates';
import { errorMessage } from '@/lib/errors';
import { http } from '@/lib/http';

// Modal chi tiết thẻ (tiêu đề, mô tả, hạn chót, nhãn, người được giao). Mọi người xem được bảng đều mở được;
// chỉ người có quyền sửa (canEdit) thấy ô nhập, nút chọn nhãn/người và các nút lưu/lưu trữ/xóa, còn lại chỉ đọc.
// Nhãn và người được giao đọc thẳng từ `task` (thẻ trên bảng) nên gán/gỡ ở popover hiện ngay trên cả modal lẫn thẻ.
// `task` là thẻ trên bảng (reactive): khi thẻ bị lưu trữ/xóa, BoardPage tự đóng modal.
const props = defineProps({
    task: { type: Object, required: true },
    // Tên cột hiện tại do BoardPage tính từ columns (đúng sau kéo thả); rỗng thì dùng tên lấy lúc mở thẻ.
    columnName: { type: String, default: '' },
    currentUserId: { type: [Number, String], default: null },
});
const emit = defineEmits(['close', 'comments-count-change', 'checklists-progress-change', 'attachments-count-change']);

const permissions = inject('boardPermissions');
const canEdit = permissions.canEdit;
const { loadTask, updateTask, archiveTask, deleteTask, duplicateTask } = inject('boardTasks');

const loading = ref(true);
const loadError = ref('');
const listName = ref('');

// form = giá trị đang sửa; base = giá trị đã lưu trên server (để biết có thay đổi chưa và chỉ gửi trường đổi).
const form = reactive({ title: props.task.title, description: '', due: toInputValue(props.task.due_date) });
const base = reactive({ title: props.task.title, description: '', due: toInputValue(props.task.due_date) });

const saving = ref(false);
const saved = ref(false);
const actionError = ref('');
const confirmDiscard = ref(false);
const confirmDelete = ref(false);
const confirmation = ref(null);
const confirmationDialog = ref(null);
const busy = ref(false);
let confirmationResolver = null;
let confirmationOpener = null;

function confirmAction(options) {
    if (confirmationResolver) return Promise.resolve(false);

    confirmationOpener = document.activeElement;
    confirmation.value = {
        title: options.title,
        message: options.message,
        confirmText: options.confirmText ?? 'Xác nhận',
        cancelText: options.cancelText ?? 'Hủy',
        destructive: options.destructive ?? true,
    };

    return new Promise((resolve) => {
        confirmationResolver = resolve;
        nextTick(() => confirmationDialog.value?.focus());
    });
}

function resolveConfirmation(confirmed) {
    if (!confirmationResolver) return;

    const resolve = confirmationResolver;
    const opener = confirmationOpener;
    confirmationResolver = null;
    confirmationOpener = null;
    confirmation.value = null;
    resolve(confirmed);

    nextTick(() => {
        if (opener?.isConnected && typeof opener.focus === 'function') opener.focus();
    });
}

provide('confirmAction', confirmAction);

// Popover đang mở: 'labels' | 'assignees' | null. Mỗi popover nằm trong một vùng gốc để biết khi nào bấm ra ngoài.
const activePopover = ref(null);
const labelsRoot = ref(null);
const assigneesRoot = ref(null);
const commentsExpanded = ref(false);
const activeSideTab = ref('comments');
const commentsHeight = ref(null);
const comments = ref([]);
const commentText = ref('');
const commentsLoading = ref(false);
const commentsLoaded = ref(false);
const commentBusy = ref(false);
const commentError = ref('');
const editingCommentId = ref(null);
const editingCommentText = ref('');
const commentsList = ref(null);
const commentInput = ref(null);

function togglePopover(name) {
    activePopover.value = activePopover.value === name ? null : name;
}

function onDocumentPointerDown(event) {
    if (!activePopover.value) return;

    const root = activePopover.value === 'labels' ? labelsRoot.value : assigneesRoot.value;
    if (root && !root.contains(event.target)) activePopover.value = null;
}

function toggleComments() {
    if (!commentsExpanded.value) {
        commentsHeight.value = dialog.value?.getBoundingClientRect().height ?? null;
    } else {
        commentsHeight.value = null;
    }
    commentsExpanded.value = !commentsExpanded.value;
    if (commentsExpanded.value) {
        activeSideTab.value = 'comments';
        loadComments();
    }
}

function selectSideTab(tab) {
    activeSideTab.value = tab;
    if (tab === 'comments') loadComments();
}

function commentInitials(name) {
    return name.trim().split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase() || '?';
}

function formatCommentTime(date) {
    return new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(date);
}

function resizeCommentInput(event) {
    const textarea = event?.target ?? commentInput.value;
    if (!textarea) return;

    textarea.style.height = 'auto';
    const maxHeight = 100;
    textarea.style.height = `${Math.min(textarea.scrollHeight, maxHeight)}px`;
    textarea.style.overflowY = textarea.scrollHeight > maxHeight ? 'auto' : 'hidden';
}

function normalizeComment(comment) {
    return {
        id: comment.id,
        userId: comment.user_id,
        author: comment.user?.name ?? 'Unknown',
        content: comment.content,
        createdAt: new Date(comment.created_at),
    };
}

function syncCommentCount() {
    emit('comments-count-change', comments.value.length);
}

function syncChecklistProgress(progress) {
    emit('checklists-progress-change', progress);
}

function syncAttachmentCount(count) {
    emit('attachments-count-change', count);
}

async function loadComments() {
    if (commentsLoaded.value || commentsLoading.value) return;

    commentsLoading.value = true;
    commentError.value = '';
    try {
        const data = await http.get(`/tasks/${props.task.id}/comments`);
        comments.value = data.comments.map(normalizeComment);
        commentsLoaded.value = true;
        syncCommentCount();
        await nextTick();
        if (commentsList.value) commentsList.value.scrollTop = commentsList.value.scrollHeight;
    } catch (error) {
        commentError.value = errorMessage(error);
    } finally {
        commentsLoading.value = false;
    }
}

async function sendComment() {
    const content = commentText.value.trim();
    if (!canEdit.value || !content || commentBusy.value || commentsLoading.value) return;

    commentBusy.value = true;
    commentError.value = '';
    try {
        const data = await http.post(`/tasks/${props.task.id}/comments`, { content });
        comments.value.push(normalizeComment(data.comment));
        syncCommentCount();
        commentText.value = '';
        if (commentInput.value) {
            commentInput.value.style.height = '';
            commentInput.value.style.overflowY = 'hidden';
        }
        await nextTick();
        if (commentsList.value) commentsList.value.scrollTop = commentsList.value.scrollHeight;
    } catch (error) {
        commentError.value = errorMessage(error);
    } finally {
        commentBusy.value = false;
    }
}

function onCommentKeydown(event) {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
    event.preventDefault();
    sendComment();
}

function replyToComment(comment) {
    commentText.value = `@${comment.author} ${commentText.value}`;
    nextTick(() => {
        resizeCommentInput();
        commentInput.value?.focus();
    });
}

function editComment(comment) {
    editingCommentId.value = comment.id;
    editingCommentText.value = comment.content;
    commentError.value = '';
}

function cancelCommentEdit() {
    editingCommentId.value = null;
    editingCommentText.value = '';
}

async function saveCommentEdit(comment) {
    const content = editingCommentText.value.trim();
    if (!content || content === comment.content || commentBusy.value) return;

    commentBusy.value = true;
    commentError.value = '';
    try {
        const data = await http.put(`/comments/${comment.id}`, { content });
        const index = comments.value.findIndex((item) => item.id === comment.id);
        if (index !== -1) comments.value[index] = normalizeComment(data.comment);
        cancelCommentEdit();
    } catch (error) {
        commentError.value = errorMessage(error);
    } finally {
        commentBusy.value = false;
    }
}

async function deleteComment(comment) {
    if (commentBusy.value) return;

    commentBusy.value = true;
    commentError.value = '';
    try {
        await http.delete(`/comments/${comment.id}`);
        comments.value = comments.value.filter((item) => item.id !== comment.id);
        syncCommentCount();
    } catch (error) {
        commentError.value = errorMessage(error);
    } finally {
        commentBusy.value = false;
    }
}

const dialog = ref(null);
const titleInput = ref(null);
let savedTimer = null;
let opener = null;

const dirty = computed(
    () => form.title !== base.title || form.description !== base.description || form.due !== base.due,
);
const dueText = computed(() => dueInfo(props.task)?.title ?? 'Chưa đặt hạn chót');

function apply(detail) {
    base.title = form.title = detail.title;
    base.description = form.description = detail.description ?? '';
    base.due = form.due = toInputValue(detail.due_date);
    listName.value = detail.list?.name ?? '';
}

async function load() {
    const { data, error } = await loadTask(props.task.id);
    loading.value = false;

    if (error) {
        loadError.value = error;
        return;
    }

    apply(data);
    await nextTick();
    if (canEdit.value) titleInput.value?.focus();
}

async function save() {
    if (!canEdit.value || saving.value || loading.value || !dirty.value) return;

    const title = form.title.trim();
    if (title === '') {
        actionError.value = 'Vui lòng nhập tiêu đề thẻ.';
        titleInput.value?.focus();
        return;
    }

    // Chỉ gửi trường đã đổi. Hạn chót rỗng = bỏ hạn chót (null).
    const fields = {};
    if (title !== base.title) fields.title = title;
    if (form.description !== base.description) fields.description = form.description;
    if (form.due !== base.due) fields.due_date = form.due === '' ? null : form.due;

    if (Object.keys(fields).length === 0) {
        form.title = title; // chỉ khác ở khoảng trắng đầu/cuối tiêu đề: không cần gọi server
        return;
    }

    saving.value = true;
    actionError.value = '';
    confirmDiscard.value = false;
    const { data, error } = await updateTask(props.task, fields);
    saving.value = false;

    if (error) {
        actionError.value = error;
        return;
    }

    apply(data);
    saved.value = true;
    clearTimeout(savedTimer);
    savedTimer = setTimeout(() => (saved.value = false), 3000);
}

function requestClose() {
    // Có thay đổi chưa lưu: hỏi lại trước khi đóng.
    if (canEdit.value && dirty.value && !confirmDiscard.value) {
        confirmDiscard.value = true;
        return;
    }
    emit('close');
}

async function runDanger(action) {
    if (busy.value) return;
    busy.value = true;
    actionError.value = '';
    const failure = await action(props.task);
    busy.value = false;

    // Thành công: thẻ đã bị gỡ khỏi bảng nên BoardPage tự đóng modal. Lỗi: báo ngay trong modal.
    if (failure) {
        confirmDelete.value = false;
        actionError.value = failure;
    }
}

const archive = () => runDanger(archiveTask);
const remove = () => runDanger(deleteTask);
async function duplicate() {
    if (busy.value || !duplicateTask) return;
    busy.value = true;
    actionError.value = '';
    const failure = await duplicateTask(props.task);
    busy.value = false;
    if (failure) actionError.value = failure;
}

function onTitleEnter(event) {
    // Đang gõ dở bằng bộ gõ tiếng Việt (Telex/VNI): Enter chỉ để chốt chữ, chưa phải lưu.
    if (event.isComposing) return;
    event.preventDefault();
    save();
}

function onDocumentKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        if (confirmation.value) {
            resolveConfirmation(false);
            return;
        }
        // Đang mở popover thì Esc chỉ đóng popover, lần sau mới đóng modal.
        if (activePopover.value) {
            activePopover.value = null;
            return;
        }
        requestClose();
    }
}

// Giữ phím Tab trong modal (không nhảy ra các thẻ phía sau).
function onDialogKeydown(event) {
    const activeDialog = confirmation.value ? confirmationDialog.value : dialog.value;
    if (event.key !== 'Tab' || !activeDialog) return;

    const items = [
        ...activeDialog.querySelectorAll('button:not([disabled]), input:not([disabled]), textarea:not([disabled])'),
    ].filter((item) => item.getClientRects().length > 0);
    if (items.length === 0) {
        event.preventDefault();
        return;
    }

    const first = items[0];
    const last = items[items.length - 1];
    const current = document.activeElement;

    if (event.shiftKey && (current === first || current === activeDialog)) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && current === last) {
        event.preventDefault();
        first.focus();
    }
}

onMounted(() => {
    opener = document.activeElement;
    document.addEventListener('keydown', onDocumentKeydown);
    document.addEventListener('pointerdown', onDocumentPointerDown);
    dialog.value?.focus();
    load();
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onDocumentKeydown);
    document.removeEventListener('pointerdown', onDocumentPointerDown);
    clearTimeout(savedTimer);
    resolveConfirmation(false);
    opener?.focus?.(); // trả focus về thẻ đã mở modal
});
</script>

<template>
    <Teleport to="body">
        <div
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4 sm:p-8"
            @mousedown.self="requestClose"
        >
            <div
                ref="dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="task-modal-title"
                tabindex="-1"
                class="relative w-full rounded-xl bg-[#F4F5F7] shadow-2xl outline-none transition-[max-width] duration-200"
                :class="commentsExpanded ? 'max-w-6xl' : 'max-w-2xl'"
                :style="commentsExpanded && commentsHeight ? { height: `${commentsHeight}px` } : null"
                @keydown="onDialogKeydown"
            >
                <div class="flex flex-col xl:flex-row" :class="{ 'h-full min-h-0': commentsExpanded }">
                    <div
                        class="w-full min-w-0 xl:w-[672px] xl:shrink-0"
                        :class="commentsExpanded ? 'min-h-0 flex-1 overflow-y-auto xl:flex-none xl:overflow-visible' : ''"
                    >
                <!-- Tiêu đề -->
                <header class="flex items-start gap-3 p-5 pb-2">
                    <div class="min-w-0 flex-1">
                        <input
                            v-if="canEdit && !loadError"
                            id="task-modal-title"
                            ref="titleInput"
                            v-model="form.title"
                            type="text"
                            maxlength="255"
                            aria-label="Tiêu đề thẻ"
                            :disabled="loading || saving"
                            class="w-full rounded-md border-2 border-transparent bg-transparent px-2 py-1 text-xl font-bold text-[#091E42] outline-none transition hover:bg-white focus:border-[#AA6ADA] focus:bg-white disabled:opacity-70"
                            @keydown.enter="onTitleEnter"
                        />
                        <h2 v-else id="task-modal-title" class="break-words px-2 py-1 text-xl font-bold text-[#091E42]">
                            {{ task.title }}
                        </h2>
                        <p class="px-2 text-sm text-gray-500">
                            trong cột <span class="font-medium text-gray-700">{{ columnName || listName || '...' }}</span>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="shrink-0 rounded-lg p-1.5 text-gray-500 transition hover:bg-black/5 hover:text-[#AA6ADA]"
                        :aria-expanded="commentsExpanded"
                        aria-controls="task-modal-comments"
                        :aria-label="commentsExpanded ? 'Đóng bảng bên' : 'Mở bình luận'"
                        :title="commentsExpanded ? 'Đóng bảng bên' : 'Mở bình luận'"
                        @click="toggleComments"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l3-3h11a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v14z" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="shrink-0 rounded-lg p-1.5 text-gray-500 transition hover:bg-black/5 hover:text-gray-700"
                        aria-label="Đóng"
                        @click="requestClose"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </header>

                <!-- Nội dung -->
                <div class="space-y-5 p-5 pt-3">
                    <p v-if="loadError" role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                        {{ loadError }}
                    </p>

                    <template v-else>
                        <!-- Nhãn và người được giao: đọc từ `task` nên cập nhật ngay khi gán/gỡ. -->
                        <div class="grid gap-5 sm:grid-cols-2">
                            <section>
                                <h3 class="mb-1.5 text-sm font-semibold text-[#091E42]">Nhãn</h3>
                                <div ref="labelsRoot" class="relative">
                                    <ul class="flex flex-wrap items-center gap-1.5">
                                        <li v-for="label in task.labels" :key="label.id" class="max-w-full">
                                            <span
                                                class="block max-w-full truncate rounded px-2.5 py-1 text-xs font-semibold"
                                                :style="{ backgroundColor: label.color, color: readableTextColor(label.color) }"
                                                :title="label.name"
                                            >
                                                {{ label.name }}
                                            </span>
                                        </li>
                                        <li v-if="canEdit">
                                            <button
                                                type="button"
                                                aria-haspopup="true"
                                                :aria-expanded="activePopover === 'labels'"
                                                class="rounded bg-black/5 px-2.5 py-1 text-xs font-medium text-gray-700 transition hover:bg-black/10"
                                                @click="togglePopover('labels')"
                                            >
                                                {{ task.labels.length ? 'Sửa nhãn' : '+ Thêm nhãn' }}
                                            </button>
                                        </li>
                                    </ul>
                                    <p v-if="!task.labels.length && !canEdit" class="text-sm text-gray-500">Chưa có nhãn.</p>
                                    <LabelPopover v-if="activePopover === 'labels'" :task="task" @close="activePopover = null" />
                                </div>
                            </section>

                            <section>
                                <h3 class="mb-1.5 text-sm font-semibold text-[#091E42]">Người được giao</h3>
                                <div ref="assigneesRoot" class="relative">
                                    <ul class="flex flex-wrap items-center gap-2">
                                        <li
                                            v-for="user in task.assignees"
                                            :key="user.id"
                                            class="flex max-w-full items-center gap-1.5 rounded-full bg-white py-0.5 pl-0.5 pr-2.5 text-sm text-[#091E42] shadow-sm"
                                        >
                                            <UserAvatar :user="user" />
                                            <span class="truncate">{{ user.name }}</span>
                                        </li>
                                        <li v-if="canEdit">
                                            <button
                                                type="button"
                                                aria-haspopup="true"
                                                :aria-expanded="activePopover === 'assignees'"
                                                class="rounded bg-black/5 px-2.5 py-1 text-xs font-medium text-gray-700 transition hover:bg-black/10"
                                                @click="togglePopover('assignees')"
                                            >
                                                {{ task.assignees.length ? 'Sửa người' : '+ Giao việc' }}
                                            </button>
                                        </li>
                                    </ul>
                                    <p v-if="!task.assignees.length && !canEdit" class="text-sm text-gray-500">Chưa giao cho ai.</p>
                                    <AssigneePopover v-if="activePopover === 'assignees'" :task="task" @close="activePopover = null" />
                                </div>
                            </section>
                        </div>

                        <section>
                            <h3 class="mb-1.5 text-sm font-semibold text-[#091E42]">Hạn chót</h3>
                            <div v-if="canEdit" class="flex flex-wrap items-center gap-2">
                                <input
                                    v-model="form.due"
                                    type="datetime-local"
                                    aria-label="Hạn chót"
                                    :disabled="loading || saving"
                                    class="rounded-lg border-2 border-transparent bg-white px-2.5 py-1.5 text-sm text-[#091E42] shadow-sm outline-none focus:border-[#AA6ADA] disabled:opacity-60"
                                />
                                <button
                                    v-if="form.due"
                                    type="button"
                                    :disabled="loading || saving"
                                    class="rounded-lg px-2.5 py-1.5 text-sm text-gray-600 transition hover:bg-black/5 disabled:opacity-60"
                                    @click="form.due = ''"
                                >
                                    Bỏ hạn chót
                                </button>
                            </div>
                            <p v-else class="text-sm text-gray-700">{{ dueText }}</p>
                        </section>

                        <section>
                            <h3 class="mb-1.5 text-sm font-semibold text-[#091E42]">Mô tả</h3>
                            <textarea
                                v-if="canEdit"
                                v-model="form.description"
                                rows="6"
                                maxlength="10000"
                                aria-label="Mô tả"
                                :placeholder="loading ? 'Đang tải...' : 'Thêm mô tả chi tiết...'"
                                :disabled="loading || saving"
                                class="w-full rounded-lg border-2 border-transparent bg-white px-3 py-2 text-sm text-[#091E42] shadow-sm outline-none placeholder:text-gray-400 focus:border-[#AA6ADA] disabled:opacity-60"
                                @keydown.ctrl.enter.prevent="save"
                                @keydown.meta.enter.prevent="save"
                            ></textarea>
                            <p v-else-if="loading" class="text-sm text-gray-400">Đang tải...</p>
                            <p v-else class="whitespace-pre-wrap break-words text-sm text-gray-700">
                                {{ form.description || 'Chưa có mô tả.' }}
                            </p>
                        </section>

                        <ChecklistSection
                            v-if="!loading"
                            :task="task"
                            :can-edit="canEdit"
                            @progress-change="syncChecklistProgress"
                        />

                        <AttachmentSection
                            v-if="!loading"
                            :task="task"
                            :can-edit="canEdit"
                            @count-change="syncAttachmentCount"
                        />
                    </template>
                </div>

                <!-- Chân modal: chỉ người có quyền sửa -->
                <footer v-if="canEdit && !loadError" class="border-t border-black/10 p-5 pt-4">
                    <div
                        v-if="confirmDiscard"
                        class="mb-3 flex flex-wrap items-center gap-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900"
                    >
                        <span class="flex-1">Bạn có thay đổi chưa lưu.</span>
                        <button type="button" class="font-semibold underline" @click="emit('close')">Bỏ thay đổi</button>
                        <button type="button" class="font-semibold underline" @click="confirmDiscard = false">Tiếp tục sửa</button>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            :disabled="!dirty || saving || loading"
                            class="rounded-lg bg-[#AA6ADA] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#9857c8] disabled:opacity-50"
                            @click="save"
                        >
                            {{ saving ? 'Đang lưu...' : 'Lưu thay đổi' }}
                        </button>
                        <span v-if="saved && !dirty" role="status" class="text-sm text-green-700">Đã lưu</span>

                        <span class="flex-1"></span>

                        <template v-if="!confirmDelete">
                            <button
                                type="button"
                                :disabled="busy || loading"
                                class="rounded-lg px-3 py-2 text-sm text-gray-700 transition hover:bg-black/5 disabled:opacity-50"
                                @click="duplicate"
                            >
                                Sao chép thẻ
                            </button>
                            <button
                                type="button"
                                :disabled="busy || loading"
                                class="rounded-lg px-3 py-2 text-sm text-gray-700 transition hover:bg-black/5 disabled:opacity-50"
                                @click="archive"
                            >
                                Lưu trữ thẻ
                            </button>
                            <button
                                type="button"
                                :disabled="busy || loading"
                                class="rounded-lg px-3 py-2 text-sm text-red-600 transition hover:bg-red-50 disabled:opacity-50"
                                @click="confirmDelete = true"
                            >
                                Xóa thẻ
                            </button>
                        </template>
                        <template v-else>
                            <span class="text-sm text-[#091E42]">Xóa thẻ này?</span>
                            <button
                                type="button"
                                :disabled="busy"
                                class="rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
                                @click="remove"
                            >
                                {{ busy ? 'Đang xóa...' : 'Xóa' }}
                            </button>
                            <button
                                type="button"
                                class="rounded-lg px-3 py-2 text-sm text-gray-600 transition hover:bg-black/5"
                                @click="confirmDelete = false"
                            >
                                Hủy
                            </button>
                        </template>
                    </div>

                    <p v-if="actionError" role="alert" class="mt-3 text-sm text-red-600">{{ actionError }}</p>
                </footer>
                    </div>

                    <aside
                        v-if="commentsExpanded"
                        id="task-modal-comments"
                        aria-labelledby="task-side-panel-title"
                        class="min-h-0 min-w-0 flex-1 border-t border-black/10 bg-white xl:border-l xl:border-t-0"
                    >
                        <div class="flex h-full min-h-0 flex-col p-5">
                            <header class="flex shrink-0 items-center justify-between border-b border-gray-100 pb-3">
                                <div>
                                    <h2 id="task-side-panel-title" class="text-sm font-bold text-[#091E42]">
                                        {{ activeSideTab === 'comments' ? 'Bình luận' : 'Hoạt động' }}
                                    </h2>
                                    <p class="mt-0.5 text-[11px] text-gray-500">{{ task.title }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span v-if="activeSideTab === 'comments'" class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600">
                                        {{ comments.length }}
                                    </span>
                                    <button
                                        type="button"
                                        aria-label="Đóng bảng bên"
                                        title="Đóng bảng bên"
                                        class="rounded p-1 text-gray-500 transition hover:bg-gray-100 hover:text-gray-800"
                                        @click="toggleComments"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                                        </svg>
                                    </button>
                                </div>
                            </header>

                            <div role="tablist" aria-label="Nội dung thẻ" class="flex shrink-0 border-b border-gray-100">
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="activeSideTab === 'comments'"
                                    aria-controls="task-side-panel-content"
                                    class="border-b-2 px-3 py-2 text-xs font-semibold transition"
                                    :class="activeSideTab === 'comments' ? 'border-[#AA6ADA] text-[#7942a5]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                                    @click="selectSideTab('comments')"
                                >
                                    Bình luận
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="activeSideTab === 'activity'"
                                    aria-controls="task-side-panel-content"
                                    class="border-b-2 px-3 py-2 text-xs font-semibold transition"
                                    :class="activeSideTab === 'activity' ? 'border-[#AA6ADA] text-[#7942a5]' : 'border-transparent text-gray-500 hover:text-gray-800'"
                                    @click="selectSideTab('activity')"
                                >
                                    Hoạt động
                                </button>
                            </div>

                            <div
                                id="task-side-panel-content"
                                role="tabpanel"
                                class="flex min-h-0 flex-1 flex-col"
                            >
                            <template v-if="activeSideTab === 'comments'">
                            <div ref="commentsList" class="min-h-0 flex-1 space-y-4 overflow-y-auto py-4" aria-live="polite">
                                <p v-if="commentsLoading" class="py-8 text-center text-xs text-gray-400">
                                    Đang tải bình luận...
                                </p>
                                <p v-else-if="!commentError && comments.length === 0" class="py-8 text-center text-xs text-gray-400">
                                    Chưa có bình luận nào. Hãy bắt đầu cuộc trò chuyện.
                                </p>
                                <article
                                    v-for="comment in comments"
                                    :key="comment.id"
                                    class="task-comment group relative flex gap-2.5"
                                >
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-purple-100 text-[10px] font-bold text-[#7942a5]">
                                        {{ commentInitials(comment.author) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-baseline gap-x-2">
                                            <span class="text-xs font-semibold text-gray-800">{{ comment.author }}</span>
                                            <time :datetime="comment.createdAt.toISOString()" class="text-[10px] text-gray-400">
                                                {{ formatCommentTime(comment.createdAt) }}
                                            </time>
                                        </div>
                                        <template v-if="editingCommentId === comment.id">
                                            <textarea
                                                v-model="editingCommentText"
                                                rows="3"
                                                maxlength="10000"
                                                aria-label="Sửa nội dung bình luận"
                                                :disabled="commentBusy"
                                                class="mt-1 w-full resize-y rounded-md border border-gray-200 px-2 py-1.5 text-xs leading-5 text-gray-700 outline-none focus:border-[#AA6ADA] disabled:opacity-60"
                                                @keydown.esc.prevent="cancelCommentEdit"
                                                @keydown.ctrl.enter.prevent="saveCommentEdit(comment)"
                                                @keydown.meta.enter.prevent="saveCommentEdit(comment)"
                                            ></textarea>
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    :disabled="!editingCommentText.trim() || editingCommentText.trim() === comment.content || commentBusy"
                                                    class="rounded bg-[#AA6ADA] px-2 py-1 text-[10px] font-semibold text-white hover:bg-[#9857c8] disabled:cursor-not-allowed disabled:opacity-50"
                                                    @click="saveCommentEdit(comment)"
                                                >Lưu</button>
                                                <button
                                                    type="button"
                                                    :disabled="commentBusy"
                                                    class="rounded px-2 py-1 text-[10px] text-gray-600 hover:bg-gray-100 disabled:opacity-50"
                                                    @click="cancelCommentEdit"
                                                >Hủy</button>
                                                <span class="text-[10px] text-gray-400">Ctrl+Enter để lưu · Esc để hủy</span>
                                            </div>
                                        </template>
                                        <p v-else class="mt-1 whitespace-pre-wrap break-words text-xs leading-5 text-gray-700">{{ comment.content }}</p>

                                        <div v-if="editingCommentId !== comment.id" class="mt-1.5 flex items-center gap-3">
                                            <button
                                                type="button"
                                                class="rounded px-1.5 py-0.5 text-[10px] font-medium text-gray-500 hover:bg-gray-100 hover:text-[#AA6ADA]"
                                                @click="replyToComment(comment)"
                                            >Trả lời</button>
                                        </div>
                                    </div>

                                    <div
                                        v-if="canEdit && currentUserId !== null && String(comment.userId) === String(currentUserId)"
                                        class="task-comment-actions absolute right-0 top-0 flex gap-1 rounded bg-white pl-1"
                                    >
                                        <button
                                            v-if="editingCommentId !== comment.id"
                                            type="button"
                                            :disabled="commentBusy"
                                            class="rounded px-1.5 py-0.5 text-[10px] text-gray-500 hover:bg-gray-100 hover:text-gray-900"
                                            @click="editComment(comment)"
                                        >Sửa</button>
                                        <button
                                            v-if="editingCommentId !== comment.id"
                                            type="button"
                                            :disabled="commentBusy"
                                            class="rounded px-1.5 py-0.5 text-[10px] text-gray-500 hover:bg-red-50 hover:text-red-600"
                                            @click="deleteComment(comment)"
                                        >Xóa</button>
                                    </div>
                                </article>
                            </div>

                            <div v-if="canEdit" class="relative shrink-0 border-t border-gray-100 pt-3">
                                <div class="flex items-end gap-2">
                                    <textarea
                                        ref="commentInput"
                                        v-model="commentText"
                                        rows="1"
                                        maxlength="10000"
                                        placeholder="Viết bình luận..."
                                        aria-label="Nội dung bình luận"
                                        :disabled="commentBusy || commentsLoading"
                                        class="max-h-[100px] min-h-10 min-w-0 flex-1 resize-none overflow-y-auto rounded-lg border border-gray-200 px-3 py-2 text-xs leading-5 outline-none focus:border-[#AA6ADA]"
                                        @input="resizeCommentInput"
                                        @keydown="onCommentKeydown"
                                    ></textarea>
                                    <button
                                        type="button"
                                        aria-label="Gửi bình luận"
                                        :disabled="!commentText.trim() || commentBusy || commentsLoading"
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#AA6ADA] text-white transition hover:bg-[#9857c8] disabled:cursor-not-allowed disabled:opacity-40"
                                        @click="sendComment"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" />
                                        </svg>
                                    </button>
                                </div>
                                <p class="mt-1.5 text-[10px] text-gray-400">Enter để gửi · Shift+Enter xuống dòng</p>
                            </div>
                            <p v-else class="border-t border-gray-100 pt-3 text-xs text-gray-500">
                                Bạn chỉ có quyền xem các bình luận.
                            </p>
                            <p v-if="commentError" role="alert" class="mt-2 shrink-0 text-xs text-red-600">
                                {{ commentError }}
                            </p>
                            </template>
                            <ActivityFeed v-else :endpoint="`/tasks/${task.id}/activity`" />
                            </div>
                        </div>
                    </aside>
                </div>

            </div>
        </div>
        <div
            v-if="confirmation"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
            @mousedown.self="resolveConfirmation(false)"
        >
            <div
                ref="confirmationDialog"
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="confirmation-title"
                aria-describedby="confirmation-message"
                tabindex="-1"
                class="w-full max-w-sm rounded-xl bg-white p-5 shadow-2xl outline-none"
                @keydown="onDialogKeydown"
            >
                <h2 id="confirmation-title" class="text-base font-semibold text-[#091E42]">
                    {{ confirmation.title }}
                </h2>
                <p id="confirmation-message" class="mt-2 whitespace-pre-wrap break-words text-sm text-gray-600">
                    {{ confirmation.message }}
                </p>
                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-lg px-3 py-2 text-sm text-gray-600 transition hover:bg-gray-100"
                        @click="resolveConfirmation(false)"
                    >{{ confirmation.cancelText }}</button>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-2 text-sm font-semibold text-white transition disabled:opacity-50"
                        :class="confirmation.destructive ? 'bg-red-600 hover:bg-red-700' : 'bg-[#AA6ADA] hover:bg-[#9857c8]'"
                        @click="resolveConfirmation(true)"
                    >{{ confirmation.confirmText }}</button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.task-comment-actions {
    opacity: 0;
    transition: opacity 150ms ease 2s;
}

.task-comment:hover .task-comment-actions,
.task-comment:focus-within .task-comment-actions {
    opacity: 1;
    transition-delay: 0s;
}

@media (max-width: 639px) {
    .task-comment-actions {
        opacity: 1;
    }
}
</style>
