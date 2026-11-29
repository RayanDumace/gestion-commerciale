<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import axiosInstance from '@/lib/axios';

defineProps<{ title?: string }>();
defineEmits(['fermer', 'updated']);

interface BackupMetadata {
    created_at: string;
    driver: string;
    total_tables: number;
    total_records: number;
}

interface BackupPreview {
    tables: string[];
    available_tables: string[];
    metadata: BackupMetadata;
}

const loading = ref(false);
const downloading = ref(false);
const preview = ref<BackupPreview | null>(null);
const selectedTables = ref<string[]>([]);

const allTablesSelected = computed(() => {
    const available = preview.value?.available_tables ?? [];

    return available.length > 0 && selectedTables.value.length === available.length;
});

const formattedDate = computed(() => {
    if (!preview.value?.metadata.created_at) {
        return '—';
    }

    return new Date(preview.value.metadata.created_at).toLocaleString('fr-FR');
});

async function loadPreview(): Promise<void> {
    loading.value = true;

    try {
        const response = await axiosInstance.get('/api/utilitaires/sauvegarde');

        if (response.data?.success) {
            preview.value = {
                tables: response.data.tables ?? [],
                available_tables: response.data.available_tables ?? [],
                metadata: response.data.metadata ?? {},
            } as BackupPreview;
            selectedTables.value = [...preview.value.available_tables];
        }
    } catch {
        window.$toast?.error('Impossible de charger les tables à sauvegarder.');
    } finally {
        loading.value = false;
    }
}

function toggleTable(table: string): void {
    selectedTables.value = selectedTables.value.includes(table)
        ? selectedTables.value.filter((item) => item !== table)
        : [...selectedTables.value, table];
}

function toggleAllTables(): void {
    selectedTables.value = allTablesSelected.value ? [] : [...(preview.value?.available_tables ?? [])];
}

async function downloadBackup(): Promise<void> {
    if (selectedTables.value.length === 0) {
        window.$toast?.warning('Sélectionnez au moins une table à sauvegarder.');

        return;
    }

    downloading.value = true;

    try {
        const response = await axiosInstance.get('/api/utilitaires/sauvegarde/telecharger', {
            params: { tables: selectedTables.value },
            responseType: 'blob',
        });

        const contentDisposition = response.headers['content-disposition'] ?? response.headers['Content-Disposition'];
        let filename = `sauvegarde_${new Date().toISOString().slice(0, 10)}.json`;

        if (typeof contentDisposition === 'string') {
            const matches = /filename="?([^"]+)"?/i.exec(contentDisposition);
            if (matches?.[1]) {
                filename = matches[1];
            }
        }

        const blob = new Blob([response.data], {
            type: response.headers['content-type'] ?? 'application/json',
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
    <Head title="Sauvegarde de la base de données" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 p-6">
        <div class="mx-auto max-w-6xl space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Sauvegarde de la base de données</h1>
                <p class="mt-2 text-sm text-gray-600">Exportez les données applicatives dans un fichier JSON réutilisable par la restauration.</p>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Résumé</CardTitle>
                    <CardDescription>
                        {{ preview?.metadata.total_tables ?? 0 }} table(s) et {{ preview?.metadata.total_records ?? 0 }} enregistrement(s)
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-3">
                        <div>
                            <p class="font-medium text-gray-500">Généré le</p>
                            <p class="text-gray-900">{{ formattedDate }}</p>
                        </div>
                        <div>
                            <p class="font-medium text-gray-500">Pilote</p>
                            <p class="text-gray-900">{{ preview?.metadata.driver ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="font-medium text-gray-500">Format</p>
                            <p class="text-gray-900">JSON (UUID autoritaires)</p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between gap-4">
                    <div>
                        <CardTitle>Tables à sauvegarder</CardTitle>
                        <CardDescription>Les tables système sont exclues automatiquement.</CardDescription>
                    </div>
                    <Button variant="outline" size="sm" :disabled="loading" @click="toggleAllTables">
                        {{ allTablesSelected ? 'Tout désélectionner' : 'Tout sélectionner' }}
                    </Button>
                </CardHeader>
                <CardContent>
                    <div v-if="loading" class="py-10 text-center text-sm text-gray-500">Chargement des tables...</div>
                    <div v-else class="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-3">
                        <label
                            v-for="table in preview?.available_tables ?? []"
                            :key="table"
                            class="flex cursor-pointer items-center gap-2 rounded-md border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700"
                        >
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                :checked="selectedTables.includes(table)"
                                @change="toggleTable(table)"
                            />
                            <span class="truncate">{{ table }}</span>
                        </label>
                    </div>
                </CardContent>
            </Card>

            <div class="flex justify-end gap-3">
                <Button variant="outline" :disabled="loading" @click="loadPreview">Rafraîchir</Button>
                <Button :disabled="downloading || selectedTables.length === 0" @click="downloadBackup">
                    {{ downloading ? 'Génération...' : 'Télécharger la sauvegarde' }}
                </Button>
            </div>
        </div>
    </div>
</template>
