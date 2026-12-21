<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CircleAlert, CircleCheck, Inbox, KeyRound, ShieldCheck, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

defineProps<{
    title?: string;
}>();

const page = usePage();

const flashSuccess = computed(() => (page.props as Record<string, any>).flash?.success as string | null | undefined);
const flashError = computed(() => (page.props as Record<string, any>).flash?.error as string | null | undefined);

const dismissedFlash = ref<string | null>(null);

watch([flashSuccess, flashError], () => {
    dismissedFlash.value = null;
});

const showSuccess = computed(() => !!flashSuccess.value && dismissedFlash.value !== flashSuccess.value);
const showError = computed(() => !!flashError.value && dismissedFlash.value !== flashError.value);

const isPendingView = computed(() => {
    try {
        const url = new URL(page.url, window.location.origin);
        return url.pathname.startsWith('/raduma/licenses') && url.searchParams.get('status') === 'pending';
    } catch {
        return false;
    }
});

const isLicensesActive = computed(() => !isPendingView.value);
</script>

<template>
    <Head v-if="title" :title="title" />

    <div class="relative min-h-screen overflow-x-hidden bg-slate-50 text-slate-900 antialiased">
        <div
            class="pointer-events-none absolute inset-x-0 top-0 -z-0 h-[420px] bg-gradient-to-b from-indigo-100/80 via-slate-50/60 to-transparent"
        ></div>
        <div class="pointer-events-none absolute -top-24 right-[-10%] -z-0 h-80 w-80 rounded-full bg-violet-200/40 blur-3xl"></div>
        <div class="pointer-events-none absolute top-40 left-[-10%] -z-0 h-72 w-72 rounded-full bg-sky-200/40 blur-3xl"></div>

        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <Link href="/raduma/licenses" class="flex items-center gap-3">
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 text-white shadow-md shadow-indigo-500/25"
                    >
                        <ShieldCheck class="h-5 w-5" />
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-sm font-bold tracking-tight text-slate-900">Raduma</span>
                        <span class="text-[11px] font-medium text-slate-500">Console de licences</span>
                    </span>
                </Link>

                <nav class="hidden items-center gap-1 rounded-xl bg-slate-100/80 p-1 sm:flex" aria-label="Navigation Raduma">
                    <Link
                        href="/raduma/licenses"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-200"
                        :class="
                            isLicensesActive ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-500 hover:text-slate-800'
                        "
                    >
                        <KeyRound class="h-3.5 w-3.5" />
                        Licences
                    </Link>
                    <Link
                        href="/raduma/licenses?status=pending"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-200"
                        :class="isPendingView ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-500 hover:text-slate-800'"
                    >
                        <Inbox class="h-3.5 w-3.5" />
                        Demandes
                    </Link>
                </nav>

                <Link
                    href="/"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 shadow-sm transition hover:border-slate-300 hover:text-slate-900"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Retour à l’application</span>
                    <span class="sm:hidden">App</span>
                </Link>
            </div>

            <div class="flex items-center gap-1 border-t border-slate-100 px-4 py-2 sm:hidden">
                <Link
                    href="/raduma/licenses"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    :class="isLicensesActive ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                >
                    <KeyRound class="h-3.5 w-3.5" />
                    Licences
                </Link>
                <Link
                    href="/raduma/licenses?status=pending"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    :class="isPendingView ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                >
                    <Inbox class="h-3.5 w-3.5" />
                    Demandes
                </Link>
            </div>
        </header>

        <main class="relative mx-auto w-full max-w-7xl px-4 py-7 sm:px-6 lg:px-8 lg:py-9">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-1 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="-translate-y-1 opacity-0"
            >
                <div
                    v-if="showSuccess"
                    class="mb-5 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm text-emerald-800 shadow-sm"
                >
                    <CircleCheck class="h-5 w-5 shrink-0 text-emerald-600" />
                    <p class="flex-1 font-medium">{{ flashSuccess }}</p>
                    <button
                        type="button"
                        class="rounded-md p-1 text-emerald-600 transition hover:bg-emerald-100"
                        @click="dismissedFlash = flashSuccess ?? null"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </Transition>
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-1 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="-translate-y-1 opacity-0"
            >
                <div
                    v-if="showError"
                    class="mb-5 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm text-rose-800 shadow-sm"
                >
                    <CircleAlert class="h-5 w-5 shrink-0 text-rose-600" />
                    <p class="flex-1 font-medium">{{ flashError }}</p>
                    <button
                        type="button"
                        class="rounded-md p-1 text-rose-600 transition hover:bg-rose-100"
                        @click="dismissedFlash = flashError ?? null"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </Transition>

            <slot />
        </main>
    </div>
</template>
