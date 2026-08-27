<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
      <h2 class="text-2xl font-bold text-red-700">Sorties Stock Matières Premières</h2>
      <div class="flex items-center gap-2">
        <button @click="openAdd"
          class="bg-red-500 text-white px-4 py-2 rounded-lg shadow-lg hover:bg-red-600 transition-all">
          ➕ Nouvelle sortie
        </button>
        <div class="relative group">
          <button
            class="bg-gray-200 text-red-700 px-4 py-2 rounded-lg shadow flex items-center gap-1 hover:bg-gray-300 transition-all">
            📊 Exporter ▼
          </button>
          <div
            class="absolute right-0 mt-2 w-32 bg-white border rounded-lg shadow-lg opacity-0 group-hover:opacity-100 group-hover:pointer-events-auto transition-opacity z-10">
            <button @click="exporter('pdf')" class="block w-full text-left px-4 py-2 hover:bg-gray-100">PDF</button>
            <button @click="exporter('csv')" class="block w-full text-left px-4 py-2 hover:bg-gray-100">CSV</button>
            <button @click="exporter('txt')" class="block w-full text-left px-4 py-2 hover:bg-gray-100">TXT</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Filtres -->
    <div class="bg-white p-4 rounded-lg shadow-lg border border-gray-200">
      <h3 class="text-lg font-semibold text-gray-800 mb-4">🔍 Filtres de recherche</h3>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <input v-model="filtre.recherche" placeholder="Recherche référence..."
          class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all" />
        <select v-model="filtre.matiere_premiere"
          class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all">
          <option value="">Toutes les matières premières</option>
          <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
        </select>
        <select v-model="filtre.type_usage"
          class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all">
          <option value="">Tous les types d'usage</option>
          <option value="test">Test/Qualité</option>
          <option value="maintenance">Maintenance</option>
          <option value="formation">Formation</option>
          <option value="bureau">Usage bureau</option>
          <option value="autre">Autre</option>
        </select>
        <input v-model="filtre.date_debut" type="date"
          class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all" />
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-200">
      <table class="w-full">
        <thead>
          <tr class="bg-gradient-to-r from-red-500 to-red-600 text-white">
            <th class="p-4 text-left font-semibold">📋 Référence</th>
            <th class="p-4 text-left font-semibold">🏷️ Matière première</th>
            <th class="p-4 text-left font-semibold">📊 Quantité</th>
            <th class="p-4 text-left font-semibold">🎯 Type d'usage</th>
            <th class="p-4 text-left font-semibold">📅 Date sortie</th>
            <th class="p-4 text-left font-semibold">👤 Responsable</th>
            <th class="p-4 text-left font-semibold">📝 Motif</th>
            <th class="p-4 text-left font-semibold">⚙️ Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="sortie in sortiesFiltres" :key="sortie.id"
            class="border-b border-gray-200 hover:bg-gradient-to-r hover:from-red-50 hover:to-pink-50 transition-all duration-200 cursor-pointer"
            @dblclick="voirDetails(sortie)">
            <td class="p-4">
              <span class="font-mono text-sm bg-red-100 text-red-800 px-2 py-1 rounded">{{
                sortie.reference }}</span>
            </td>
            <td class="p-4 font-medium">{{ sortie.matiere_premiere?.nom }}</td>
            <td class="p-4">
              <span class="font-semibold">{{ sortie.quantite_sortie }}</span>
              <span class="text-sm text-gray-500 ml-1">{{ sortie.matiere_premiere?.unite }}</span>
            </td>
            <td class="p-4">
              <span :class="getTypeUsageClass(sortie.type_usage)"
                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                {{ getTypeUsageLabel(sortie.type_usage) }}
              </span>
            </td>
            <td class="p-4 text-sm text-gray-600">{{ formatDate(sortie.date_sortie) }}</td>
            <td class="p-4 text-sm">{{ sortie.responsable }}</td>
            <td class="p-4 text-sm text-gray-600 max-w-xs truncate">{{ sortie.motif }}</td>
            <td class="p-4">
              <div class="flex space-x-2">
                <button @click="editSortie(sortie)"
                  class="inline-flex items-center px-3 py-1 border border-blue-300 text-blue-700 rounded-md hover:bg-blue-50 transition-colors text-sm">
                  ✏️ Modifier
                </button>
                <button @click="voirDetails(sortie)"
                  class="inline-flex items-center px-3 py-1 border border-green-300 text-green-700 rounded-md hover:bg-green-50 transition-colors text-sm">
                  👁️ Détails
                </button>
                <button @click="confirmDelete(sortie.id)"
                  class="inline-flex items-center px-3 py-1 border border-red-300 text-red-700 rounded-md hover:bg-red-50 transition-colors text-sm">
                  🗑️ Supprimer
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Ajout/Modification -->
    <div v-if="showForm" class="fixed inset-0 flex justify-center items-center bg-black/50 z-50 backdrop-blur-sm">
      <div class="bg-white rounded-xl shadow-2xl w-[800px] max-h-[90vh] overflow-y-auto border border-gray-200">
        <!-- Header du formulaire -->
        <div class="bg-gradient-to-r from-red-500 to-red-600 text-white p-6 rounded-t-xl">
          <h3 class="text-2xl font-bold">{{ editedSortie ? '✏️ Modifier' : '➕ Créer' }} une sortie de stock MP
          </h3>
          <p class="text-red-100 mt-1">Enregistrer une consommation ponctuelle de matière première</p>
        </div>

        <form @submit.prevent="saveSortie" class="p-6 space-y-6">
          <!-- Informations de base -->
          <div class="bg-red-50 p-4 rounded-lg border-l-4 border-red-400">
            <h4 class="text-lg font-semibold text-red-800 mb-4">📋 Informations de base</h4>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Référence *</label>
                <input v-model="form.reference" placeholder="Ex: SORT001"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all"
                  required />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Matière première *</label>
                <select v-model="form.matiere_premiere_id" @change="onMatierePremiereChange"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all"
                  required>
                  <option value="" disabled>-- Sélectionner une MP --</option>
                  <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">
                    {{ mp.nom }} - Stock: {{ mp.stock_actuel || 0 }} {{ mp.unite }}
                  </option>
                </select>
              </div>
            </div>
          </div>

          <!-- Type de saisie -->
          <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
            <h4 class="text-lg font-semibold text-purple-800 mb-4">⚙️ Mode de saisie</h4>
            <div class="grid grid-cols-1 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Type de saisie *</label>
                <select 
                  v-model="typeSaisie"
                  @change="if (typeSaisie === 'piece') { form.multiplicateur = 1; } else if (!form.multiplicateur || form.multiplicateur === 1) { form.multiplicateur = 24; }"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                  required>
                  <option value="piece">🔢 Pièce</option>
                  <option value="pack">📦 Pack</option>
                </select>
              </div>

              <!-- Multiplicateur (affiché uniquement si typeSaisie est 'pack') -->
              <div v-if="typeSaisie === 'pack'">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Multiplicateur <span class="text-red-600">*</span>
                </label>
                <input
                  v-model.number="form.multiplicateur"
                  type="number"
                  step="0.01"
                  min="0.01"
                  placeholder="24"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                  required
                />
                <div class="mt-1 text-xs text-gray-500">
                  Ex: 3, 5, 10, 12, 24...
                </div>
              </div>
            </div>
          </div>

          <!-- Quantité et type d'usage -->
          <div class="bg-orange-50 p-4 rounded-lg border-l-4 border-orange-400">
            <h4 class="text-lg font-semibold text-orange-800 mb-4">📦 Quantité et usage</h4>
            <div class="grid grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Quantité *</label>
                <input v-model.number="form.quantite_sortie" type="number" step="0.01" placeholder="0.00"
                  :max="getStockDisponible()" min="0"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all"
                  required />

                <!-- Affichage de la conversion en temps réel -->
                <div v-if="form.quantite_sortie && typeSaisie === 'pack' && form.multiplicateur" class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2">
                  <p class="text-xs font-semibold text-blue-800">
                    📦 {{ form.quantite_sortie }} pack(s) = {{ quantiteEnPieces.toFixed(2) }} pièces
                  </p>
                </div>
                <div v-else-if="form.quantite_sortie && typeSaisie === 'piece'" class="mt-2 rounded-lg border border-green-200 bg-green-50 p-2">
                  <p class="text-xs font-semibold text-green-800">
                    🔢 {{ form.quantite_sortie }} pièce(s)
                  </p>
                </div>

                <p class="text-xs text-gray-500 mt-1">Stock disponible: {{ getStockDisponible() }} {{ getUnite() }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Type d'usage *</label>
                <select v-model="form.type_usage"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all"
                  required>
                  <option value="">-- Sélectionner --</option>
                  <option value="test">Test/Qualité</option>
                  <option value="maintenance">Maintenance</option>
                  <option value="formation">Formation</option>
                  <option value="bureau">Usage bureau</option>
                  <option value="autre">Autre</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date sortie *</label>
                <input v-model="form.date_sortie" type="date"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all"
                  required />
              </div>
            </div>
          </div>

          <!-- Responsable et motif -->
          <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
            <h4 class="text-lg font-semibold text-blue-800 mb-4">👤 Responsable et motif</h4>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Responsable *</label>
                <input v-model="form.responsable" placeholder="Nom du responsable"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                  required />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Motif détaillé</label>
                <textarea v-model="form.motif" placeholder="Détails sur l'usage de la matière première"
                  class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                  rows="3"></textarea>
              </div>
            </div>
          </div>

          <!-- Boutons d'action -->
          <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
            <button @click="closeForm"
              class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-200 font-medium">
              ❌ Annuler
            </button>
            <button type="submit"
              class="px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white rounded-lg hover:from-red-600 hover:to-red-700 transition-all duration-200 font-medium shadow-lg">
              💾 {{ editedSortie ? 'Modifier' : 'Enregistrer' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

const sorties = ref([])
const matieresPremieres = ref([])

// Variable pour le type de saisie (pack ou pièce)
const typeSaisie = ref('piece') // par défaut en pièce

const form = reactive({
  reference: '',
  matiere_premiere_id: '',
  quantite_sortie: 0,
  multiplicateur: 1, // Par défaut 1 pour pièce, sera mis à 24 si pack
  type_usage: '',
  date_sortie: '',
  responsable: '',
  motif: ''
})

const showForm = ref(false)
const editedSortie = ref(null)

const filtre = reactive({
  recherche: '',
  matiere_premiere: '',
  type_usage: '',
  date_debut: ''
})

// Computed property pour calculer la quantité en pièces
const quantiteEnPieces = computed(() => {
  if (!form.quantite_sortie) return 0
  if (typeSaisie.value === 'pack') {
    const multiplicateur = form.multiplicateur || 24
    return parseFloat(form.quantite_sortie) * multiplicateur
  }
  return parseFloat(form.quantite_sortie)
})

const sortiesFiltres = computed(() => {
  return sorties.value.filter(sortie => {
    // Recherche référence
    const rech = filtre.recherche?.toLowerCase() || ''
    if (rech && !sortie.reference?.toLowerCase().includes(rech)) return false

    // Matière première
    if (filtre.matiere_premiere && String(sortie.matiere_premiere_id) !== String(filtre.matiere_premiere)) return false

    // Type d'usage
    if (filtre.type_usage && sortie.type_usage !== filtre.type_usage) return false

    // Date début
    if (filtre.date_debut && sortie.date_sortie < filtre.date_debut) return false

    return true
  })
})

onMounted(async () => {
  try {
    const [sortiesRes, mps] = await Promise.all([
      axiosInstance.get('/sorties-stock-mp'),
      axiosInstance.get('/matieres-premieres')
    ])
    sorties.value = sortiesRes.data
    matieresPremieres.value = mps.data
  } catch (error) {
    alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message))
  }
})

function openAdd() {
  editedSortie.value = null
  resetForm()
  showForm.value = true
}

function editSortie(sortie) {
  editedSortie.value = sortie
  Object.assign(form, sortie)

  // Formater la date pour l'input de type date
  if (sortie.date_sortie) {
    form.date_sortie = new Date(sortie.date_sortie).toISOString().split('T')[0]
  }

  showForm.value = true
}

function voirDetails(sortie) {
  console.log('Voir détails sortie:', sortie)
}

function onMatierePremiereChange() {
  // Réinitialiser la quantité si la MP change
  form.quantite_sortie = 0
}

function getStockDisponible() {
  if (!form.matiere_premiere_id) return 0
  const mp = matieresPremieres.value.find(m => m.id === form.matiere_premiere_id)
  return mp ? (mp.stock_actuel || 0) : 0
}

function getUnite() {
  if (!form.matiere_premiere_id) return ''
  const mp = matieresPremieres.value.find(m => m.id === form.matiere_premiere_id)
  return mp ? mp.unite : ''
}

function saveSortie() {
  // Validation de la quantité (utiliser la quantité convertie)
  if (quantiteEnPieces.value > getStockDisponible()) {
    const message = typeSaisie.value === 'pack'
      ? `❌ Quantité supérieure au stock disponible ! (${form.quantite_sortie} pack(s) = ${quantiteEnPieces.value} pièces > ${getStockDisponible()} pièces disponibles)`
      : `❌ Quantité supérieure au stock disponible !`
    alert(message)
    return
  }

  // Créer une copie du formulaire avec la quantité convertie si nécessaire
  const dataToSend = { ...form }
  
  // Convertir la quantité en pièces si le type de saisie est "pack"
  if (typeSaisie.value === 'pack') {
    dataToSend.quantite_sortie = quantiteEnPieces.value
    console.log('Conversion:', form.quantite_sortie, 'pack(s) =', quantiteEnPieces.value, 'pièces')
  }

  console.log('Données envoyées:', dataToSend)
  console.log('Type de saisie:', typeSaisie.value)

  const request = editedSortie.value
    ? axiosInstance.put(`/sorties-stock-mp/${editedSortie.value.id}`, dataToSend)
    : axiosInstance.post('/sorties-stock-mp', dataToSend)

  request.then(() => {
    axiosInstance.get('/sorties-stock-mp').then(res => sorties.value = res.data)
    closeForm()
    alert('✅ Sortie enregistrée avec succès !')
  }).catch(err => {
    console.error("Erreur d'enregistrement :", err.response?.data)
    alert("Erreur : " + JSON.stringify(err.response?.data?.errors || err.message))
  })
}

function confirmDelete(id) {
  if (confirm('Supprimer cette sortie de stock ?')) {
    axiosInstance.delete(`/sorties-stock-mp/${id}`).then(() => {
      sorties.value = sorties.value.filter(sortie => sortie.id !== id)
    }).catch(err => {
      alert('Erreur lors de la suppression : ' + (err.response?.data?.message || err.message))
    })
  }
}

function closeForm() {
  showForm.value = false
  resetForm()
}

function resetForm() {
  Object.assign(form, {
    reference: '',
    matiere_premiere_id: '',
    quantite_sortie: 0,
    type_usage: '',
    date_sortie: '',
    responsable: '',
    motif: ''
  })
  // Réinitialiser le type de saisie à "pièce" par défaut
  typeSaisie.value = 'piece'
}

function exporter(format) {
  window.open(getDownloadUrl(`/sorties-stock-mp/export/${format}`), '_blank')
}

function formatDate(date) {
  if (!date) return '-';
  const d = new Date(date);
  return d.toLocaleDateString('fr-FR', { year: 'numeric', month: '2-digit', day: '2-digit' });
}

function getTypeUsageClass(type) {
  switch (type) {
    case 'test': return 'bg-blue-100 text-blue-800';
    case 'maintenance': return 'bg-orange-100 text-orange-800';
    case 'formation': return 'bg-green-100 text-green-800';
    case 'bureau': return 'bg-purple-100 text-purple-800';
    case 'autre': return 'bg-gray-100 text-gray-800';
    default: return 'bg-gray-100 text-gray-800';
  }
}

function getTypeUsageLabel(type) {
  switch (type) {
    case 'test': return 'Test/Qualité';
    case 'maintenance': return 'Maintenance';
    case 'formation': return 'Formation';
    case 'bureau': return 'Usage bureau';
    case 'autre': return 'Autre';
    default: return 'Inconnu';
  }
}
</script>

<style scoped>
th,
td {
  font-size: 0.875rem;
}
</style>
