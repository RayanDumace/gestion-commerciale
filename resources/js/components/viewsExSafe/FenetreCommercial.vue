<template>
    <div class="rounded-2xl bg-white p-6 shadow-2xl">
        <h2 class="mb-4 text-xl font-semibold text-indigo-700">
            {{ mode === 'add' ? '🆕 Nouveau commercial' : '✏️ Modifier commercial' }}
        </h2>

        <form @submit.prevent="enregistrer" class="space-y-4">
            <div>
                <label class="mb-1 block font-medium text-gray-700">Code</label>
                <input v-model="form.code" type="text" class="input-style" required />
            </div>
            <div>
                <label class="mb-1 block font-medium text-gray-700">Nom</label>
                <input v-model="form.nom" type="text" class="input-style" required />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="submit" class="btn-primary">{{ mode === 'add' ? 'Enregistrer' : 'Mettre à jour' }}</button>
            </div>
        </form>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { ref, watch } from 'vue';

const props = defineProps({
    mode: String,
    commercial: Object,
});

const emit = defineEmits(['updated']);

const form = ref({
    code: '',
    nom: '',
});

watch(
    () => props.commercial,
    () => {
        if (props.mode === 'edition' && props.commercial) {
            form.value = { ...props.commercial };
        }
    },
    { immediate: true },
);

const enregistrer = async () => {
    if (props.mode === 'add') {
        await axiosInstance.post('/commerciaux', form.value);
        // Réinitialiser le formulaire après l'ajout d'un nouveau commercial
        form.value = {
            code: '',
            nom: '',
        };
    } else {
        await axiosInstance.put(`/commerciaux/${routeIdentifier(props.commercial)}`, form.value);
    }
    emit('updated');
};
</script>

<style module>
@layer utilities {
    .input-style {
        @apply w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none;
    }

    .btn-secondary {
        @apply rounded-xl bg-gray-200 px-4 py-2 text-gray-700 shadow transition-all hover:bg-gray-300;
    }

    .btn-primary {
        @apply rounded-xl bg-indigo-600 px-6 py-2 font-semibold text-white shadow-lg transition-all hover:bg-indigo-700;
    }
}
</style>
