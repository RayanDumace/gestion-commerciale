<script setup lang="ts">
import { computed } from 'vue';

interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

const props = defineProps<{
    pagination: PaginationMeta | null;
    label?: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    change: [page: number];
}>();

const pagesVisibles = computed(() => {
    const meta = props.pagination;

    if (!meta || meta.last_page <= 7) {
        return meta ? Array.from({ length: meta.last_page }, (_, index) => index + 1) : [];
    }

    const debut = Math.max(1, Math.min(meta.current_page - 2, meta.last_page - 4));

    return Array.from({ length: 5 }, (_, index) => debut + index);
});

const resume = computed(() => {
    const meta = props.pagination;

    if (!meta || !meta.total) {
        return 'Aucun résultat';
    }

    return `${meta.from ?? 0}–${meta.to ?? 0} sur ${meta.total} ${props.label ?? 'élément(s)'}`;
});

const allerA = (page: number): void => {
    const meta = props.pagination;

    if (!meta || props.disabled || page < 1 || page > meta.last_page || page === meta.current_page) {
        return;
    }

    emit('change', page);
};
</script>

<template>
    <div
        v-if="pagination"
        class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="text-xs text-slate-500">{{ resume }}</p>

        <nav v-if="pagination.total > 0" class="flex items-center gap-1" aria-label="Pagination">
            <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="disabled || pagination.current_page <= 1"
                aria-label="Page précédente"
                @click="allerA(pagination.current_page - 1)"
            >
                ‹
            </button>
            <button
                v-for="page in pagesVisibles"
                :key="page"
                type="button"
                class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition"
                :class="
                    page === pagination.current_page
                        ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/20'
                        : 'border border-slate-200 bg-white text-slate-500 hover:border-indigo-300 hover:text-indigo-600'
                "
                :aria-current="page === pagination.current_page ? 'page' : undefined"
                @click="allerA(page)"
            >
                {{ page }}
            </button>
            <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="disabled || pagination.current_page >= pagination.last_page"
                aria-label="Page suivante"
                @click="allerA(pagination.current_page + 1)"
            >
                ›
            </button>
        </nav>
    </div>
</template>
