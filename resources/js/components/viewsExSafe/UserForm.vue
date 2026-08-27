<template>
    <form @submit.prevent="submit" class="space-y-4">
        <div>
            <p class="text-red-500">Nom reçu : {{ mode }}</p>

            <label class="block text-sm text-gray-700">Nom</label>
            <input v-model="form.nom" class="w-full px-3 py-2 border rounded" required />
        </div>
        <div>
            <label class="block text-sm text-gray-700">Login</label>
            <input v-model="form.login" class="w-full px-3 py-2 border rounded" required />
        </div>
        <div>
            <label class="block text-sm text-gray-700">Mot de passe</label>
            <input v-model="form.password" class="w-full px-3 py-2 border rounded" :required="mode === 'add'"
                type="password" />
        </div>
        <div>
            <label class="block text-sm text-gray-700">Privilège</label>
            <select v-model="form.privilege" class="w-full px-3 py-2 border rounded">
                <option>A</option>
                <option>B</option>
                <option>C</option>
                <option>D</option>
                <option>E</option>
            </select>
        </div>
        <button class="w-full mt-4 bg-green-600 text-white py-2 rounded hover:bg-green-700">Enregistrer</button>
    </form>
</template>

<script setup>
import { reactive, watch } from 'vue'
import axiosInstance from '@/lib/axios'

const props = defineProps({
    mode: String, // 'add' ou 'edit'
    user: {
        type: Object,
        default: () => ({}),
    }  // L'objet utilisateur si en mode 'edit'
})
const emit = defineEmits(['close']) // Événement émis pour fermer le modal

const form = reactive({
    nom: props.user?.name ?? '',
    login: props.user?.login ?? '', // Initialiser vide pour l'ajout
    password: props.user?.password ?? '', // Initialiser vide pour l'ajout ou la modification
    privilege: props.user?.privilege ?? ''
})

// Surveille la prop 'user' pour remplir le formulaire en mode édition
watch(() => props.user, (newUser) => {
    if (newUser) {
        // Utiliser une copie pour ne pas modifier la prop directement
        Object.assign(form, { ...newUser })
        form.password = '' // Ne pas pré-remplir le mot de passe pour des raisons de sécurité
    } else {
        // Réinitialiser le formulaire pour le mode ajout si l'utilisateur est null
        form.nom = ''
        form.login = ''
        form.password = ''
        form.privilege = 'C'
    }
}, { immediate: true }) // Exécuter le watcher immédiatement au montage


function submit() {
    const method = props.mode === 'edit' ? 'put' : 'post'
    // IMPORTANT: Vérifiez que ces URLs correspondent à vos routes Laravel
    const url = props.mode === 'edit' ? `/utilisateurs/${props.user.id}` : '/utilisateurs'

    // Assurez-vous d'envoyer uniquement les champs nécessaires et de ne pas envoyer
    // un mot de passe vide si ce n'est pas voulu en modification
    const dataToSend = { ...form };
    if (props.mode === 'edit' && dataToSend.password === '') {
        delete dataToSend.password; // Ne pas envoyer le champ password s'il est vide en mode édition
    }

    axios[method](url, dataToSend)
        .then(() => {
            emit('close') // Ferme le modal après succès
        })
        .catch(error => {
            console.error("Erreur lors de la soumission du formulaire:", error)
            if (error.response && error.response.status === 422) {
                // Afficher les erreurs de validation du backend
                console.error("Erreurs de validation:", error.response.data.errors)
                alert("Erreur de validation : " + Object.values(error.response.data.errors).flat().join('\n'))
            } else {
                alert("Une erreur est survenue lors de l'enregistrement.")
            }
        })
}
</script>

<style scoped>
/* Les styles sont bien gérés ici */
</style>