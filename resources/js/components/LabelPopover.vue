<script setup>
import { computed, inject, nextTick, reactive, ref } from 'vue';
import { readableTextColor } from '@/lib/colors';

// Bảng chọn NHÃN của một thẻ (mở từ TaskModal, chỉ cho người sửa được). Hai chế độ:
//   list : danh sách nhãn của bảng - bấm để gán/gỡ nhãn cho thẻ, bút chì để sửa, "Tạo nhãn mới"
//   form : tạo nhãn mới hoặc sửa/xóa nhãn đang chọn (tên + màu trong bảng màu của server)
// Đóng bằng nút X, Esc hoặc bấm ra ngoài (TaskModal lo hai cách sau).
const props = defineProps({
    task: { type: Object, required: true },
});
const emit = defineEmits(['close']);

const { labels, colors, createLabel, updateLabel, deleteLabel, attachLabel, detachLabel } = inject('boardLabels');

const mode = ref('list');
const editing = ref(null); // nhãn đang sửa; null = đang tạo mới
const form = reactive({ name: '', color: '' });
const error = ref('');
const saving = ref(false);
const confirmDelete = ref(false);
const pending = ref([]); // id nhãn đang chờ server (gán/gỡ), khóa bấm lặp
const nameInput = ref(null);

const isOn = (label) => props.task.labels.some((item) => item.id === label.id);

// Bảng màu + (khi sửa) màu hiện tại của nhãn nếu nó không nằm trong bảng màu.
const swatches = computed(() => {
    const list = [...colors.value];
    if (editing.value && !list.some((item) => item.value === editing.value.color)) {
        list.push({ value: editing.value.color, name: 'Màu hiện tại' });
    }
    return list;
});

async function toggle(label) {
    if (pending.value.includes(label.id)) return;

    pending.value = [...pending.value, label.id];
    error.value = '';
    const failure = isOn(label) ? await detachLabel(props.task, label) : await attachLabel(props.task, label);
    pending.value = pending.value.filter((id) => id !== label.id);

    if (failure) error.value = failure;
}

async function openForm(label = null) {
    editing.value = label;
    form.name = label?.name ?? '';
    form.color = label?.color ?? colors.value[0]?.value ?? '';
    confirmDelete.value = false;
    error.value = '';
    mode.value = 'form';
    await nextTick();
    nameInput.value?.focus();
}

function backToList() {
    mode.value = 'list';
    editing.value = null;
    confirmDelete.value = false;
    error.value = '';
}

async function submit() {
    if (saving.value) return;

    const name = form.name.trim();
    if (name === '') {
        error.value = 'Vui lòng nhập tên nhãn.';
        nameInput.value?.focus();
        return;
    }
    if (form.color === '') {
        error.value = 'Vui lòng chọn màu cho nhãn.';
        return;
    }

    saving.value = true;
    error.value = '';
    const failure = editing.value
        ? await updateLabel(editing.value, { name, color: form.color })
        : await createLabel(name, form.color);
    saving.value = false;

    if (failure) {
        error.value = failure;
        return;
    }

    backToList();
}

async function remove() {
    if (saving.value || !editing.value) return;

    saving.value = true;
    error.value = '';
    const failure = await deleteLabel(editing.value);
    saving.value = false;

    if (failure) {
        confirmDelete.value = false;
        error.value = failure;
        return;
    }

    backToList();
}
</script>

<template>
    <div
        role="group"
        aria-label="Chọn nhãn"
        class="absolute left-0 top-full z-20 mt-2 w-72 rounded-xl bg-white p-3 text-sm shadow-xl ring-1 ring-black/10"
    >
        <div class="mb-2 flex items-center justify-between">
            <h4 class="font-semibold text-[#091E42]">
                {{ mode === 'list' ? 'Nhãn' : editing ? 'Sửa nhãn' : 'Tạo nhãn mới' }}
            </h4>
            <button
                type="button"
                class="rounded p-1 text-gray-500 transition hover:bg-black/5 hover:text-gray-700"
                aria-label="Đóng bảng chọn nhãn"
                @click="emit('close')"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Danh sách nhãn của bảng -->
        <template v-if="mode === 'list'">
            <ul v-if="labels.length" class="max-h-56 space-y-1 overflow-y-auto [scrollbar-width:thin]">
                <li v-for="label in labels" :key="label.id" class="flex items-center gap-1">
                    <button
                        type="button"
                        class="flex min-w-0 flex-1 items-center gap-2 rounded-md px-2 py-1.5 text-left transition hover:bg-gray-100 disabled:opacity-60"
                        :aria-pressed="isOn(label)"
                        :disabled="pending.includes(label.id)"
                        @click="toggle(label)"
                    >
                        <span
                            class="min-w-0 flex-1 truncate rounded px-2 py-1 text-xs font-semibold"
                            :style="{ backgroundColor: label.color, color: readableTextColor(label.color) }"
                        >
                            {{ label.name }}
                        </span>
                        <svg
                            v-if="isOn(label)"
                            class="h-4 w-4 shrink-0 text-[#AA6ADA]"
                            fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"
                            aria-label="Đã gán"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="shrink-0 rounded p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700"
                        :aria-label="`Sửa nhãn ${label.name}`"
                        @click="openForm(label)"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.768-6.768a2 2 0 112.828 2.828L11.828 15.83a2 2 0 01-.89.514L7 17l.656-3.938A2 2 0 018.17 12.17L9 13z" />
                        </svg>
                    </button>
                </li>
            </ul>
            <p v-else class="px-1 py-2 text-gray-500">Bảng chưa có nhãn nào.</p>

            <button
                type="button"
                class="mt-2 w-full rounded-md bg-gray-100 px-3 py-1.5 text-left text-gray-700 transition hover:bg-gray-200"
                @click="openForm()"
            >
                Tạo nhãn mới
            </button>
        </template>

        <!-- Tạo / sửa nhãn -->
        <form v-else novalidate @submit.prevent="submit">
            <label class="mb-1 block text-xs font-semibold text-gray-600" for="label-name">Tên nhãn</label>
            <input
                id="label-name"
                ref="nameInput"
                v-model="form.name"
                type="text"
                maxlength="50"
                :disabled="saving"
                class="w-full rounded-md border-2 border-gray-200 px-2.5 py-1.5 text-[#091E42] outline-none focus:border-[#AA6ADA] disabled:opacity-60"
            />

            <p class="mb-1 mt-3 text-xs font-semibold text-gray-600">Màu</p>
            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="swatch in swatches"
                    :key="swatch.value"
                    type="button"
                    class="h-7 w-9 rounded transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#AA6ADA]"
                    :class="form.color === swatch.value ? 'ring-2 ring-[#091E42] ring-offset-1' : 'hover:opacity-80'"
                    :style="{ backgroundColor: swatch.value }"
                    :aria-label="swatch.name"
                    :aria-pressed="form.color === swatch.value"
                    :disabled="saving"
                    @click="form.color = swatch.value"
                ></button>
            </div>

            <p
                v-if="form.name.trim()"
                class="mt-3 truncate rounded px-2 py-1 text-xs font-semibold"
                :style="{ backgroundColor: form.color, color: readableTextColor(form.color) }"
            >
                {{ form.name.trim() }}
            </p>

            <p v-if="error" role="alert" class="mt-2 text-xs text-red-600">{{ error }}</p>

            <div v-if="confirmDelete" class="mt-3 rounded-md bg-red-50 p-2 text-red-800">
                <p>Xóa nhãn này khỏi bảng và mọi thẻ đang dùng?</p>
                <div class="mt-2 flex gap-2">
                    <button
                        type="button"
                        :disabled="saving"
                        class="rounded bg-red-600 px-3 py-1 font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
                        @click="remove"
                    >
                        {{ saving ? 'Đang xóa...' : 'Xóa' }}
                    </button>
                    <button type="button" class="rounded px-3 py-1 text-gray-600 hover:bg-white" @click="confirmDelete = false">
                        Hủy
                    </button>
                </div>
            </div>

            <div v-else class="mt-3 flex items-center gap-2">
                <button
                    type="submit"
                    :disabled="saving"
                    class="rounded-md bg-[#AA6ADA] px-3 py-1.5 font-semibold text-white transition hover:bg-[#9857c8] disabled:opacity-60"
                >
                    {{ saving ? 'Đang lưu...' : editing ? 'Lưu' : 'Tạo nhãn' }}
                </button>
                <button type="button" class="rounded-md px-3 py-1.5 text-gray-600 transition hover:bg-gray-100" @click="backToList">
                    Quay lại
                </button>
                <span class="flex-1"></span>
                <button
                    v-if="editing"
                    type="button"
                    class="rounded-md px-2 py-1.5 text-red-600 transition hover:bg-red-50"
                    @click="confirmDelete = true"
                >
                    Xóa nhãn
                </button>
            </div>
        </form>

        <p v-if="mode === 'list' && error" role="alert" class="mt-2 text-xs text-red-600">{{ error }}</p>
    </div>
</template>
