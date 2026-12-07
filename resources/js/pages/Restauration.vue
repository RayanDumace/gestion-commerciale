<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    FileArchive,
    FileJson,
    FileUp,
    Info,
    RefreshCw,
    RotateCcw,
    ShieldCheck,
    Trash2,
    UploadCloud,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref } from 'vue';

import { Button } from '@/components/ui/button';
import axiosInstance from '@/lib/axios';
import { formatBackupTableLabel } from '@/lib/backupModules';

defineProps<{ title?: string }>();
defineEmits(['fermer', 'updated']);

interface RestoreResult {
    success: boolean;
    imported: number;
    skipped: number;
    tables: string[];
    skipped_tables: string[];
    source_created_at: string | null;
}

const ACCEPTED_EXTENSIONS = ['.json', '.zip'];

const file = ref<File | null>(null);
const skipExisting = ref(true);
const restoring = ref(false);
const dragging = ref(false);
const result = ref<RestoreResult | null>(null);
const errorMessage = ref('');
const successNotice = ref('');
const fileInput = ref<HTMLInputElement | null>(null);
let successTimer: ReturnType<typeof setTimeout> | null = null;

onUnmounted(() => {
    if (successTimer) {
        clearTimeout(successTimer);
    }
});

const fileIsZip = computed(() => file.value?.name.toLowerCase().endsWith('.zip') ?? false);

const fileIcon = computed(() => (fileIsZip.value ? FileArchive : FileJson));

const fileSizeLabel = computed(() => {
    if (!file.value) {
        return '';
    }

    const bytes = file.value.size;
    if (bytes < 1024 * 1024) {
        return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(bytes / 1024)} Ko`;
    }

    return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(bytes / (1024 * 1024))} Mo`;
});

const formattedSourceDate = computed(() => {
    const raw = result.value?.source_created_at;
    if (!raw) {
        return null;
    }

    const date = new Date(raw);
    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long', timeStyle: 'short' }).format(date);
});

const restoredGroupsLabel = computed(() => {
    const tables = result.value?.tables ?? [];
    if (tables.length === 0) {
        return 'Aucune donnée';
    }

    const labels = [...new Set(tables.map((table) => formatBackupTableLabel(table)))];
    const preview = labels.slice(0, 3).join(', ');
    const remaining = labels.length - 3;

    return remaining > 0 ? `${preview} et ${remaining} autre(s)` : preview;
});

function formatCount(value: number): string {
    return new Intl.NumberFormat('fr-FR').format(value);
}

function resetFeedback(): void {
    result.value = null;
    errorMessage.value = '';
    successNotice.value = '';
    if (successTimer) {
        clearTimeout(successTimer);
        successTimer = null;
    }
}

function isAcceptedFile(candidate: File): boolean {
    const name = candidate.name.toLowerCase();
    return ACCEPTED_EXTENSIONS.some((extension) => name.endsWith(extension));
}

function setFile(candidate: File | null): void {
    resetFeedback();

    if (!candidate) {
        file.value = null;
        return;
    }

    if (!isAcceptedFile(candidate)) {
        file.value = null;
        errorMessage.value = 'Choisissez un fichier de sauvegarde au format JSON ou ZIP.';
        window.$toast?.warning(errorMessage.value);
        return;
    }

    file.value = candidate;
}

function handleFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    setFile(target.files?.[0] ?? null);
}

function openFilePicker(): void {
    fileInput.value?.click();
}

function clearFile(): void {
    file.value = null;
    resetFeedback();
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function onDragOver(event: DragEvent): void {
    event.preventDefault();
    dragging.value = true;
}

function onDragLeave(): void {
    dragging.value = false;
}

function onDrop(event: DragEvent): void {
    event.preventDefault();
    dragging.value = false;
    setFile(event.dataTransfer?.files?.[0] ?? null);
}

async function restoreBackup(): Promise<void> {
    if (!file.value) {
        errorMessage.value = 'Sélectionnez un fichier de sauvegarde avant de continuer.';
        window.$toast?.warning(errorMessage.value);
        return;
    }

    restoring.value = true;
    errorMessage.value = '';
    result.value = null;

    try {
        const chunkSize = 2 * 1024 * 1024;
        const totalChunks = Math.max(1, Math.ceil(file.value.size / chunkSize));
        let uploadId = '';

        for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
            const start = chunkIndex * chunkSize;
            const end = Math.min(start + chunkSize, file.value.size);
            const chunk = file.value.slice(start, end);

            const chunkPayload = new FormData();
            chunkPayload.append('file', chunk, file.value.name);
            chunkPayload.append('chunk_index', String(chunkIndex));
            chunkPayload.append('total_chunks', String(totalChunks));
            if (uploadId) {
                chunkPayload.append('upload_id', uploadId);
            }

            const chunkResponse = await axiosInstance.post('/api/utilitaires/restauration/chunk', chunkPayload);
            if (!chunkResponse.data?.success) {
                throw new Error(chunkResponse.data?.message ?? "Impossible d'envoyer le fichier de sauvegarde.");
            }

            uploadId = chunkResponse.data.upload_id as string;
        }

        const response = await axiosInstance.post('/api/utilitaires/restauration', {
            upload_id: uploadId,
            skip_existing: skipExisting.value ? '1' : '0',
        });

        if (response.data?.success) {
            result.value = response.data as RestoreResult;
            successNotice.value = 'Restauration terminée avec succès. Vos données ont bien été restaurées.';
            if (successTimer) {
                clearTimeout(successTimer);
            }
            successTimer = setTimeout(
                () => {
                    successNotice.value = '';
                    successTimer = null;
                },
                10 * 60 * 1000,
            );
            window.$toast?.success('Restauration terminée avec succès.');
        } else {
            errorMessage.value = response.data?.message ?? 'La restauration n’a pas pu aboutir.';
            window.$toast?.error(errorMessage.value);
        }
    } catch (error: unknown) {
        const exception = error as { response?: { data?: { message?: string } }; message?: string };
        errorMessage.value = exception.response?.data?.message ?? exception.message ?? 'Impossible de restaurer cette sauvegarde.';
        window.$toast?.error(errorMessage.value);
    } finally {
        restoring.value = false;
    }
}
</script>

<template>
    <Head title="Restauration des données" />

    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 lg:py-12">
            <!-- En-tête -->
            <header
                class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-500 px-6 py-8 text-white shadow-xl shadow-emerald-950/10 sm:px-10 sm:py-10"
            >
                <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -bottom-28 -left-12 h-64 w-64 rounded-full bg-cyan-300/25 blur-3xl"></div>

                <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div class="max-w-xl">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-medium ring-1 ring-white/25 backdrop-blur"
                        >
                            <ShieldCheck class="h-3.5 w-3.5" />
                            Reprise en toute sérénité
                        </span>
                        <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Restauration des données</h1>
                        <p class="mt-3 max-w-lg text-sm leading-6 text-emerald-50 sm:text-base">
                            Importez un fichier de sauvegarde pour retrouver vos données. Les informations déjà présentes peuvent être conservées.
                        </p>
                    </div>

                    <div
                        class="flex h-20 w-20 shrink-0 items-center justify-center self-start rounded-2xl bg-white/10 ring-1 ring-white/20 backdrop-blur sm:self-center"
                    >
                        <RotateCcw class="h-10 w-10" stroke-width="1.5" />
                    </div>
                </div>
            </header>

            <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <!-- Fichier -->
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Fichier de sauvegarde</h2>
                        <p class="mt-1 text-sm text-slate-500">Choisissez un fichier créé depuis la page Sauvegarde, au format JSON ou ZIP.</p>
                    </div>

                    <input
                        ref="fileInput"
                        type="file"
                        accept=".json,.zip,application/json,application/zip"
                        class="sr-only"
                        @change="handleFileChange"
                    />

                    <div
                        class="mt-5 rounded-2xl border-2 border-dashed p-6 text-center transition sm:p-8"
                        :class="
                            dragging
                                ? 'border-emerald-400 bg-emerald-50/60'
                                : file
                                  ? 'border-emerald-200 bg-emerald-50/30'
                                  : 'border-slate-200 bg-slate-50/60 hover:border-slate-300 hover:bg-slate-50'
                        "
                        @dragover="onDragOver"
                        @dragleave="onDragLeave"
                        @drop="onDrop"
                    >
                        <div v-if="!file" class="flex flex-col items-center">
                            <span
                                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm ring-1 ring-slate-200"
                            >
                                <UploadCloud class="h-7 w-7" />
                            </span>
                            <p class="mt-4 text-sm font-medium text-slate-700">Glissez-déposez votre fichier ici</p>
                            <p class="mt-1 text-xs text-slate-500">ou sélectionnez-le depuis votre appareil</p>
                            <Button variant="outline" class="mt-4" @click="openFilePicker">
                                <FileUp class="mr-2 h-4 w-4" />
                                Choisir un fichier
                            </Button>
                            <p class="mt-4 text-[11px] text-slate-400">Formats acceptés : JSON ou ZIP</p>
                        </div>

                        <div v-else class="flex flex-col items-center sm:flex-row sm:items-center sm:text-left">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm">
                                <component :is="fileIcon" class="h-7 w-7" />
                            </span>
                            <div class="mt-4 min-w-0 flex-1 sm:mt-0 sm:ml-4">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ file.name }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ fileIsZip ? 'Archive de sauvegarde' : 'Fichier de sauvegarde' }} · {{ fileSizeLabel }}
                                </p>
                            </div>
                            <div class="mt-4 flex shrink-0 items-center gap-2 sm:mt-0 sm:ml-4">
                                <Button variant="outline" size="sm" @click="openFilePicker">Changer</Button>
                                <button
                                    type="button"
                                    aria-label="Retirer le fichier"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                                    @click="clearFile"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                v-model="skipExisting"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Conserver les données déjà présentes</span>
                                <span class="mt-0.5 block text-xs leading-5 text-slate-500">
                                    Les éléments existants ne seront pas remplacés. Décochez pour mettre à jour les éléments déjà présents avec ceux
                                    de la sauvegarde.
                                </span>
                            </span>
                        </label>
                    </div>

                    <div
                        v-if="errorMessage"
                        class="mt-4 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
                    >
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                        <p>{{ errorMessage }}</p>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button variant="outline" :disabled="restoring || !file" @click="clearFile">Effacer</Button>
                        <Button class="bg-emerald-600 text-white hover:bg-emerald-700" :disabled="restoring || !file" @click="restoreBackup">
                            <RefreshCw v-if="restoring" class="mr-2 h-4 w-4 animate-spin" />
                            <RotateCcw v-else class="mr-2 h-4 w-4" />
                            {{ restoring ? 'Restauration en cours…' : 'Lancer la restauration' }}
                        </Button>
                    </div>
                </section>

                <!-- Aide / Résultat -->
                <div class="space-y-6">
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center gap-2 text-slate-800">
                            <Info class="h-4 w-4 text-emerald-600" />
                            <h2 class="text-sm font-semibold">Avant de commencer</h2>
                        </div>
                        <ul class="mt-4 space-y-3 text-sm text-slate-600">
                            <li class="flex gap-3">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                                <span>Utilisez de préférence un fichier créé par la page Sauvegarde.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                                <span>Les formats JSON et ZIP sont acceptés.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                                <span>La restauration peut prendre quelques instants selon la taille du fichier.</span>
                            </li>
                        </ul>
                    </section>

                    <section v-if="result" class="rounded-3xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <CheckCircle2 class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">Restauration terminée</h2>
                                <p v-if="formattedSourceDate" class="text-xs text-slate-500">Sauvegarde du {{ formattedSourceDate }}</p>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-white p-3 ring-1 ring-emerald-100">
                                <p class="text-[11px] font-medium tracking-wide text-slate-400 uppercase">Restaurés</p>
                                <p class="mt-1 text-xl font-bold text-slate-900">{{ formatCount(result.imported) }}</p>
                            </div>
                            <div class="rounded-xl bg-white p-3 ring-1 ring-emerald-100">
                                <p class="text-[11px] font-medium tracking-wide text-slate-400 uppercase">Ignorés</p>
                                <p class="mt-1 text-xl font-bold text-slate-900">{{ formatCount(result.skipped) }}</p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-xl bg-white p-3 ring-1 ring-emerald-100">
                            <p class="text-[11px] font-medium tracking-wide text-slate-400 uppercase">Données traitées</p>
                            <p class="mt-1 text-sm text-slate-700">{{ restoredGroupsLabel }}</p>
                        </div>

                        <p v-if="result.skipped_tables.length > 0" class="mt-4 text-xs leading-5 text-amber-700">
                            Certaines données de la sauvegarde ne sont pas disponibles dans cette version de l’application et ont été ignorées.
                        </p>
                    </section>
                </div>
            </div>
        </div>

        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-3 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-3 opacity-0"
        >
            <div
                v-if="successNotice"
                class="fixed inset-x-4 bottom-4 z-50 mx-auto flex max-w-2xl items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-600 px-4 py-3 text-sm text-white shadow-lg shadow-emerald-950/20 sm:inset-x-6"
                role="status"
                aria-live="polite"
            >
                <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="flex-1 font-medium">{{ successNotice }}</p>
                <button
                    type="button"
                    class="shrink-0 rounded-md p-1 text-emerald-100 transition hover:bg-emerald-500 hover:text-white"
                    aria-label="Fermer le message"
                    @click="successNotice = ''"
                >
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        </Transition>
    </div>
</template>
