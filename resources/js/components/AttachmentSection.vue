<script setup>
import { inject, onMounted, ref } from 'vue';
import { errorMessage } from '@/lib/errors';
import { http } from '@/lib/http';

const props = defineProps({
    task: { type: Object, required: true },
    canEdit: { type: Boolean, default: false },
});
const emit = defineEmits(['count-change']);
const confirmAction = inject('confirmAction');

const attachments = ref([]);
const loading = ref(true);
const busy = ref(false);
const error = ref('');

function emitCount() {
    emit('count-change', attachments.value.length);
}

function formatFileSize(sizeKb) {
    if (sizeKb === null || sizeKb === undefined) return '';
    if (sizeKb < 1024) return `${sizeKb} KB`;

    return `${(sizeKb / 1024).toFixed(1)} MB`;
}

async function loadAttachments() {
    error.value = '';
    try {
        const data = await http.get(`/tasks/${props.task.id}/attachments`);
        attachments.value = data.attachments;
        emitCount();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        loading.value = false;
    }
}

async function uploadFile(event) {
    const file = event.target.files?.[0];
    if (!props.canEdit || !file || busy.value) return;

    busy.value = true;
    error.value = '';
    try {
        const body = new FormData();
        body.append('file', file);
        const data = await http.post(`/tasks/${props.task.id}/attachments`, body);
        attachments.value.unshift(data.attachment);
        emitCount();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        event.target.value = '';
        busy.value = false;
    }
}

async function deleteAttachment(attachment) {
    if (busy.value) return;

    const confirmed = await confirmAction({
        title: 'Xóa tệp đính kèm?',
        message: `Tệp "${attachment.file_name}" sẽ bị xóa vĩnh viễn.`,
        confirmText: 'Xóa tệp',
    });
    if (!confirmed) return;

    busy.value = true;
    error.value = '';
    try {
        await http.delete(`/attachments/${attachment.id}`);
        attachments.value = attachments.value.filter((item) => item.id !== attachment.id);
        emitCount();
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        busy.value = false;
    }
}

onMounted(loadAttachments);
</script>

<template>
    <section class="space-y-3">
        <header class="flex items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-[#091E42]">Tệp đính kèm</h3>
            <span v-if="!loading && !error" class="text-xs text-gray-500">
                {{ attachments.length }} tệp
            </span>
        </header>

        <p v-if="loading" class="text-sm text-gray-400">Đang tải tệp đính kèm...</p>
        <p v-if="error" role="alert" class="rounded-md bg-red-50 px-3 py-2 text-xs text-red-700">{{ error }}</p>
        <p v-if="!loading && !error && attachments.length === 0" class="text-sm text-gray-500">
            Chưa có tệp đính kèm.
        </p>

        <ul v-if="attachments.length" class="space-y-1">
            <li
                v-for="attachment in attachments"
                :key="attachment.id"
                class="flex items-center gap-2 rounded-lg bg-white px-3 py-2 shadow-sm"
            >
                <svg class="h-4 w-4 shrink-0 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                </svg>
                <div class="min-w-0 flex-1">
                    <a
                        :href="attachment.download_url"
                        :download="attachment.file_name"
                        class="block break-all text-xs font-medium text-[#7942a5] hover:underline"
                    >{{ attachment.file_name }}</a>
                    <p class="mt-0.5 text-[11px] text-gray-500">
                        {{ formatFileSize(attachment.file_size) }}<span v-if="attachment.user?.name"> · {{ attachment.user.name }}</span>
                    </p>
                </div>
                <button
                    v-if="canEdit"
                    type="button"
                    :disabled="busy"
                    class="shrink-0 rounded px-2 py-1 text-xs text-red-600 hover:bg-red-50 disabled:opacity-50"
                    :aria-label="`Xóa ${attachment.file_name}`"
                    @click="deleteAttachment(attachment)"
                >Xóa</button>
            </li>
        </ul>

        <label v-if="canEdit" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-[#7942a5] hover:border-[#AA6ADA]">
            <input
                type="file"
                accept=".csv,.doc,.docx,.gif,.jpeg,.jpg,.pdf,.png,.ppt,.pptx,.txt,.webp,.xls,.xlsx,.zip"
                :disabled="busy || loading"
                class="sr-only"
                @change="uploadFile"
            />
            {{ busy ? 'Đang xử lý...' : 'Thêm tệp (tối đa 10 MB)' }}
        </label>
    </section>
</template>
