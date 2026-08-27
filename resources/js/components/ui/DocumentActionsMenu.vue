<template>
    <details ref="menu" class="relative inline-block text-left" @click.stop @toggle="handleToggle">
        <summary
            class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 shadow-sm transition hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500"
            :aria-label="`Actions pour ${label}`"
            title="Plus d'actions"
        >
            <EllipsisVertical class="h-5 w-5" aria-hidden="true" />
        </summary>

        <div class="menu-panel absolute right-0 z-40 mt-2 w-56 overflow-hidden rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl">
            <slot :item-class="itemClass" :close="close" />
            <div v-if="showDuplicate" class="my-1 border-t border-gray-100"></div>
            <button
                v-if="showDuplicate"
                type="button"
                :disabled="duplicating"
                :class="itemClass"
                @click="duplicate"
            >
                <Copy class="h-4 w-4 text-indigo-600" aria-hidden="true" />
                <span>{{ duplicating ? 'Duplication…' : 'Dupliquer' }}</span>
            </button>
        </div>
    </details>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { Copy, EllipsisVertical } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = withDefaults(defineProps<{
    documentType: 'facture' | 'proforma' | 'avoir' | 'bon-commande' | 'bordereau';
    documentId: number;
    label: string;
    showDuplicate?: boolean;
}>(), {
    showDuplicate: true,
});

const emit = defineEmits<{
    duplicated: [document: Record<string, unknown>];
}>();

const menu = ref<HTMLDetailsElement | null>(null);
const duplicating = ref(false);
const menuId = `document-actions-${Math.random().toString(36).slice(2)}`;
const closeEventName = 'document-actions-menu-opened';
const itemClass = 'flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:bg-green-50 disabled:cursor-not-allowed disabled:opacity-50';

const close = () => {
    if (menu.value) menu.value.open = false;
};

const handleToggle = () => {
    if (menu.value?.open) {
        document.dispatchEvent(new CustomEvent(closeEventName, { detail: menuId }));
    }
};

const handleOtherMenuOpened = (event: Event) => {
    if ((event as CustomEvent<string>).detail !== menuId) close();
};

const handleOutsideClick = (event: PointerEvent) => {
    if (menu.value?.open && !menu.value.contains(event.target as Node)) close();
};

const handleEscape = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && menu.value?.open) {
        close();
        menu.value.querySelector<HTMLElement>('summary')?.focus();
    }
};

onMounted(() => {
    document.addEventListener(closeEventName, handleOtherMenuOpened);
    document.addEventListener('pointerdown', handleOutsideClick, true);
    document.addEventListener('keydown', handleEscape);
});

onBeforeUnmount(() => {
    document.removeEventListener(closeEventName, handleOtherMenuOpened);
    document.removeEventListener('pointerdown', handleOutsideClick, true);
    document.removeEventListener('keydown', handleEscape);
});

const duplicate = async () => {
    if (duplicating.value) return;

    duplicating.value = true;
    try {
        const response = await axiosInstance.post(`/api/documents/${props.documentType}/${props.documentId}/dupliquer`);
        emit('duplicated', response.data.document);
        close();
        window.$toast?.success(response.data.message || 'Document dupliqué avec succès.');
    } catch (error: any) {
        window.$toast?.error(error.response?.data?.message || 'La duplication du document a échoué.');
    } finally {
        duplicating.value = false;
    }
};
</script>

<style scoped>
summary::-webkit-details-marker { display: none; }
.menu-panel :deep(button) {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 0.75rem;
    border-radius: 0.5rem;
    padding: 0.5rem 0.75rem;
    text-align: left;
    font-size: 0.875rem;
    font-weight: 500;
    color: rgb(55 65 81);
    transition: background-color 150ms, color 150ms;
}
.menu-panel :deep(button:hover) { background: rgb(249 250 251); color: rgb(21 128 61); }
.menu-panel :deep(svg) { width: 1rem; height: 1rem; flex: none; }
</style>
