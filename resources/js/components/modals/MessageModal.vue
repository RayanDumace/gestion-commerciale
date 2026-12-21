<template>
    <Teleport to="body">
        <div
            v-if="modelValue"
            class="fixed inset-0 z-[1400] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            @click.self="onCancel"
        >
            <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                <div class="px-6 pt-6 pb-5">
                    <div class="flex items-start gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl ring-1 ring-inset" :class="iconWrapClass">
                            <component :is="iconComponent" class="h-5 w-5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ message }}</p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        v-if="showCancel"
                        type="button"
                        @click="onCancel"
                        class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                    >
                        {{ cancelText }}
                    </button>
                    <button
                        type="button"
                        @click="onConfirm"
                        class="inline-flex items-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition"
                        :class="confirmClass"
                    >
                        {{ confirmText }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { computed } from 'vue';
import { AlertTriangle, CheckCircle2, CircleAlert, Info } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: 'Information' },
    message: { type: String, default: '' },
    type: { type: String, default: 'info' }, // info | success | error | warning | confirm
    confirmText: { type: String, default: 'OK' },
    cancelText: { type: String, default: 'Annuler' },
    showCancel: { type: Boolean, default: false },
    confirmButtonClass: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'confirm', 'cancel']);

const iconComponent = computed(() => {
    switch (props.type) {
        case 'success': return CheckCircle2;
        case 'error': return CircleAlert;
        case 'warning': return AlertTriangle;
        case 'confirm': return AlertTriangle;
        default: return Info;
    }
});

const iconWrapClass = computed(() => {
    switch (props.type) {
        case 'success': return 'bg-emerald-50 text-emerald-600 ring-emerald-100';
        case 'error': return 'bg-rose-50 text-rose-600 ring-rose-100';
        case 'warning': return 'bg-amber-50 text-amber-600 ring-amber-100';
        case 'confirm': return 'bg-amber-50 text-amber-600 ring-amber-100';
        default: return 'bg-sky-50 text-sky-600 ring-sky-100';
    }
});

const confirmClass = computed(() => {
    if (props.confirmButtonClass) {
        return props.confirmButtonClass;
    }

    switch (props.type) {
        case 'success': return 'bg-emerald-600 hover:bg-emerald-700';
        case 'error': return 'bg-rose-600 hover:bg-rose-700';
        case 'warning': return 'bg-amber-600 hover:bg-amber-700';
        case 'confirm': return 'bg-emerald-600 hover:bg-emerald-700';
        default: return 'bg-slate-800 hover:bg-slate-900';
    }
});

function onCancel() {
    emit('cancel');
    emit('update:modelValue', false);
}

function onConfirm() {
    emit('confirm');
    emit('update:modelValue', false);
}
</script>
