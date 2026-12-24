<script setup>
import { inject, onMounted, reactive, ref } from 'vue';
import { errorMessage } from '@/lib/errors';
import { http } from '@/lib/http';

const props = defineProps({
    task: { type: Object, required: true },
    canEdit: { type: Boolean, default: false },
});
const emit = defineEmits(['progress-change']);
const confirmAction = inject('confirmAction');

const checklists = ref([]);
const newChecklistTitle = ref('');
const newItemContent = reactive({});
const editingChecklistId = ref(null);
const editingChecklistTitle = ref('');
const editingItemId = ref(null);
const editingItemContent = ref('');
const loading = ref(true);
const busy = ref(false);
const error = ref('');

function emitProgress() {
    const items = checklists.value.flatMap((checklist) => checklist.items);

    emit('progress-change', {
        checklists_count: checklists.value.length,
        checklist_items_count: items.length,
        completed_checklist_items_count: items.filter((item) => item.is_completed).length,
    });
}

function completedCount(checklist) {
    return checklist.items.filter((item) => item.is_completed).length;
}

function progressPercent(checklist) {
    return checklist.items.length === 0
        ? 0
        : Math.round((completedCount(checklist) / checklist.items.length) * 100);
}

async function loadChecklists() {
    loading.value = true;
    error.value = '';
    try {
        const data = await http.get(`/tasks/${props.task.id}/checklists`);
        checklists.value = data.checklists;
        emitProgress();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        loading.value = false;
    }
}

async function createChecklist() {
    const title = newChecklistTitle.value.trim();
    if (!props.canEdit || !title || busy.value) return;

    busy.value = true;
    error.value = '';
    try {
        const data = await http.post(`/tasks/${props.task.id}/checklists`, { title });
        checklists.value.push(data.checklist);
        newChecklistTitle.value = '';
        emitProgress();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

function startRenameChecklist(checklist) {
    editingChecklistId.value = checklist.id;
    editingChecklistTitle.value = checklist.title;
}

function cancelRenameChecklist() {
    editingChecklistId.value = null;
    editingChecklistTitle.value = '';
}

async function renameChecklist(checklist) {
    const title = editingChecklistTitle.value.trim();
    if (!title || title === checklist.title || busy.value) return;

    busy.value = true;
    error.value = '';
    try {
        const data = await http.put(`/checklists/${checklist.id}`, { title });
        const index = checklists.value.findIndex((item) => item.id === checklist.id);
        if (index !== -1) checklists.value[index] = data.checklist;
        cancelRenameChecklist();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

async function deleteChecklist(checklist) {
    if (busy.value) return;

    const confirmed = await confirmAction({
        title: 'Xóa danh sách kiểm tra?',
        message: `Danh sách "${checklist.title}" và tất cả mục bên trong sẽ bị xóa vĩnh viễn.`,
        confirmText: 'Xóa danh sách',
    });
    if (!confirmed) return;

    busy.value = true;
    error.value = '';
    try {
        await http.delete(`/checklists/${checklist.id}`);
        checklists.value = checklists.value.filter((item) => item.id !== checklist.id);
        emitProgress();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

async function createItem(checklist) {
    const content = (newItemContent[checklist.id] ?? '').trim();
    if (!props.canEdit || !content || busy.value) return;

    busy.value = true;
    error.value = '';
    try {
        const data = await http.post(`/checklists/${checklist.id}/items`, { content });
        checklist.items.push(data.item);
        newItemContent[checklist.id] = '';
        emitProgress();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

async function setItemCompleted(item, isCompleted) {
    if (busy.value) return;

    busy.value = true;
    error.value = '';
    try {
        const data = await http.put(`/checklist-items/${item.id}`, { is_completed: isCompleted });
        Object.assign(item, data.item);
        emitProgress();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

function startEditItem(item) {
    editingItemId.value = item.id;
    editingItemContent.value = item.content;
}

function cancelEditItem() {
    editingItemId.value = null;
    editingItemContent.value = '';
}

async function saveItem(item) {
    const content = editingItemContent.value.trim();
    if (!content || content === item.content || busy.value) return;

    busy.value = true;
    error.value = '';
    try {
        const data = await http.put(`/checklist-items/${item.id}`, { content });
        Object.assign(item, data.item);
        cancelEditItem();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

async function deleteItem(item) {
    if (busy.value) return;

    const confirmed = await confirmAction({
        title: 'Xóa nhiệm vụ?',
        message: `Nhiệm vụ "${item.content}" sẽ bị xóa vĩnh viễn.`,
        confirmText: 'Xóa nhiệm vụ',
    });
    if (!confirmed) return;

    busy.value = true;
    error.value = '';
    try {

        await http.delete(`/checklist-items/${item.id}`);
        for (const checklist of checklists.value) {
            checklist.items = checklist.items.filter((current) => current.id !== item.id);
        }
        emitProgress();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

onMounted(loadChecklists);
</script>

<template>
    <section class="space-y-3">
        <header class="flex items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-[#091E42]">Danh sách kiểm tra</h3>
            <span v-if="!loading && !error" class="text-xs text-gray-500">
                {{ checklists.length }} danh sách
            </span>
        </header>

        <p v-if="loading" class="text-sm text-gray-400">Đang tải danh sách kiểm tra...</p>
        <p v-if="error" role="alert" class="rounded-md bg-red-50 px-3 py-2 text-xs text-red-700">{{ error }}</p>
        <p v-if="!loading && !error && checklists.length === 0" class="text-sm text-gray-500">
            Chưa có danh sách kiểm tra.
        </p>

        <div v-for="checklist in checklists" :key="checklist.id" class="rounded-lg bg-white p-3 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <form
                    v-if="editingChecklistId === checklist.id"
                    class="flex min-w-0 flex-1 items-center gap-2"
                    @submit.prevent="renameChecklist(checklist)"
                >
                    <input
                        v-model="editingChecklistTitle"
                        type="text"
                        maxlength="150"
                        aria-label="Tên danh sách kiểm tra"
                        :disabled="busy"
                        class="min-w-0 flex-1 rounded border border-gray-200 px-2 py-1 text-sm outline-none focus:border-[#AA6ADA]"
                    />
                    <button type="submit" :disabled="busy || !editingChecklistTitle.trim()" class="text-xs font-semibold text-[#7942a5] disabled:opacity-50">
                        Lưu
                    </button>
                    <button type="button" :disabled="busy" class="text-xs text-gray-500" @click="cancelRenameChecklist">
                        Hủy
                    </button>
                </form>
                <h4 v-else class="min-w-0 flex-1 break-words text-sm font-semibold text-gray-800">
                    {{ checklist.title }}
                </h4>

                <div v-if="canEdit && editingChecklistId !== checklist.id" class="flex shrink-0 gap-2">
                    <button type="button" :disabled="busy" class="text-xs text-gray-500 hover:text-[#7942a5]" @click="startRenameChecklist(checklist)">
                        Đổi tên
                    </button>
                    <button type="button" :disabled="busy" class="text-xs text-red-500 hover:text-red-700" @click="deleteChecklist(checklist)">
                        Xóa
                    </button>
                </div>
            </div>

            <div class="mt-2 flex items-center gap-2">
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100">
                    <div class="h-full rounded-full bg-green-500 transition-[width]" :style="{ width: `${progressPercent(checklist)}%` }"></div>
                </div>
                <span class="shrink-0 text-[11px] text-gray-500">
                    {{ completedCount(checklist) }}/{{ checklist.items.length }}
                </span>
            </div>

            <ul v-if="checklist.items.length" class="mt-2 space-y-1">
                <li v-for="item in checklist.items" :key="item.id" class="flex items-start gap-2 rounded px-1 py-1 hover:bg-gray-50">
                    <input
                        type="checkbox"
                        :checked="item.is_completed"
                        :disabled="!canEdit || busy"
                        :aria-label="`Hoàn thành: ${item.content}`"
                        class="mt-0.5 accent-[#AA6ADA] disabled:opacity-70"
                        @change="setItemCompleted(item, $event.target.checked)"
                    />
                    <input
                        v-if="editingItemId === item.id"
                        v-model="editingItemContent"
                        type="text"
                        maxlength="255"
                        aria-label="Nội dung mục kiểm tra"
                        :disabled="busy"
                        class="min-w-0 flex-1 rounded border border-gray-200 px-2 py-0.5 text-xs outline-none focus:border-[#AA6ADA]"
                        @keydown.enter.prevent="saveItem(item)"
                        @keydown.esc.prevent="cancelEditItem"
                    />
                    <span v-else class="min-w-0 flex-1 break-words text-xs" :class="item.is_completed ? 'text-gray-400 line-through' : 'text-gray-700'">
                        {{ item.content }}
                    </span>

                    <div v-if="canEdit && editingItemId !== item.id" class="flex shrink-0 gap-2">
                        <button type="button" :disabled="busy" class="text-[11px] text-gray-500 hover:text-[#7942a5]" @click="startEditItem(item)">
                            Sửa
                        </button>
                        <button type="button" :disabled="busy" class="text-[11px] text-red-500 hover:text-red-700" @click="deleteItem(item)">
                            Xóa
                        </button>
                    </div>
                    <div v-else-if="editingItemId === item.id" class="flex shrink-0 gap-2">
                        <button
                            type="button"
                            :disabled="busy || !editingItemContent.trim() || editingItemContent.trim() === item.content"
                            class="text-[11px] font-semibold text-[#7942a5] disabled:opacity-50"
                            @click="saveItem(item)"
                        >Lưu</button>
                        <button type="button" :disabled="busy" class="text-[11px] text-gray-500" @click="cancelEditItem">Hủy</button>
                    </div>
                </li>
            </ul>

            <p v-else class="mt-2 text-xs text-gray-400">Danh sách này chưa có mục nào.</p>

            <form v-if="canEdit" class="mt-2 flex gap-2" @submit.prevent="createItem(checklist)">
                <input
                    v-model="newItemContent[checklist.id]"
                    type="text"
                    maxlength="255"
                    placeholder="Thêm mục..."
                    :disabled="busy"
                    class="min-w-0 flex-1 rounded border border-transparent bg-gray-50 px-2 py-1.5 text-xs outline-none focus:border-[#AA6ADA]"
                />
                <button
                    type="submit"
                    :disabled="busy || !newItemContent[checklist.id]?.trim()"
                    class="rounded px-2 text-xs font-semibold text-[#7942a5] hover:bg-purple-50 disabled:opacity-50"
                >Thêm</button>
            </form>
        </div>

        <form v-if="canEdit" class="flex gap-2" @submit.prevent="createChecklist">
            <input
                v-model="newChecklistTitle"
                type="text"
                maxlength="150"
                placeholder="Tên danh sách mới..."
                :disabled="busy"
                class="min-w-0 flex-1 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-[#AA6ADA]"
            />
            <button
                type="submit"
                :disabled="busy || !newChecklistTitle.trim()"
                class="rounded-lg bg-[#AA6ADA] px-3 py-2 text-xs font-semibold text-white hover:bg-[#9857c8] disabled:opacity-50"
            >Thêm checklist</button>
        </form>
    </section>
</template>
