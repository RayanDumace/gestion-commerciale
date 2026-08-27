<template>
    <div class="p-6 bg-white rounded-2xl shadow-2xl">
        <h2 class="text-xl font-semibold text-indigo-700 mb-4">
            {{ mode === 'add' ? '🆕 Nouveau commercial' : '✏️ Modifier commercial' }}
        </h2>

        <form @submit.prevent="enregistrer" class="space-y-4">
            <div>
                <label class="block text-gray-700 font-medium mb-1">Code</label>
                <input v-model="form.code" type="text" class="input-style" required />
            </div>
            <div>
                <label class="block text-gray-700 font-medium mb-1">Nom</label>
                <input v-model="form.nom" type="text" class="input-style" required />
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="submit" class="btn-primary">{{ mode === 'add' ? 'Enregistrer' : 'Mettre à jour'
                    }}</button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import axiosInstance from '@/lib/axios'

const props = defineProps({
    mode: String,
    commercial: Object
})

const emit = defineEmits(['updated'])

const form = ref({
    code: '',
    nom: ''
})

watch(
    () => props.commercial,
    () => {
        if (props.mode === 'edition' && props.commercial) {
            form.value = { ...props.commercial }
        }
    },
    { immediate: true }
)

const enregistrer = async () => {
    if (props.mode === 'add') {
        await axiosInstance.post('/commerciaux', form.value)
        // Réinitialiser le formulaire après l'ajout d'un nouveau commercial
        form.value = {
            code: '',
            nom: ''
        }
    } else {
        await axiosInstance.put(`/commerciaux/${props.commercial.id}`, form.value)
    }
    emit('updated')
}
</script>

<style module>
@layer utilities {
    .input-style {
        @apply w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-indigo-400 transition-all duration-200;
    }

    .btn-secondary {
        @apply px-4 py-2 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 transition-all shadow;
    }

    .btn-primary {
        @apply px-6 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shadow-lg transition-all;
    }
}
</style>
