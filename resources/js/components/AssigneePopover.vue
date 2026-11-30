<script setup>
import { computed, inject, ref } from 'vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { fold } from '@/lib/text';

// Bảng chọn NGƯỜI ĐƯỢC GIAO của một thẻ (mở từ TaskModal, chỉ cho người sửa được). Danh sách `members` do server
// quyết định (thành viên workspace xem được bảng), nên không thể giao cho người ngoài; server vẫn kiểm tra lại.
// Có ô tìm theo tên (bỏ dấu: "duc" khớp "Đức"). Bấm một người để giao/bỏ giao.
const props = defineProps({
    task: { type: Object, required: true },
});
const emit = defineEmits(['close']);

const { members, attachAssignee, detachAssignee } = inject('boardAssignees');

const search = ref('');
const error = ref('');
const pending = ref([]); // id người đang chờ server, khóa bấm lặp

const isOn = (user) => props.task.assignees.some((item) => item.id === user.id);

const shown = computed(() => {
    const keyword = fold(search.value.trim());
    return keyword === '' ? members.value : members.value.filter((user) => fold(user.name).includes(keyword));
});

async function toggle(user) {
    if (pending.value.includes(user.id)) return;

    pending.value = [...pending.value, user.id];
    error.value = '';
    const failure = isOn(user) ? await detachAssignee(props.task, user) : await attachAssignee(props.task, user);
    pending.value = pending.value.filter((id) => id !== user.id);

    if (failure) error.value = failure;
}
</script>

<template>
    <div
        role="group"
        aria-label="Chọn người được giao"
        class="absolute left-0 top-full z-20 mt-2 w-72 rounded-xl bg-white p-3 text-sm shadow-xl ring-1 ring-black/10"
    >
        <div class="mb-2 flex items-center justify-between">
            <h4 class="font-semibold text-[#091E42]">Giao việc</h4>
            <button
                type="button"
                class="rounded p-1 text-gray-500 transition hover:bg-black/5 hover:text-gray-700"
                aria-label="Đóng bảng chọn người"
                @click="emit('close')"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <input
            v-model="search"
            type="text"
            placeholder="Tìm thành viên..."
            aria-label="Tìm thành viên"
            class="mb-2 w-full rounded-md border-2 border-gray-200 px-2.5 py-1.5 text-[#091E42] outline-none placeholder:text-gray-400 focus:border-[#AA6ADA]"
        />

        <ul v-if="shown.length" class="max-h-56 space-y-0.5 overflow-y-auto [scrollbar-width:thin]">
            <li v-for="user in shown" :key="user.id">
                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left transition hover:bg-gray-100 disabled:opacity-60"
                    :aria-pressed="isOn(user)"
                    :disabled="pending.includes(user.id)"
                    @click="toggle(user)"
                >
                    <UserAvatar :user="user" />
                    <span class="min-w-0 flex-1 truncate text-[#091E42]">{{ user.name }}</span>
                    <svg
                        v-if="isOn(user)"
                        class="h-4 w-4 shrink-0 text-[#AA6ADA]"
                        fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"
                        aria-label="Đã giao"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </button>
            </li>
        </ul>
        <p v-else-if="members.length" class="px-1 py-2 text-gray-500">Không tìm thấy thành viên nào.</p>
        <p v-else class="px-1 py-2 text-gray-500">Chưa có thành viên nào để giao việc.</p>

        <p v-if="error" role="alert" class="mt-2 text-xs text-red-600">{{ error }}</p>
    </div>
</template>
