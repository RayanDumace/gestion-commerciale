<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import axiosInstance from '@/lib/axios';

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

const file = ref<File | null>(null);
const skipExisting = ref(true);
const restoring = ref(false);
const result = ref<RestoreResult | null>(null);
const errorMessage = ref('');

function handleFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    file.value = target.files?.[0] ?? null;
    result.value = null;
    errorMessage.value = '';
}

async function restoreBackup(): Promise<void> {
    if (!file.value) {
        errorMessage.value = 'Veuillez sélectionner un fichier de sauvegarde.';

        return;
    }

    restoring.value = true;
    errorMessage.value = '';

    try {
        const payload = new FormData();
        payload.append('file', file.value);
        payload.append('skip_existing', String(skipExisting.value));

        const response = await axiosInstance.post('/api/utilitaires/restauration', payload);

        if (response.data?.success) {
            result.value = response.data as RestoreResult;
            window.$toast?.success('Restauration terminée avec succès.');
        } else {
            errorMessage.value = response.data?.message ?? 'La restauration a échoué.';
            window.$toast?.error(errorMessage.value);
        }
    } catch (error: unknown) {
        const exception = error as { response?: { data?: { message?: string } } };
        errorMessage.value = exception.response?.data?.message ?? 'Impossible de restaurer la sauvegarde.';
        window.$toast?.error(errorMessage.value);
    } finally {
        restoring.value = false;
    }
}
</script>

<template>
    <Head title="Restauration de la base de données" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 p-6">
        <div class="mx-auto max-w-4xl space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Restauration de la base de données</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Restaurez les données depuis un fichier généré par le module Sauvegarde. Les colonnes absentes du schéma actuel sont ignorées
                    automatiquement.
                </p>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Fichier de sauvegarde</CardTitle>
                    <CardDescription>Format JSON unique, produit par « Sauvegarde ».</CardDescription>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="space-y-2">
                        <Label for="backup-file">Fichier JSON</Label>
                        <input
                            id="backup-file"
                            type="file"
                            accept="application/json,.json,.txt"
                            class="block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100"
                            @change="handleFileChange"
                        />
                        <p v-if="file" class="text-sm text-gray-500">{{ file.name }}</p>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="skipExisting" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                        Ignorer les enregistrements déjà présents
                    </label>

                    <p v-if="errorMessage" class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
                        {{ errorMessage }}
                    </p>

                    <div class="flex justify-end">
                        <Button :disabled="restoring || !file" @click="restoreBackup">
                            {{ restoring ? 'Restauration...' : 'Restaurer' }}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="result">
                <CardHeader>
                    <CardTitle>Résultat de la restauration</CardTitle>
                    <CardDescription>
                        Sauvegarde du {{ result.source_created_at ? new Date(result.source_created_at).toLocaleString('fr-FR') : '—' }}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                        <p><span class="font-medium text-gray-500">Importés :</span> {{ result.imported }}</p>
                        <p><span class="font-medium text-gray-500">Ignorés :</span> {{ result.skipped }}</p>
                    </div>
                    <p class="mt-4 text-sm text-gray-600">Tables traitées : {{ result.tables.join(', ') || 'aucune' }}</p>
                    <p v-if="result.skipped_tables.length > 0" class="mt-2 text-sm text-amber-700">
                        Tables absentes de la base actuelle : {{ result.skipped_tables.join(', ') }}
                    </p>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
