<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { type BreadcrumbItem } from '@/types';
import { getDownloadUrl } from '@/utils/url';
import axiosInstance from '@/lib/axios';

interface FormatOption {
    value: string;
    label: string;
    description: string;
}

const props = withDefaults(
    defineProps<{
        tableOptions?: string[];
        formatOptions?: FormatOption[];
        standalone?: boolean;
        title?: string;
    }>(),
    {
        tableOptions: () => [],
        formatOptions: () => [],
        standalone: false,
        title: undefined,
    },
);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Export des données',
        href: '/export',
    },
];

function normalizeTables(value: unknown): string[] {
    if (Array.isArray(value)) {
        return value.filter((item): item is string => typeof item === 'string');
    }

    if (value && typeof value === 'object') {
        return Object.values(value as Record<string, unknown>).filter((item): item is string => typeof item === 'string');
    }

    return [];
}

const tableOptions = ref<string[]>(normalizeTables(props.tableOptions));
const formatOptions = ref<FormatOption[]>(Array.isArray(props.formatOptions) ? [...props.formatOptions] : []);

const form = reactive({
    table: '',
    format: '',
});

const errors = ref<Record<string, string>>({});
const processing = ref(false);
const loadingOptions = ref(false);
const standalone = computed(() => props.standalone ?? false);
const emit = defineEmits<{
    (e: 'fermer'): void;
    (e: 'updated'): void;
}>();
const searchQuery = ref('');

function applyDefaults() {
    if (!tableOptions.value.length) {
        form.table = '';
    } else if (!form.table || !tableOptions.value.includes(form.table)) {
        form.table = tableOptions.value[0];
    }

    if (!formatOptions.value.length) {
        form.format = '';
    } else if (!form.format || !formatOptions.value.some((option) => option.value === form.format)) {
        form.format = formatOptions.value[0]?.value ?? '';
    }
}

watch(
    () => props.tableOptions,
    (tables) => {
        tableOptions.value = normalizeTables(tables);
        applyDefaults();
    },
    { immediate: true },
);

watch(
    () => props.formatOptions,
    (formats) => {
        formatOptions.value = [...formats];
        applyDefaults();
    },
    { immediate: true },
);

const hasTables = computed(() => tableOptions.value.length > 0);

const currentFormat = computed(() => formatOptions.value.find((option) => option.value === form.format));
const filteredTables = computed(() => {
    if (!searchQuery.value.trim()) {
        return tableOptions.value;
    }

    const query = searchQuery.value.trim().toLowerCase();
    return tableOptions.value.filter((table) => table.toLowerCase().includes(query));
});

const hasVisibleTables = computed(() => filteredTables.value.length > 0);

async function fetchOptions() {
    if (loadingOptions.value) {
        return;
    }

    loadingOptions.value = true;
    errors.value = {};

    try {
        const response = await axiosInstance.get(route('exports.index'), {
            headers: {
                Accept: 'application/json',
            },
        });

        tableOptions.value = normalizeTables(response.data.tableOptions ?? []);
        formatOptions.value = Array.isArray(response.data.formatOptions) ? response.data.formatOptions : [];
        applyDefaults();

        // Vérifier s'il y a un message d'erreur dans la réponse
        if (response.data.error || response.data.message) {
            const errorMsg = response.data.error || response.data.message;
            window.$toast?.error(errorMsg);
        } else if (!tableOptions.value.length) {
            window.$toast?.warning('Aucune table exportable n’a été trouvée.');
        }
    } catch (error: unknown) {
        const exception = error as { 
            response?: { 
                status?: number; 
                data?: { message?: string; error?: string } 
            };
            message?: string;
            code?: string;
        };
        
        // Logger l'erreur pour le débogage
        console.error('Erreur lors du chargement des options d\'export:', error);
        
        // Si c'est une erreur HTTP (4xx, 5xx), vérifier d'abord le message dans la réponse
        if (exception.response?.status) {
            const status = exception.response.status;
            let errorMessage = "Impossible de charger les options d'export.";
            
            if (status === 401) {
                errorMessage = "Vous devez être connecté pour accéder à cette fonctionnalité.";
            } else if (status === 403) {
                errorMessage = "Vous n'avez pas les permissions nécessaires.";
            } else if (status === 500) {
                errorMessage = "Erreur serveur. Vérifiez les logs ou contactez l'administrateur.";
            } else if (status >= 400) {
                errorMessage = exception.response.data?.error 
                    ?? exception.response.data?.message 
                    ?? `Erreur HTTP ${status}: Impossible de charger les options d'export.`;
            }
            
            window.$toast?.error(errorMessage);
        } else if (exception.code === 'ECONNABORTED' || exception.message?.includes('timeout')) {
            // Timeout
            window.$toast?.error("Délai d'attente dépassé. Vérifiez votre connexion réseau.");
        } else if (exception.message) {
            // Erreur réseau ou autre
            window.$toast?.error(`Erreur: ${exception.message}`);
        } else {
            // Erreur inconnue
            window.$toast?.error("Impossible de charger les options d'export. Vérifiez votre connexion.");
        }
    } finally {
        loadingOptions.value = false;
    }
}

if (!tableOptions.value.length || !formatOptions.value.length) {
    fetchOptions();
}

const exportData = async () => {
    errors.value = {};

    if (!form.table) {
        errors.value.table = 'Veuillez sélectionner une table.';
        return;
    }

    if (!form.format) {
        errors.value.format = 'Veuillez sélectionner un format.';
        return;
    }

    processing.value = true;

    try {
        const response = await axiosInstance.post(
            route('exports.export'),
            {
                table: form.table,
                format: form.format,
            },
            {
                responseType: 'blob',
            },
        );

        const contentDisposition = response.headers['content-disposition'] ?? response.headers['Content-Disposition'];
        let filename = `${form.table}.${form.format}`;

        if (typeof contentDisposition === 'string') {
            const matches = /filename="?([^"]+)"?/i.exec(contentDisposition);
            if (matches && matches[1]) {
                filename = matches[1];
            }
        }

        const blob = new Blob([response.data], { type: response.headers['content-type'] ?? 'application/octet-stream' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url; // Utiliser directement l'URL du blob, pas getDownloadUrl()
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);

        window.$toast?.success('Export terminé avec succès.');
        emit('updated');
    } catch (error: unknown) {
        const exception = error as { response?: { status?: number; data?: { message?: string; errors?: Record<string, string[]> } } };

        if (exception.response?.status === 422 && exception.response.data?.errors) {
            const backendErrors = exception.response.data.errors;
            errors.value = Object.fromEntries(
                Object.entries(backendErrors).map(([key, value]) => [key, value?.[0] ?? 'Champ invalide.']),
            );

            window.$toast?.warning('Le formulaire comporte des erreurs.');
        } else {
            window.$toast?.error('Une erreur est survenue lors de l’export. Réessayez plus tard.');
        }
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <Head v-if="standalone" title="Export des données" />

    <component :is="standalone ? AppLayout : 'div'" v-bind="standalone ? { breadcrumbs } : {}">
        <div class="flex flex-col gap-6" :class="standalone ? '' : 'p-0'">
            <Card>
                <CardHeader>
                    <CardTitle>Préparer un export</CardTitle>
                    <CardDescription>
                        Sélectionnez une table de la base de données, puis choisissez le format d’export souhaité.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div v-if="hasTables" class="space-y-6">
                        <!-- Barre de recherche -->
                        <div>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M21 21l-4.35-4.35M9.5 17A7.5 7.5 0 109.5 2a7.5 7.5 0 000 15z"
                                        />
                                    </svg>
                                </span>
                                <input
                                    id="export-search"
                                    v-model.trim="searchQuery"
                                    type="text"
                                    placeholder="Rechercher une table..."
                                    class="w-full rounded-lg border border-gray-300 py-2 pr-4 pl-10 focus:border-transparent focus:ring-2 focus:ring-primary dark:border-gray-600 dark:bg-gray-800"
                                />
                            </div>
                        </div>

                        <!-- Message si aucun résultat -->
                        <div v-if="!hasVisibleTables" class="text-sm text-gray-500 dark:text-gray-400">
                            Aucun résultat pour "{{ searchQuery }}".
                        </div>

                        <!-- Grille de tables en blocs -->
                        <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <div
                                v-for="table in filteredTables"
                                :key="table"
                                @click="form.table = table"
                                :class="[
                                    'cursor-pointer rounded-xl border-2 p-6 transition-all duration-200 hover:shadow-lg',
                                    form.table === table
                                        ? 'border-primary bg-primary/10 shadow-md dark:bg-primary/20'
                                        : 'border-gray-200 hover:border-primary/50 dark:border-gray-700',
                                ]"
                            >
                                <div class="flex items-center space-x-4">
                                    <div :class="['rounded-lg p-3', form.table === table ? 'bg-primary/20' : 'bg-gray-100 dark:bg-gray-700']">
                                        <svg
                                            class="h-6 w-6"
                                            :class="form.table === table ? 'text-primary' : 'text-gray-600 dark:text-gray-300'"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2zm5 3h8m-8 4h5"
                                            />
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ table }}</h3>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Table de la base de données</p>
                                    </div>
                                    <div v-if="form.table === table" class="text-primary">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                fill-rule="evenodd"
                                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <InputError :message="errors.table" />

                        <!-- Sélection du format -->
                        <div class="flex flex-col gap-2 border-t border-gray-200 pt-6 dark:border-gray-700">
                            <Label for="export-format">Format d'export</Label>
                            <select
                                id="export-format"
                                v-model="form.format"
                                class="h-11 rounded-md border border-border bg-background px-3 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 dark:border-border dark:bg-background"
                            >
                                <option v-for="format in formatOptions" :key="format.value" :value="format.value">
                                    {{ format.label }}
                                </option>
                            </select>
                            <InputError :message="errors.format" />
                        </div>
                    </div>

                    <div
                        v-else
                        class="flex flex-col items-center justify-center gap-4 rounded-md border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground dark:border-border"
                    >
                        <span v-if="loadingOptions">Chargement des options d’export…</span>
                        <span v-else>Aucune table exportable n’a été trouvée. Vérifiez la connexion à la base de données.</span>
                        <Button :disabled="loadingOptions" variant="outline" size="sm" @click="fetchOptions">
                            {{ loadingOptions ? 'Chargement…' : 'Recharger les options' }}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="hasTables">
                <CardHeader>
                    <CardTitle>Détails du format</CardTitle>
                    <CardDescription>
                        Prévisualisez les caractéristiques du format sélectionné pour vous assurer qu’il correspond à votre usage.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div v-if="currentFormat" class="space-y-2">
                        <h3 class="text-lg font-semibold">{{ currentFormat.label }}</h3>
                        <p class="text-sm text-muted-foreground">
                            {{ currentFormat.description }}
                        </p>
                    </div>
                    <div v-else class="text-sm text-muted-foreground">
                        Sélectionnez un format pour afficher plus de détails.
                    </div>
                </CardContent>
            </Card>

            <div v-if="hasTables" class="flex justify-end">
                <Button :disabled="processing" @click="exportData">
                    {{ processing ? 'Export en cours…' : 'Exporter la table' }}
                </Button>
            </div>
        </div>
    </component>
</template>

