<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    Check,
    DatabaseBackup,
    Download,
    FileJson,
    FileSpreadsheet,
    Layers,
    RefreshCw,
    Search,
    ShieldCheck,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, ref, type Component } from 'vue';

import { Button } from '@/components/ui/button';
import axiosInstance from '@/lib/axios';
import { buildBackupGroups, type BackupGroup } from '@/lib/backupModules';

defineProps<{ title?: string }>();
defineEmits(['fermer', 'updated']);

interface BackupMetadata {
    created_at: string;
    channel?: string;
    counts?: Record<string, number>;
    total_records?: number;
}

interface BackupPreview {
    tables: string[];
    available_tables: string[];
    metadata: BackupMetadata;
}

type BackupFormat = 'json' | 'csv';

const formatOptions: Array<{ value: BackupFormat; label: string; description: string; icon: Component }> = [
    { value: 'json', label: 'JSON', description: 'Idéal pour restaurer vos données', icon: FileJson },
    { value: 'csv', label: 'CSV', description: 'Facile à ouvrir dans un tableur', icon: FileSpreadsheet },
];

const loading = ref(false);
const downloading = ref(false);
const hasLoaded = ref(false);
const loadError = ref<string | null>(null);
const preview = ref<BackupPreview | null>(null);
const selectedTables = ref<string[]>([]);
const searchQuery = ref('');
const selectedFormat = ref<BackupFormat>('json');

const availableTables = computed(() => preview.value?.available_tables ?? []);
const counts = computed(() => preview.value?.metadata.counts ?? {});
const groups = computed(() => buildBackupGroups(availableTables.value, counts.value));

const normalizedQuery = computed(() => searchQuery.value.trim().toLowerCase());

const filteredGroups = computed(() => {
    const query = normalizedQuery.value;

    if (!query) {
        return groups.value;
    }

    return groups.value
        .map((group) => {
            const groupMatches = group.label.toLowerCase().includes(query);
            const items = groupMatches ? group.items : group.items.filter((item) => item.label.toLowerCase().includes(query));

            return { ...group, items };
        })
        .filter((group) => group.items.length > 0);
});

const filteredItems = computed(() => filteredGroups.value.flatMap((group) => group.items));

const allVisibleSelected = computed(
    () => filteredItems.value.length > 0 && filteredItems.value.every((item) => selectedTables.value.includes(item.name)),
);

const totalRecords = computed(() => {
    if (typeof preview.value?.metadata.total_records === 'number') {
        return preview.value.metadata.total_records;
    }

    return Object.values(counts.value).reduce((total, value) => total + value, 0);
});

const selectedRecords = computed(() => selectedTables.value.reduce((total, table) => total + (counts.value[table] ?? 0), 0));

const formattedDate = computed(() => {
    const raw = preview.value?.metadata.created_at;

    if (!raw) {
        return '—';
    }

    const date = new Date(raw);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long', timeStyle: 'short' }).format(date);
});

function formatCount(value: number): string {
    return new Intl.NumberFormat('fr-FR').format(value);
}

function clearSearch(): void {
    searchQuery.value = '';
}

function toggleTable(table: string): void {
    selectedTables.value = selectedTables.value.includes(table)
        ? selectedTables.value.filter((item) => item !== table)
        : [...selectedTables.value, table];
}

function isGroupSelected(group: BackupGroup): boolean {
    return group.items.length > 0 && group.items.every((item) => selectedTables.value.includes(item.name));
}

function toggleGroup(group: BackupGroup): void {
    const names = group.items.map((item) => item.name);

    if (isGroupSelected(group)) {
        selectedTables.value = selectedTables.value.filter((table) => !names.includes(table));

        return;
    }

    selectedTables.value = [...new Set([...selectedTables.value, ...names])];
}

function toggleAllTables(): void {
    const visibleNames = new Set(filteredItems.value.map((item) => item.name));

    if (allVisibleSelected.value) {
        selectedTables.value = selectedTables.value.filter((table) => !visibleNames.has(table));

        return;
    }

    selectedTables.value = [...new Set([...selectedTables.value, ...visibleNames])];
}

async function loadPreview(): Promise<void> {
    loading.value = true;
    loadError.value = null;

    try {
        const response = await axiosInstance.get('/api/utilitaires/sauvegarde');

        if (!response.data?.success) {
            throw new Error('Réponse inattendue');
        }

        preview.value = {
            tables: response.data.tables ?? [],
            available_tables: response.data.available_tables ?? [],
            metadata: response.data.metadata ?? {},
        } as BackupPreview;
        selectedTables.value = [...preview.value.available_tables];
    } catch {
        loadError.value = 'Impossible de préparer votre sauvegarde pour le moment.';
        window.$toast?.error('Impossible de charger les données à sauvegarder.');
    } finally {
        loading.value = false;
        hasLoaded.value = true;
    }
}

async function downloadBackup(): Promise<void> {
    if (selectedTables.value.length === 0) {
        window.$toast?.warning('Sélectionnez au moins une donnée à sauvegarder.');

        return;
    }

    downloading.value = true;

    try {
        const response = await axiosInstance.get('/api/utilitaires/sauvegarde/telecharger', {
            params: { tables: selectedTables.value, format: selectedFormat.value },
            responseType: 'blob',
        });

        const contentDisposition = response.headers['content-disposition'] ?? response.headers['Content-Disposition'];
        const fallbackExtension = selectedFormat.value === 'csv' ? 'zip' : 'json';
        let filename = `sauvegarde_${new Date().toISOString().slice(0, 10)}.${fallbackExtension}`;

        if (typeof contentDisposition === 'string') {
            const matches = /filename="?([^"]+)"?/i.exec(contentDisposition);
            if (matches?.[1]) {
                filename = matches[1];
            }
        }

        const blob = new Blob([response.data], {
            type: response.headers['content-type'] ?? (selectedFormat.value === 'csv' ? 'application/zip' : 'application/json'),
        });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);

        window.$toast?.success('Sauvegarde téléchargée avec succès.');
    } catch {
        window.$toast?.error('Impossible de générer la sauvegarde.');
    } finally {
        downloading.value = false;
    }
}

onMounted(loadPreview);
</script>

<template>
    <Head title="Sauvegarde des données" />

    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 lg:py-12">
            <!-- En-tête -->
            <header
                class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-blue-600 to-cyan-500 px-6 py-8 text-white shadow-xl shadow-indigo-950/10 sm:px-10 sm:py-10"
            >
                <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -bottom-28 -left-12 h-64 w-64 rounded-full bg-cyan-300/25 blur-3xl"></div>

                <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div class="max-w-xl">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-medium ring-1 ring-white/25 backdrop-blur"
                        >
                            <ShieldCheck class="h-3.5 w-3.5" />
                            Vos données, en sécurité
                        </span>
                        <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Sauvegarde des données</h1>
                        <p class="mt-3 max-w-lg text-sm leading-6 text-blue-50 sm:text-base">
                            Conservez une copie complète de vos données et retrouvez-les à tout moment depuis la restauration.
                        </p>
                    </div>

                    <div
                        class="flex h-20 w-20 shrink-0 items-center justify-center self-start rounded-2xl bg-white/10 ring-1 ring-white/20 backdrop-blur sm:self-center"
                    >
                        <DatabaseBackup class="h-10 w-10" stroke-width="1.5" />
                    </div>
                </div>
            </header>

            <!-- Indicateurs -->
            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-2 text-slate-400">
                        <DatabaseBackup class="h-4 w-4" />
                        <span class="text-xs font-medium text-slate-500">Données disponibles</span>
                    </div>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                        {{ hasLoaded ? formatCount(totalRecords) : '—' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">élément(s) au total</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-2 text-slate-400">
                        <Layers class="h-4 w-4" />
                        <span class="text-xs font-medium text-slate-500">Domaines</span>
                    </div>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                        {{ hasLoaded ? groups.length : '—' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">catégories de données</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-2 text-slate-400">
                        <CalendarDays class="h-4 w-4" />
                        <span class="text-xs font-medium text-slate-500">Aperçu le plus récent</span>
                    </div>
                    <p class="mt-2 text-base font-semibold text-slate-900">{{ formattedDate }}</p>
                    <p class="mt-1 text-xs text-slate-400">date de préparation</p>
                </div>
            </div>

            <!-- Sélection -->
            <section class="mt-6 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Choisissez vos données</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Tout est sélectionné par défaut. Décochez simplement ce que vous ne voulez pas inclure.
                        </p>
                    </div>
                    <Button variant="outline" size="sm" class="shrink-0" :disabled="loading || filteredItems.length === 0" @click="toggleAllTables">
                        {{ allVisibleSelected ? 'Tout désélectionner' : 'Tout sélectionner' }}
                    </Button>
                </div>

                <!-- Recherche fixe -->
                <div class="border-b border-slate-100 bg-white/95 px-5 py-4 backdrop-blur sm:px-6">
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            id="sauvegarde-search"
                            v-model="searchQuery"
                            type="text"
                            inputmode="search"
                            autocomplete="off"
                            aria-label="Rechercher des données à sauvegarder"
                            placeholder="Rechercher des données (factures, clients, stock…)"
                            class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 pr-11 pl-10 text-sm text-slate-700 shadow-sm transition outline-none placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            aria-label="Effacer la recherche"
                            class="absolute top-1/2 right-2.5 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            @click="clearSearch"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="mt-2.5 flex items-center justify-between gap-3 text-xs">
                        <span class="text-slate-500">{{ filteredItems.length }} résultat(s)</span>
                        <span class="font-medium text-indigo-600">{{ selectedTables.length }} sélectionné(s)</span>
                    </div>
                </div>

                <!-- Liste -->
                <div class="max-h-[30rem] overflow-y-auto px-2 py-2 [scrollbar-width:thin] sm:px-3">
                    <div v-if="loading" class="space-y-2 p-2">
                        <div v-for="index in 5" :key="index" class="h-14 animate-pulse rounded-xl bg-slate-100"></div>
                    </div>

                    <div v-else-if="loadError" class="flex flex-col items-center gap-3 px-6 py-16 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-500">
                            <AlertCircle class="h-6 w-6" />
                        </span>
                        <p class="text-sm font-medium text-slate-700">{{ loadError }}</p>
                        <Button variant="outline" size="sm" @click="loadPreview">Réessayer</Button>
                    </div>

                    <div v-else-if="filteredGroups.length === 0" class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                            <Search class="h-6 w-6" />
                        </span>
                        <p class="text-sm font-medium text-slate-700">
                            {{ searchQuery ? `Aucun résultat pour « ${searchQuery} ».` : 'Aucune donnée disponible.' }}
                        </p>
                        <button
                            v-if="searchQuery"
                            type="button"
                            class="text-xs font-medium text-indigo-600 transition hover:text-indigo-700"
                            @click="clearSearch"
                        >
                            Effacer la recherche
                        </button>
                    </div>

                    <div v-else class="space-y-3 py-1">
                        <section v-for="group in filteredGroups" :key="group.key">
                            <div class="flex items-center gap-2.5 px-3 py-2">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                    <component :is="group.icon" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-semibold text-slate-800">{{ group.label }}</h3>
                                    <p class="truncate text-[11px] text-slate-400">{{ group.description }}</p>
                                </div>
                                <span class="ml-auto shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                                    {{ group.items.length }}
                                </span>
                                <button
                                    type="button"
                                    class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-medium text-indigo-600 transition hover:bg-indigo-50"
                                    @click="toggleGroup(group)"
                                >
                                    {{ isGroupSelected(group) ? 'Retirer' : 'Ajouter' }}
                                </button>
                            </div>

                            <div class="grid gap-1 md:grid-cols-2">
                                <label
                                    v-for="item in group.items"
                                    :key="item.name"
                                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-transparent px-3 py-2.5 transition hover:border-slate-200 hover:bg-slate-50"
                                >
                                    <input
                                        type="checkbox"
                                        class="sr-only"
                                        :checked="selectedTables.includes(item.name)"
                                        @change="toggleTable(item.name)"
                                    />
                                    <span
                                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md border transition"
                                        :class="selectedTables.includes(item.name) ? 'border-indigo-600 bg-indigo-600' : 'border-slate-300 bg-white'"
                                    >
                                        <Check
                                            class="h-3.5 w-3.5 text-white transition"
                                            :class="selectedTables.includes(item.name) ? 'opacity-100' : 'opacity-0'"
                                        />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-700">{{ item.label }}</span>
                                        <span class="block text-[11px] text-slate-400">{{ formatCount(item.count) }} élément(s)</span>
                                    </span>
                                </label>
                            </div>
                        </section>
                    </div>
                </div>
            </section>

            <!-- Action -->
            <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <Download class="h-5 w-5" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ selectedTables.length }} donnée(s) sélectionnée(s)</p>
                                <p class="text-xs text-slate-500">
                                    {{ formatCount(selectedRecords) }} élément(s) seront inclus dans votre sauvegarde.
                                </p>
                            </div>
                        </div>

                        <div>
                            <p class="mb-2 text-xs font-medium tracking-wide text-slate-500 uppercase">Format d’export</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <button
                                    v-for="option in formatOptions"
                                    :key="option.value"
                                    type="button"
                                    :aria-pressed="selectedFormat === option.value"
                                    class="flex items-start gap-3 rounded-xl border px-3 py-3 text-left transition"
                                    :class="
                                        selectedFormat === option.value
                                            ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-500/15'
                                            : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'
                                    "
                                    @click="selectedFormat = option.value"
                                >
                                    <span
                                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
                                        :class="selectedFormat === option.value ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500'"
                                    >
                                        <component :is="option.icon" class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-2">
                                            <span class="text-sm font-semibold text-slate-800">{{ option.label }}</span>
                                            <span
                                                v-if="selectedFormat === option.value"
                                                class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                                            >
                                                Choisi
                                            </span>
                                        </span>
                                        <span class="mt-0.5 block text-xs text-slate-500">{{ option.description }}</span>
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row lg:shrink-0">
                        <Button variant="outline" :disabled="loading" @click="loadPreview">
                            <RefreshCw class="mr-2 h-4 w-4" :class="{ 'animate-spin': loading }" />
                            Actualiser
                        </Button>
                        <Button :disabled="downloading || selectedTables.length === 0" @click="downloadBackup">
                            <Download class="mr-2 h-4 w-4" />
                            {{ downloading ? 'Préparation…' : `Télécharger en ${selectedFormat.toUpperCase()}` }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
