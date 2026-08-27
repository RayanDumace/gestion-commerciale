<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface BillingFormat {
    id: number;
    name: string;
    code: string;
    paper_width_mm: number;
    paper_height_mm: number | null;
    margin_top: number;
    margin_bottom: number;
    margin_left: number;
    margin_right: number;
    font_size: number;
    show_table_border: boolean;
    type: string;
    template_type: string;
    header_template: string | null;
    footer_template: string | null;
    body_template: string | null;
    is_default: boolean;
}

const props = defineProps<{
    formats: BillingFormat[];
    headersAvailable: string[];
    footersAvailable: string[];
    editingId: number | null;
    formData: BillingFormat | null;
}>();

const breadcrumbItems = [
    { title: 'Paramétrage', href: '#' },
    { title: 'Format de facturation', href: route('settings.billing-formats.index') },
];

const showForm = computed(() => props.editingId !== null || props.formData !== null);

const defaultForm = (): Record<string, unknown> => ({
    name: '',
    code: '',
    paper_width_mm: 210,
    paper_height_mm: 297,
    margin_top: 10,
    margin_bottom: 10,
    margin_left: 8,
    margin_right: 8,
    font_size: 10,
    show_table_border: true,
    type: 'page',
    template_type: 'modular',
    header_template: 'classique',
    footer_template: 'simple',
    body_template: null,
    is_default: false,
});

const form = useForm(
    props.formData
        ? { ...defaultForm(), ...props.formData }
        : defaultForm()
);

const openPreview = (formatId: number) => {
    const url = `${route('settings.billing-formats.preview')}?format_id=${formatId}`;
    window.open(url, '_blank', 'noopener');
};

const setAsDefault = (formatId: number) => {
    router.post(route('settings.billing-formats.set-default', { billing_format: formatId }), {}, { preserveScroll: true });
};

const deleteFormat = (formatId: number) => {
    if (!confirm('Supprimer ce format ?')) return;
    router.delete(route('settings.billing-formats.destroy', { billing_format: formatId }), { preserveScroll: true });
};

const submit = () => {
    if (props.editingId) {
        form.put(route('settings.billing-formats.update', { billing_format: props.editingId }), { preserveScroll: true });
    } else {
        form.post(route('settings.billing-formats.store'), { preserveScroll: true });
    }
};

const cancelEdit = () => {
    router.visit(route('settings.billing-formats.index'));
};

const templateLabel = (f: BillingFormat) => {
    if (f.template_type === 'modular') {
        return `Modulaire (${f.header_template || '-'} / ${f.footer_template || '-'})`;
    }
    return 'Complet';
};

const page = usePage();
const flashSuccess = computed(() => (page.props as { flash?: { success?: string } }).flash?.success);
const flashError = computed(() => (page.props as { flash?: { error?: string } }).flash?.error);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Format de facturation" />

        <div class="mx-auto max-w-6xl space-y-6 px-4 py-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Format de facturation</h1>
                    <p class="mt-1 text-sm text-gray-600">
                        Gérer les formats d'impression des factures et tickets (A4, ticket 80mm, 58mm, reçu bancaire).
                    </p>
                </div>
                <Link
                    v-if="!showForm"
                    :href="route('settings.billing-formats.create')"
                    class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow hover:bg-blue-700"
                >
                    Nouveau format
                </Link>
            </div>

            <div v-if="form.recentlySuccessful || flashSuccess" class="rounded-lg bg-green-50 p-4 text-green-800">
                {{ flashSuccess || 'Enregistré.' }}
            </div>
            <div v-if="flashError" class="rounded-lg bg-red-50 p-4 text-red-800">
                {{ flashError }}
            </div>

            <!-- Formulaire création / édition -->
            <div v-if="showForm" class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="mb-6 text-lg font-semibold text-gray-900">
                    {{ editingId ? 'Modifier le format' : 'Nouveau format' }}
                </h2>
                <form @submit.prevent="submit" class="space-y-8">
                    <div>
                        <h3 class="mb-4 border-b pb-2 text-sm font-medium text-gray-700">Format papier</h3>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label for="name">Nom</Label>
                                <Input id="name" v-model="form.name" class="mt-1 w-full" required />
                                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <Label for="code">Code</Label>
                                <Input id="code" v-model="form.code" class="mt-1 w-full" required placeholder="ex: A4, POS80" />
                                <p v-if="form.errors.code" class="mt-1 text-sm text-red-600">{{ form.errors.code }}</p>
                            </div>
                            <div>
                                <Label for="paper_width_mm">Largeur (mm)</Label>
                                <Input id="paper_width_mm" v-model.number="form.paper_width_mm" type="number" min="1" class="mt-1 w-full" />
                                <p v-if="form.errors.paper_width_mm" class="mt-1 text-sm text-red-600">{{ form.errors.paper_width_mm }}</p>
                            </div>
                            <div>
                                <Label for="paper_height_mm">Hauteur (mm, vide = auto pour ticket)</Label>
                                <Input id="paper_height_mm" v-model="form.paper_height_mm" type="number" min="0" class="mt-1 w-full" placeholder="Optionnel" />
                                <p v-if="form.errors.paper_height_mm" class="mt-1 text-sm text-red-600">{{ form.errors.paper_height_mm }}</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-4 border-b pb-2 text-sm font-medium text-gray-700">Mise en page</h3>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <Label>Marge haut (mm)</Label>
                                <Input v-model.number="form.margin_top" type="number" min="0" class="mt-1 w-full" />
                            </div>
                            <div>
                                <Label>Marge bas (mm)</Label>
                                <Input v-model.number="form.margin_bottom" type="number" min="0" class="mt-1 w-full" />
                            </div>
                            <div>
                                <Label>Marge gauche (mm)</Label>
                                <Input v-model.number="form.margin_left" type="number" min="0" class="mt-1 w-full" />
                            </div>
                            <div>
                                <Label>Marge droite (mm)</Label>
                                <Input v-model.number="form.margin_right" type="number" min="0" class="mt-1 w-full" />
                            </div>
                        </div>
                        <div class="mt-4 flex gap-6">
                            <div>
                                <Label>Taille police (px)</Label>
                                <Input v-model.number="form.font_size" type="number" min="6" max="24" class="mt-1 w-24" />
                            </div>
                            <label class="flex items-center gap-2 pt-8">
                                <input v-model="form.show_table_border" type="checkbox" class="rounded border-gray-300" />
                                <span class="text-sm text-gray-700">Bordures tableau</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-4 border-b pb-2 text-sm font-medium text-gray-700">Type de modèle</h3>
                        <div class="flex gap-6">
                            <label class="flex items-center gap-2">
                                <input v-model="form.type" type="radio" value="page" />
                                <span>Page (A4)</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input v-model="form.type" type="radio" value="ticket" />
                                <span>Ticket (POS)</span>
                            </label>
                        </div>
                        <div class="mt-4 flex gap-6">
                            <label class="flex items-center gap-2">
                                <input v-model="form.template_type" type="radio" value="modular" />
                                <span>Modulaire (Header + Corps + Footer)</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input v-model="form.template_type" type="radio" value="full" />
                                <span>Modèle complet</span>
                            </label>
                        </div>
                    </div>

                    <div v-if="form.template_type === 'modular'" class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label>Modèle d'en-tête</Label>
                            <select v-model="form.header_template" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
                                <option v-for="h in headersAvailable" :key="h" :value="h">{{ h }}</option>
                            </select>
                        </div>
                        <div>
                            <Label>Modèle de pied de page</Label>
                            <select v-model="form.footer_template" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
                                <option v-for="f in footersAvailable" :key="f" :value="f">{{ f }}</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2">
                        <input v-model="form.is_default" type="checkbox" class="rounded border-gray-300" />
                        <span class="text-sm text-gray-700">Format par défaut</span>
                    </label>

                    <div class="flex gap-3 border-t pt-6">
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Enregistrement...' : (editingId ? 'Mettre à jour' : 'Créer') }}
                        </Button>
                        <Button type="button" variant="outline" @click="cancelEdit">Annuler</Button>
                    </div>
                </form>
            </div>

            <!-- Liste des formats -->
            <div v-if="!showForm" class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Nom</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Code</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Largeur</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Hauteur</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Template</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Défaut</th>
                            <th class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="f in formats" :key="f.id" class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-900">{{ f.name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ f.code }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ f.paper_width_mm }} mm</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ f.paper_height_mm ?? 'auto' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ f.type }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ templateLabel(f) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span v-if="f.is_default" class="rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Défaut</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                <Link
                                    :href="route('settings.billing-formats.edit', { billing_format: f.id })"
                                    class="text-blue-600 hover:underline"
                                >Modifier</Link>
                                <button
                                    v-if="!f.is_default"
                                    type="button"
                                    class="ml-3 text-gray-600 hover:underline"
                                    @click="setAsDefault(f.id)"
                                >Définir défaut</button>
                                <button
                                    type="button"
                                    class="ml-3 text-gray-600 hover:underline"
                                    @click="openPreview(f.id)"
                                >Aperçu</button>
                                <button
                                    type="button"
                                    class="ml-3 text-red-600 hover:underline"
                                    :disabled="formats.length <= 1"
                                    @click="deleteFormat(f.id)"
                                >Supprimer</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="formats.length === 0" class="p-6 text-center text-gray-500">Aucun format. Créez-en un pour commencer.</p>
            </div>
        </div>
    </AppLayout>
</template>
