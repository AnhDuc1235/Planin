<script setup>
import { ref } from 'vue';
import ActivityFeed from '@/components/ActivityFeed.vue';

const props = defineProps({
    boardId: { type: [Number, String], required: true },
});

const open = ref(false);
</script>

<template>
    <Teleport to="body">
        <button
            type="button"
            class="fixed bottom-5 right-5 z-30 flex items-center gap-2 rounded-full bg-[#091E42] px-4 py-3 text-sm font-semibold text-white shadow-lg transition hover:bg-[#172b4d]"
            :aria-expanded="open"
            aria-controls="board-activity-panel"
            @click="open = true"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Hoạt động
        </button>

        <div v-if="open" class="fixed inset-0 z-40 bg-black/30" @click.self="open = false" @keydown.esc="open = false">
            <aside
                id="board-activity-panel"
                role="dialog"
                aria-modal="true"
                aria-labelledby="board-activity-title"
                class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl"
            >
                <header class="flex shrink-0 items-center justify-between border-b border-gray-100 px-5 py-4">
                    <h2 id="board-activity-title" class="text-base font-bold text-[#091E42]">Hoạt động của bảng</h2>
                    <button
                        type="button"
                        aria-label="Đóng hoạt động"
                        class="rounded p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-gray-800"
                        @click="open = false"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </header>
                <ActivityFeed :endpoint="`/boards/${props.boardId}/activity`" />
            </aside>
        </div>
    </Teleport>
</template>
