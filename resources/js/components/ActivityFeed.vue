<script setup>
import { onMounted, ref } from 'vue';
import { errorMessage } from '@/lib/errors';
import { http } from '@/lib/http';

const props = defineProps({
    endpoint: { type: String, required: true },
});

const activities = ref([]);
const loading = ref(true);
const loadingMore = ref(false);
const error = ref('');
const hasMore = ref(false);
const nextPage = ref(null);

async function loadPage(page, append) {
    if (append) loadingMore.value = true;
    else loading.value = true;
    error.value = '';

    try {
        const separator = props.endpoint.includes('?') ? '&' : '?';
        const data = await http.get(`${props.endpoint}${separator}page=${page}`);
        activities.value = append ? [...activities.value, ...data.activities] : data.activities;
        hasMore.value = data.has_more;
        nextPage.value = data.next_page;
    } catch (requestError) {
        error.value = errorMessage(requestError);
    } finally {
        loading.value = false;
        loadingMore.value = false;
    }
}

function loadMore() {
    if (hasMore.value && nextPage.value && !loadingMore.value) {
        loadPage(nextPage.value, true);
    }
}

function formatTimestamp(timestamp) {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(timestamp));
}

function initials(name) {
    return name.trim().split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase() || '?';
}

onMounted(() => loadPage(1, false));
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <p v-if="error" role="alert" class="m-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ error }}
        </p>

        <div v-if="loading && activities.length === 0" class="flex flex-1 items-center justify-center text-sm text-gray-500">
            Đang tải hoạt động...
        </div>

        <div v-else-if="activities.length === 0 && !error" class="flex flex-1 items-center justify-center px-6 text-center text-sm text-gray-500">
            Chưa có hoạt động nào.
        </div>

        <div v-else-if="activities.length > 0" class="min-h-0 flex-1 overflow-y-auto">
            <ol class="divide-y divide-gray-100">
                <li v-for="activity in activities" :key="activity.id" class="px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-purple-100 text-xs font-bold text-[#7942a5]">
                            {{ initials(activity.actor) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="break-words text-sm text-gray-800">
                                <span class="font-semibold">{{ activity.actor }}</span>
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600">
                                    {{ activity.action_label }}
                                </span>
                            </p>
                            <p class="mt-1 break-words text-xs leading-5 text-gray-600">
                                {{ activity.description }}
                            </p>
                            <p class="mt-1 break-words text-xs text-gray-500">
                                Đối tượng: <span class="font-medium text-gray-700">{{ activity.target }}</span>
                            </p>
                            <time :datetime="activity.timestamp" class="mt-1 block text-[10px] text-gray-400">
                                {{ formatTimestamp(activity.timestamp) }}
                            </time>
                        </div>
                    </div>
                </li>
            </ol>

            <div v-if="hasMore" class="p-4 text-center">
                <button
                    type="button"
                    :disabled="loadingMore"
                    class="rounded-md px-3 py-2 text-xs font-semibold text-[#7942a5] hover:bg-purple-50 disabled:opacity-50"
                    @click="loadMore"
                >
                    {{ loadingMore ? 'Đang tải...' : 'Tải hoạt động cũ hơn' }}
                </button>
            </div>
        </div>
    </div>
</template>
