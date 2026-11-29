<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import axiosInstance from '@/lib/axios';
import { Head } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

defineProps<{ title?: string }>();

interface UnmappedRecord {
    id: string | number;
    uuid: string | null;
    identifier: string;
    date: string | null;
}

interface UnmappedField {
    field: string;
    target_table: string;
    target_label: string;
    count: number;
    records: UnmappedRecord[];
}

interface UnmappedTable {
    table: string;
    label: string;
    fields: UnmappedField[];
}

interface Mapping {
    table: string;
    field: string;
    record_id: string | number | null;
    record_uuid: string | null;
    target_id: string | number | null;
    target_uuid: string | null;
}

type MappingIdentifier = string | number;

const recordIdentifier = (record: UnmappedRecord): MappingIdentifier => record.uuid ?? record.id;

const loading = ref(false);
const unmappedTables = ref<UnmappedTable[]>([]);
const selectedMapping = ref<Mapping | null>(null);
const availableTargets = ref<Map<string, UnmappedRecord[]>>(new Map());
const searchTarget = ref('');
const bulkMappings = ref<Map<string, Mapping>>(new Map());
const loadingTargets = ref(false);
const hasUnmappedRecords = computed(() => {
    return unmappedTables.value.length > 0;
});

const totalUnmapped = computed(() => {
    return unmappedTables.value.reduce((total, table) => {
        return total + table.fields.reduce((sum, field) => sum + field.count, 0);
    }, 0);
});

const expandedTables = ref<Set<string>>(new Set());
const expandedFields = ref<Set<string>>(new Set());

const fieldExpansionKey = (tableName: string, fieldName: string): string => `${tableName}_${fieldName}`;

const toggleTable = (tableName: string): void => {
    const next = new Set(expandedTables.value);

    if (next.has(tableName)) {
        next.delete(tableName);
    } else {
        next.add(tableName);
    }

    expandedTables.value = next;
};

const toggleField = (tableName: string, fieldName: string): void => {
    const key = fieldExpansionKey(tableName, fieldName);
    const next = new Set(expandedFields.value);

    if (next.has(key)) {
        next.delete(key);
    } else {
        next.add(key);
    }

    expandedFields.value = next;
};

const loadUnmappedRecords = async () => {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/import-mapping/unmapped');
        if (response.data?.success) {
            unmappedTables.value = response.data.tables || [];

            if (expandedTables.value.size === 0 && unmappedTables.value.length > 0) {
                expandedTables.value = new Set([unmappedTables.value[0].table]);
            }

            // Charger automatiquement les catégories et autres tables fréquemment utilisées
            const targetTables = new Set<string>();
            unmappedTables.value.forEach((table) => {
                table.fields.forEach((field) => {
                    targetTables.add(field.target_table);
                });
            });

            // Charger les catégories d'articles, catégories MP et utilisateurs en priorité
            const priorityTables = ['categorie_articles', 'categories_mp', 'users'];
            for (const table of priorityTables) {
                if (targetTables.has(table) && (!availableTargets.value || !availableTargets.value.has(table))) {
                    await loadAvailableTargets(table, '', table);
                }
            }
        } else {
            if (window.$toast) {
                window.$toast.error('Erreur lors du chargement des données');
            }
        }
    } catch (error: any) {
        console.error('Erreur lors du chargement:', error);
        if (window.$toast) {
            window.$toast.error(error?.response?.data?.message || 'Erreur lors du chargement des données');
        }
    } finally {
        loading.value = false;
    }
};

const loadAvailableTargets = async (targetTable: string, search: string = '', key?: string) => {
    const targetKey = key || targetTable;
    loadingTargets.value = true;
    try {
        const response = await axiosInstance.get('/api/import-mapping/targets', {
            params: {
                target_table: targetTable,
                search: search,
            },
        });
        if (response.data?.success) {
            availableTargets.value.set(targetKey, response.data.records || []);
        }
    } catch (error: any) {
        console.error('Erreur lors du chargement des cibles:', error);
        if (window.$toast) {
            window.$toast.error('Erreur lors du chargement des enregistrements disponibles');
        }
    } finally {
        loadingTargets.value = false;
    }
};

const getAvailableTargetsForField = (targetTable: string): UnmappedRecord[] => {
    if (!availableTargets.value) {
        return [];
    }
    return availableTargets.value.get(targetTable) || [];
};

const openMappingModal = async (table: string, field: string, record: UnmappedRecord, targetTable: string) => {
    selectedMapping.value = {
        table,
        field,
        record_id: record.id ?? null,
        record_uuid: record.uuid ?? null,
        target_id: null,
        target_uuid: null,
    };
    searchTarget.value = '';
    if (!availableTargets.value || !availableTargets.value.has(targetTable)) {
        await loadAvailableTargets(targetTable, '', targetTable);
    }
};

const closeMappingModal = () => {
    selectedMapping.value = null;
    searchTarget.value = '';
};

const emit = defineEmits<{
    fermer: [];
    updated: [];
}>();

const updateMapping = async () => {
    if (!selectedMapping.value || (selectedMapping.value.target_uuid === null && selectedMapping.value.target_id === null)) {
        if (window.$toast) {
            window.$toast.warning('Veuillez sélectionner un enregistrement cible');
        }
        return;
    }

    loading.value = true;
    try {
        const response = await axiosInstance.post('/api/import-mapping/update', selectedMapping.value);
        if (response.data?.success) {
            if (window.$toast) {
                window.$toast.success('Mapping mis à jour avec succès');
            }
            closeMappingModal();
            await loadUnmappedRecords();
            emit('updated');
        } else {
            if (window.$toast) {
                window.$toast.error(response.data?.message || 'Erreur lors de la mise à jour');
            }
        }
    } catch (error: any) {
        console.error('Erreur lors de la mise à jour:', error);
        if (window.$toast) {
            window.$toast.error(error?.response?.data?.message || 'Erreur lors de la mise à jour');
        }
    } finally {
        loading.value = false;
    }
};

const addToBulkMapping = (table: string, field: string, record: UnmappedRecord, target: UnmappedRecord | null) => {
    if (!target) return;

    const key = `${table}_${field}_${recordIdentifier(record)}`;
    bulkMappings.value.set(key, {
        table,
        field,
        record_id: record.id ?? null,
        record_uuid: record.uuid ?? null,
        target_id: target.id ?? null,
        target_uuid: target.uuid ?? null,
    });
};

const removeFromBulkMapping = (table: string, field: string, record: UnmappedRecord) => {
    const key = `${table}_${field}_${recordIdentifier(record)}`;
    bulkMappings.value.delete(key);
};

const getBulkMappingTarget = (table: string, field: string, record: UnmappedRecord): MappingIdentifier | null => {
    const key = `${table}_${field}_${recordIdentifier(record)}`;
    const mapping = bulkMappings.value.get(key);

    return mapping?.target_uuid ?? mapping?.target_id ?? null;
};

const handleBulkSelect = (table: string, field: string, targetTable: string, record: UnmappedRecord, event: Event): void => {
    const value = (event.target as HTMLSelectElement).value;
    const target =
        value === '' ? null : (getAvailableTargetsForField(targetTable).find((candidate) => String(recordIdentifier(candidate)) === value) ?? null);

    if (target) {
        addToBulkMapping(table, field, record, target);
    } else {
        removeFromBulkMapping(table, field, record);
    }
};

const selectedTargetIdentifier = (): MappingIdentifier | null => selectedMapping.value?.target_uuid ?? selectedMapping.value?.target_id ?? null;

const selectTarget = (target: UnmappedRecord): void => {
    if (!selectedMapping.value) return;

    selectedMapping.value.target_id = target.id ?? null;
    selectedMapping.value.target_uuid = target.uuid ?? null;
};

const updateBulkMappings = async () => {
    if (bulkMappings.value.size === 0) {
        if (window.$toast) {
            window.$toast.warning('Aucun mapping sélectionné');
        }
        return;
    }

    loading.value = true;
    try {
        const mappings = Array.from(bulkMappings.value.values());
        const response = await axiosInstance.post('/api/import-mapping/update-bulk', {
            mappings,
        });

        if (response.data?.success) {
            if (window.$toast) {
                window.$toast.success(response.data.message || `${response.data.updated} mapping(s) mis à jour avec succès`);
            }
            bulkMappings.value.clear();
            await loadUnmappedRecords();
            emit('updated');
        } else {
            if (window.$toast) {
                window.$toast.error(response.data?.message || 'Erreur lors de la mise à jour en lot');
            }
        }
    } catch (error: any) {
        console.error('Erreur lors de la mise à jour en lot:', error);
        if (window.$toast) {
            window.$toast.error(error?.response?.data?.message || 'Erreur lors de la mise à jour en lot');
        }
    } finally {
        loading.value = false;
    }
};

const handleSearchTarget = async (targetTable: string) => {
    if (selectedMapping.value) {
        await loadAvailableTargets(targetTable, searchTarget.value, targetTable);
    }
};

const handleSelectFocus = async (targetTable: string) => {
    if (availableTargets.value && !availableTargets.value.has(targetTable)) {
        await loadAvailableTargets(targetTable, '', targetTable);
    }
};

onMounted(() => {
    loadUnmappedRecords();
});
</script>

<template>
    <Head title="Correction des mappings d'import" />

    <div class="min-h-screen bg-gradient-to-br from-purple-50 via-blue-50 to-indigo-100">
        <div class="mx-auto max-w-7xl space-y-6 p-6">
            <!-- En-tête -->
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Correction des mappings d'import</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Corrigez les dépendances circulaires entre tables après l'import de données. Les clés étrangères qui n'existaient pas lors de
                    l'import ont été mises à null.
                </p>
            </div>

            <!-- Statistiques -->
            <Card v-if="hasUnmappedRecords">
                <CardHeader>
                    <CardTitle>Enregistrements nécessitant une correction</CardTitle>
                    <CardDescription> {{ totalUnmapped }} enregistrement(s) avec des clés étrangères manquantes </CardDescription>
                </CardHeader>
            </Card>

            <!-- Message si aucun enregistrement -->
            <Card v-if="!loading && !hasUnmappedRecords">
                <CardContent class="py-12 text-center">
                    <div class="mx-auto max-w-md">
                        <svg class="mx-auto h-12 w-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h3 class="mt-4 text-lg font-medium text-gray-900">Aucun mapping à corriger</h3>
                        <p class="mt-2 text-sm text-gray-500">Tous les enregistrements ont leurs clés étrangères correctement mappées.</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Liste des enregistrements non mappés -->
            <div v-if="!loading && hasUnmappedRecords" class="space-y-6">
                <div v-for="table in unmappedTables" :key="table.table">
                    <Card class="overflow-hidden">
                        <CardHeader class="p-0">
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 px-6 py-4 text-left hover:bg-gray-50"
                                :aria-expanded="expandedTables.has(table.table)"
                                @click="toggleTable(table.table)"
                            >
                                <span class="flex flex-wrap items-center gap-3">
                                    <span class="text-lg font-semibold text-gray-900">{{ table.label }}</span>
                                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700">
                                        {{ table.fields.reduce((sum, field) => sum + field.count, 0) }} enregistrement(s) à corriger
                                    </span>
                                </span>
                                <span class="flex shrink-0 items-center gap-2 text-sm text-gray-500">
                                    {{ table.fields.length }} catégorie(s)
                                    <ChevronDown
                                        class="h-5 w-5 text-gray-400 transition-transform"
                                        :class="{ 'rotate-180': expandedTables.has(table.table) }"
                                    />
                                </span>
                            </button>
                        </CardHeader>
                        <CardContent v-show="expandedTables.has(table.table)" class="space-y-3 border-t border-gray-200">
                            <div v-for="field in table.fields" :key="field.field" class="overflow-hidden rounded-lg border border-gray-200">
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between gap-4 px-4 py-3 text-left hover:bg-gray-50"
                                    :aria-expanded="expandedFields.has(fieldExpansionKey(table.table, field.field))"
                                    @click="toggleField(table.table, field.field)"
                                >
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium text-gray-900">{{ field.field }}</span>
                                        <span class="text-sm text-gray-500">Vers {{ field.target_label }}</span>
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                                            {{ field.count }}
                                        </span>
                                    </span>
                                    <ChevronDown
                                        class="h-5 w-5 shrink-0 text-gray-400 transition-transform"
                                        :class="{ 'rotate-180': expandedFields.has(fieldExpansionKey(table.table, field.field)) }"
                                    />
                                </button>

                                <!-- Liste des enregistrements de la catégorie -->
                                <div
                                    v-show="expandedFields.has(fieldExpansionKey(table.table, field.field))"
                                    class="space-y-2 border-t border-gray-200 p-3"
                                >
                                    <div
                                        v-for="record in field.records"
                                        :key="recordIdentifier(record)"
                                        class="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-3 hover:bg-gray-50"
                                    >
                                        <div class="flex-1">
                                            <div class="font-medium text-gray-900">{{ record.identifier }}</div>
                                            <div v-if="record.date" class="text-sm text-gray-500">
                                                Date: {{ new Date(record.date).toLocaleDateString('fr-FR') }}
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <!-- Sélection rapide pour mapping en lot -->
                                            <select
                                                :value="getBulkMappingTarget(table.table, field.field, record)"
                                                @change="handleBulkSelect(table.table, field.field, field.target_table, record, $event)"
                                                @focus="handleSelectFocus(field.target_table)"
                                                class="rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                                            >
                                                <option :value="null">Sélectionner...</option>
                                                <option
                                                    v-for="target in getAvailableTargetsForField(field.target_table)"
                                                    :key="recordIdentifier(target)"
                                                    :value="recordIdentifier(target)"
                                                >
                                                    {{ target.identifier || `ID ${recordIdentifier(target)}` }}
                                                </option>
                                            </select>
                                            <Button
                                                @click="openMappingModal(table.table, field.field, record, field.target_table)"
                                                variant="outline"
                                                size="sm"
                                            >
                                                Voir détails
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Bouton de mise à jour en lot -->
                <Card v-if="bulkMappings.size > 0">
                    <CardContent class="py-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900">{{ bulkMappings.size }} mapping(s) sélectionné(s)</p>
                                <p class="text-sm text-gray-500">Cliquez sur "Appliquer les mappings" pour les mettre à jour</p>
                            </div>
                            <Button @click="updateBulkMappings" :disabled="loading"> Appliquer les mappings </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Chargement -->
            <Card v-if="loading && !hasUnmappedRecords">
                <CardContent class="py-12 text-center">
                    <div class="mx-auto max-w-md">
                        <div class="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-gray-200 border-t-blue-600"></div>
                        <p class="mt-4 text-sm text-gray-500">Chargement des données...</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Bouton de rafraîchissement -->
            <div class="flex justify-end">
                <Button @click="loadUnmappedRecords" :disabled="loading" variant="outline"> Rafraîchir </Button>
            </div>
        </div>

        <!-- Modal de mapping détaillé -->
        <div
            v-if="selectedMapping"
            class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black"
            @click.self="closeMappingModal"
        >
            <div class="mx-4 w-full max-w-2xl rounded-lg bg-white shadow-xl">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">Corriger le mapping</h3>
                    <p class="mt-1 text-sm text-gray-500">Sélectionnez l'enregistrement cible pour remplacer la valeur null</p>
                </div>

                <div class="max-h-96 space-y-4 overflow-y-auto p-6">
                    <!-- Recherche -->
                    <div>
                        <Label for="search">Rechercher</Label>
                        <Input
                            id="search"
                            v-model="searchTarget"
                            @input="
                                handleSearchTarget(
                                    unmappedTables
                                        .find((t) => t.table === selectedMapping.table)
                                        ?.fields.find((f) => f.field === selectedMapping.field)?.target_table || '',
                                )
                            "
                            placeholder="Rechercher par identifiant..."
                            class="mt-1"
                        />
                    </div>

                    <!-- Liste des enregistrements disponibles -->
                    <div v-if="loadingTargets" class="py-8 text-center">
                        <div class="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-gray-200 border-t-blue-600"></div>
                    </div>
                    <div v-else class="space-y-2">
                        <div
                            v-for="target in getAvailableTargetsForField(
                                unmappedTables.find((t) => t.table === selectedMapping.table)?.fields.find((f) => f.field === selectedMapping.field)
                                    ?.target_table || '',
                            )"
                            :key="recordIdentifier(target)"
                            @click="selectTarget(target)"
                            :class="[
                                'cursor-pointer rounded-lg border p-3 transition-colors',
                                selectedTargetIdentifier() === recordIdentifier(target)
                                    ? 'border-blue-500 bg-blue-50'
                                    : 'border-gray-200 hover:bg-gray-50',
                            ]"
                        >
                            <div class="font-medium text-gray-900">{{ target.identifier || `ID ${recordIdentifier(target)}` }}</div>
                            <div v-if="target.date" class="text-sm text-gray-500">Date: {{ new Date(target.date).toLocaleDateString('fr-FR') }}</div>
                        </div>
                        <div
                            v-if="
                                getAvailableTargetsForField(
                                    unmappedTables
                                        .find((t) => t.table === selectedMapping.table)
                                        ?.fields.find((f) => f.field === selectedMapping.field)?.target_table || '',
                                ).length === 0
                            "
                            class="py-8 text-center text-sm text-gray-500"
                        >
                            Aucun enregistrement trouvé
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200 px-6 py-4">
                    <div class="flex justify-end space-x-3">
                        <Button @click="closeMappingModal" variant="outline"> Annuler </Button>
                        <Button @click="updateMapping" :disabled="selectedTargetIdentifier() === null || loading"> Appliquer </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
