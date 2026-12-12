<template>
    <Teleport to="body">
        <Transition name="confirm-dialog">
            <div
                v-if="open"
                ref="dialog"
                class="fixed inset-0 z-[10001] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
                role="alertdialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                :aria-describedby="message ? descriptionId : undefined"
                tabindex="-1"
                @click.self="emit('cancel')"
                @keydown.esc="emit('cancel')"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                    <div class="p-5 sm:p-6">
                        <div class="flex items-start gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1" :class="theme.iconClass">
                                <component :is="theme.icon" class="h-5 w-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 :id="titleId" class="text-base leading-snug font-bold text-gray-900 sm:text-lg">{{ title }}</h3>
                                <p v-if="message" :id="descriptionId" class="mt-1 text-sm whitespace-pre-line text-gray-500">{{ message }}</p>
                            </div>
                            <button
                                type="button"
                                class="-mt-1 -mr-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                aria-label="Fermer"
                                @click="emit('cancel')"
                            >
                                <X class="h-5 w-5" aria-hidden="true" />
                            </button>
                        </div>

                        <ul
                            v-if="details.length"
                            class="mt-4 max-h-40 space-y-1 overflow-y-auto rounded-xl border border-gray-200 bg-slate-50 px-3 py-2"
                        >
                            <li v-for="(detail, index) in details" :key="index" class="text-xs leading-relaxed text-gray-600">
                                {{ detail }}
                            </li>
                        </ul>

                        <div
                            v-if="hint"
                            class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-amber-200"
                        >
                            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>{{ hint }}</span>
                        </div>
                    </div>

                    <footer class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3.5">
                        <button
                            v-if="!hideCancel"
                            type="button"
                            class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                            @click="emit('cancel')"
                        >
                            {{ cancelLabel }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-bold text-white shadow-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                            :class="theme.buttonClass"
                            @click="emit('confirm')"
                        >
                            <component :is="theme.confirmIcon" class="h-4 w-4" aria-hidden="true" />
                            {{ confirmLabel }}
                        </button>
                    </footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup lang="ts">
import { AlertTriangle, CheckCircle2, Info, Trash2, X, type LucideIcon } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

type ConfirmationType = 'danger' | 'warning' | 'info' | 'success';

type ConfirmationTheme = {
    icon: LucideIcon;
    confirmIcon: LucideIcon;
    iconClass: string;
    buttonClass: string;
};

const props = withDefaults(
    defineProps<{
        open: boolean;
        type?: ConfirmationType;
        title: string;
        message?: string;
        details?: string[];
        hint?: string;
        confirmLabel?: string;
        cancelLabel?: string;
        hideCancel?: boolean;
    }>(),
    {
        type: 'warning',
        message: '',
        details: () => [],
        hint: '',
        confirmLabel: 'Confirmer',
        cancelLabel: 'Annuler',
        hideCancel: false,
    },
);

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();

const themes: Record<ConfirmationType, ConfirmationTheme> = {
    danger: {
        icon: Trash2,
        confirmIcon: Trash2,
        iconClass: 'bg-rose-100 text-rose-600 ring-rose-200',
        buttonClass: 'bg-rose-600 hover:bg-rose-700 focus-visible:ring-rose-500',
    },
    warning: {
        icon: AlertTriangle,
        confirmIcon: CheckCircle2,
        iconClass: 'bg-amber-100 text-amber-600 ring-amber-200',
        buttonClass: 'bg-amber-600 hover:bg-amber-700 focus-visible:ring-amber-500',
    },
    info: {
        icon: Info,
        confirmIcon: CheckCircle2,
        iconClass: 'bg-indigo-100 text-indigo-600 ring-indigo-200',
        buttonClass: 'bg-indigo-600 hover:bg-indigo-700 focus-visible:ring-indigo-500',
    },
    success: {
        icon: CheckCircle2,
        confirmIcon: CheckCircle2,
        iconClass: 'bg-emerald-100 text-emerald-600 ring-emerald-200',
        buttonClass: 'bg-emerald-600 hover:bg-emerald-700 focus-visible:ring-emerald-500',
    },
};

const uid = Math.random().toString(36).slice(2);
const titleId = computed(() => `confirm-dialog-title-${uid}`);
const descriptionId = computed(() => `confirm-dialog-description-${uid}`);
const theme = computed(() => themes[props.type] || themes.warning);
const dialog = ref<HTMLElement | null>(null);

watch(
    () => props.open,
    async (open) => {
        if (!open) return;
        await nextTick();
        dialog.value?.focus();
    },
);
</script>

<style scoped>
.confirm-dialog-enter-active,
.confirm-dialog-leave-active {
    transition:
        opacity 150ms ease,
        transform 150ms ease;
}

.confirm-dialog-enter-from,
.confirm-dialog-leave-to {
    opacity: 0;
}

.confirm-dialog-enter-from > div,
.confirm-dialog-leave-to > div {
    transform: scale(0.97);
}
</style>
