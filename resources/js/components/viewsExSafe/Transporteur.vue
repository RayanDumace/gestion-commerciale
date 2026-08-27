<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">🚛 Gestion des Transporteurs</h1>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_transporteurs }}</div>
                <div class="text-sm text-blue-700">Total transporteurs</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="text-2xl font-bold text-green-600">{{ stats.transporteurs_actifs }}</div>
                <div class="text-sm text-green-700">Transporteurs actifs</div>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <div class="text-2xl font-bold text-yellow-600">{{ stats.livraisons_en_cours }}</div>
                <div class="text-sm text-yellow-700">Livraisons en cours</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                <div class="text-2xl font-bold text-purple-600">{{ stats.bordereaux_associes }}</div>
                <div class="text-sm text-purple-700">Bordereaux associés</div>
            </div>
        </div>

        <!-- Interface principale -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-blue-700">🚛 Gestion des Transporteurs</h3>
                <div class="flex gap-2">
                    <button @click="exporterDonnees"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded transition">
                        📊 Exporter
                    </button>
                    <button @click="ouvrirModalTransporteur()"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        ➕ Nouveau transporteur
                    </button>
                </div>
            </div>

            <!-- Formulaire de création/modification -->
            <form @submit.prevent="sauvegarderTransporteur" class="space-y-6" v-if="showForm">
                <!-- Informations de base -->
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h4 class="text-lg font-semibold text-blue-800 mb-4">📋 Informations de base</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🏢 Nom du transporteur *</label>
                            <input type="text" v-model="formTransporteur.nom" class="input" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📞 Téléphone</label>
                            <input type="text" v-model="formTransporteur.telephone" class="input" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📧 Email</label>
                            <input type="email" v-model="formTransporteur.email" class="input" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">👤 Contact principal</label>
                            <input type="text" v-model="formTransporteur.contact_principal" class="input" />
                        </div>
                    </div>
                </div>

                <!-- Informations géographiques -->
                <div class="bg-green-50 p-4 rounded-lg">
                    <h4 class="text-lg font-semibold text-green-800 mb-4">📍 Informations géographiques</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📍 Adresse</label>
                            <textarea v-model="formTransporteur.adresse" class="input" rows="2"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🏙️ Ville</label>
                            <input type="text" v-model="formTransporteur.ville" class="input" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🌍 Pays</label>
                            <input type="text" v-model="formTransporteur.pays" class="input" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🗺️ Zone géographique</label>
                            <input type="text" v-model="formTransporteur.zone_geographique" class="input" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">🎯 Zones de couverture</label>
                            <input type="text" v-model="formTransporteur.zone_couverture" class="input"
                                placeholder="Zone 1, Zone 2, Zone 3..." />
                            <p class="text-xs text-gray-500 mt-1">Séparez les zones par des virgules</p>
                        </div>
                    </div>
                </div>

                <!-- Informations sur les véhicules -->
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <h4 class="text-lg font-semibold text-yellow-800 mb-4">🚚 Informations sur les véhicules</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🚛 Type de véhicule</label>
                            <select v-model="formTransporteur.type_vehicule" class="input">
                                <option value="">Sélectionner</option>
                                <option value="camion">Camion</option>
                                <option value="camionnette">Camionnette</option>
                                <option value="pickup">Pickup</option>
                                <option value="moto">Moto</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">⚖️ Capacité de charge
                                (kg)</label>
                            <input type="number" v-model="formTransporteur.capacite_charge" class="input" min="0"
                                step="0.01" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📋 Numéro d'agrément</label>
                            <input type="text" v-model="formTransporteur.numero_agrement" class="input" />
                        </div>
                    </div>
                </div>

                <!-- Informations tarifaires -->
                <div class="bg-purple-50 p-4 rounded-lg">
                    <h4 class="text-lg font-semibold text-purple-800 mb-4">💰 Informations tarifaires</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">💵 Tarif de base (FCFA)</label>
                            <input type="number" v-model="formTransporteur.tarif_base" class="input" min="0"
                                step="0.01" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🛣️ Tarif par km (FCFA)</label>
                            <input type="number" v-model="formTransporteur.tarif_km" class="input" min="0"
                                step="0.01" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">⚖️ Tarif par kg (FCFA)</label>
                            <input type="number" v-model="formTransporteur.tarif_kg" class="input" min="0"
                                step="0.01" />
                        </div>
                    </div>
                </div>

                <!-- Informations supplémentaires -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h4 class="text-lg font-semibold text-gray-800 mb-4">📝 Informations supplémentaires</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                            <select v-model="formTransporteur.actif" class="input">
                                <option :value="true">Actif</option>
                                <option :value="false">Inactif</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date d'agrément</label>
                            <input type="date" v-model="formTransporteur.date_agrement" class="input" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">⏰ Date d'expiration
                                agrément</label>
                            <input type="date" v-model="formTransporteur.date_expiration_agrement" class="input" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">📝 Notes</label>
                            <textarea v-model="formTransporteur.notes" class="input" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="annulerTransporteur"
                        class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded transition">
                        ❌ Annuler
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        💾 {{ isEditing ? 'Modifier' : 'Créer' }} le transporteur
                    </button>
                </div>
            </form>
        </div>

        <!-- Liste des transporteurs -->
        <div class="mt-6 bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold mb-4 text-blue-700">📋 Liste des transporteurs</h3>

            <!-- Filtres avancés -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">🔍 Recherche</label>
                    <input type="text" v-model="filtres.recherche" @input="rechercheDynamique" class="input"
                        placeholder="Nom, téléphone, email..." />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                    <select v-model="filtres.statut" @change="rechercheDynamique" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">🗺️ Zone</label>
                    <select v-model="filtres.zone" @change="rechercheDynamique" class="input">
                        <option value="">Toutes les zones</option>
                        <option v-for="zone in zonesDisponibles" :key="zone" :value="zone">{{ zone }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">🚛 Type véhicule</label>
                    <select v-model="filtres.type_vehicule" @change="rechercheDynamique" class="input">
                        <option value="">Tous les types</option>
                        <option value="camion">Camion</option>
                        <option value="camionnette">Camionnette</option>
                        <option value="pickup">Pickup</option>
                        <option value="moto">Moto</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
            </div>

            <!-- Tableau des transporteurs -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Transporteur</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Contact</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Zone/Véhicule</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Tarifs</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="transporteur in transporteurs" :key="transporteur.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ transporteur.nom }}</div>
                                <div class="text-sm text-gray-500">{{ transporteur.adresse_complete }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ transporteur.contact_formate }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ transporteur.zone_geographique || 'Non définie' }}
                                </div>
                                <div class="text-sm text-gray-500">{{ transporteur.type_vehicule || 'Non défini' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ formatMontant(transporteur.tarif_base) }} FCFA
                                </div>
                                <div class="text-sm text-gray-500">{{ transporteur.tarif_km }} FCFA/km</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    :class="transporteur.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ transporteur.actif ? 'Actif' : 'Inactif' }}
                                </span>
                                <div v-if="transporteur.statut_agrement" class="text-xs text-gray-500 mt-1">
                                    {{ transporteur.statut_agrement }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button @click="editerTransporteur(transporteur)"
                                    class="text-blue-600 hover:text-blue-900 mr-3">✏️</button>
                                <button @click="voirDetails(transporteur)"
                                    class="text-green-600 hover:text-green-900 mr-3">👁️</button>
                                <button @click="calculerTarif(transporteur)"
                                    class="text-purple-600 hover:text-purple-900 mr-3">💰</button>
                                <button @click="supprimerTransporteur(transporteur)"
                                    class="text-red-600 hover:text-red-900">🗑️</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-4 flex justify-between items-center">
                <div class="text-sm text-gray-700">
                    Affichage de {{ pagination.from }} à {{ pagination.to }} sur {{ pagination.total }} transporteurs
                </div>
                <div class="flex space-x-2">
                    <button @click="pagePrecedente" :disabled="pagination.current_page === 1"
                        class="px-3 py-1 border rounded disabled:opacity-50">
                        Précédent
                    </button>
                    <span class="px-3 py-1">{{ pagination.current_page }} / {{ pagination.last_page }}</span>
                    <button @click="pageSuivante" :disabled="pagination.current_page === pagination.last_page"
                        class="px-3 py-1 border rounded disabled:opacity-50">
                        Suivant
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de détails -->
        <div v-if="showDetailsModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-blue-700">👁️ Détails du transporteur</h3>
                        <button @click="fermerDetailsModal" class="text-gray-500 hover:text-gray-700">
                            ✕
                        </button>
                    </div>

                    <div v-if="transporteurSelectionne" class="space-y-6">
                        <!-- Informations de base -->
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <h4 class="text-lg font-semibold text-blue-800 mb-3">📋 Informations de base</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🏢 Nom</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.nom }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📞 Téléphone</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.telephone || 'Non  renseigne' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📧 Email</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.email || 'Non renseigne'
                                    }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">👤 Contact principal</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.contact_principal ||
                                        'Non renseigné' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations géographiques -->
                        <div class="bg-green-50 p-4 rounded-lg">
                            <h4 class="text-lg font-semibold text-green-800 mb-3">📍 Informations géographiques</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📍 Adresse</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.adresse || 'Non renseignée' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🏙️ Ville</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.ville || 'Non renseignée' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🌍 Pays</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.pays || 'Non renseigné'
                                        }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🗺️ Zone géographique</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.zone_geographique ||
                                        'Non renseignée' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations sur les véhicules -->
                        <div class="bg-yellow-50 p-4 rounded-lg">
                            <h4 class="text-lg font-semibold text-yellow-800 mb-3">🚚 Informations sur les véhicules
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🚛 Type de véhicule</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.type_vehicule || 'Non défini' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">⚖️ Capacité de charge</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.capacite_charge || 0 }}
                                        kg</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📋 Numéro d'agrément</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.numero_agrement || 'Non  renseigné' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations tarifaires -->
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <h4 class="text-lg font-semibold text-purple-800 mb-3">💰 Informations tarifaires</h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">💵 Tarif de base</label>
                                    <p class="text-sm text-gray-900">{{
                                        formatMontant(transporteurSelectionne.tarif_base) }} FCFA</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🛣️ Tarif par km</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.tarif_km || 0 }} FCFA
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">⚖️ Tarif par kg</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.tarif_kg || 0 }} FCFA
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Statistiques -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">📊 Statistiques</h4>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                <div>
                                    <span class="text-gray-600 text-sm">Livraisons totales:</span>
                                    <span class="font-medium">{{ transporteurSelectionne.livraisons_count || 0 }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-600 text-sm">Bordereaux associés:</span>
                                    <span class="font-medium">{{ transporteurSelectionne.bordereaux_count || 0 }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-600 text-sm">Taux de réussite:</span>
                                    <span class="font-medium">{{
                                        transporteurSelectionne.stats?.performance?.taux_reussite || 0 }}%</span>
                                </div>
                                <div>
                                    <span class="text-gray-600 text-sm">Statut agrément:</span>
                                    <span class="font-medium">{{ transporteurSelectionne.stats?.statut_agrement || 'Non renseigné' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de calcul de tarif -->
        <div v-if="showTarifModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-purple-700">💰 Calcul de tarif</h3>
                        <button @click="fermerTarifModal" class="text-gray-500 hover:text-gray-700">
                            ✕
                        </button>
                    </div>

                    <div v-if="transporteurTarif" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🚛 Transporteur</label>
                            <p class="text-sm text-gray-900">{{ transporteurTarif.nom }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🛣️ Distance (km)</label>
                            <input type="number" v-model="tarifForm.distance" class="input" min="0" step="0.1" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">⚖️ Poids (kg)</label>
                            <input type="number" v-model="tarifForm.poids" class="input" min="0" step="0.1" />
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button @click="fermerTarifModal"
                                class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded transition">
                                Annuler
                            </button>
                            <button @click="calculerTarifFinal"
                                class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded transition">
                                Calculer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, computed } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

// Types
interface Transporteur {
    id: number
    nom: string
    adresse?: string
    telephone?: string
    email?: string
    contact_principal?: string
    numero_agrement?: string
    actif: boolean
    livraisons_count?: number
    bordereaux_count?: number
    ville?: string
    pays?: string
    zone_geographique?: string
    zone_couverture?: string
    type_vehicule?: string
    capacite_charge?: number
    tarif_base?: number
    tarif_km?: number
    tarif_kg?: number
    date_agrement?: string
    date_expiration_agrement?: string
    notes?: string
    created_at?: string
    updated_at?: string
    stats?: any
    adresse_complete?: string
    contact_formate?: string
    statut_agrement?: string
}

interface Filtres {
    recherche: string
    statut: string
    zone: string
    type_vehicule: string
}

interface Pagination {
    current_page: number
    last_page: number
    total: number
    from: number
    to: number
}

interface Stats {
    total_transporteurs: number
    transporteurs_actifs: number
    livraisons_en_cours: number
    bordereaux_associes: number
}

interface FormTransporteur {
    id: number | null
    nom: string
    adresse: string
    telephone: string
    email: string
    contact_principal: string
    numero_agrement: string
    actif: boolean
    ville: string
    pays: string
    zone_geographique: string
    zone_couverture: string
    type_vehicule: string
    capacite_charge: number
    tarif_base: number
    tarif_km: number
    tarif_kg: number
    date_agrement: string
    date_expiration_agrement: string
    notes: string
}

// État réactif
const transporteurs = ref<Transporteur[]>([])
const showForm = ref(false)
const showDetailsModal = ref(false)
const showTarifModal = ref(false)
const isEditing = ref(false)
const transporteurSelectionne = ref<Transporteur | null>(null)
const transporteurTarif = ref<Transporteur | null>(null)

// Filtres
const filtres = reactive<Filtres>({
    recherche: '',
    statut: '',
    zone: '',
    type_vehicule: ''
})

// Pagination
const pagination = reactive<Pagination>({
    current_page: 1,
    last_page: 1,
    total: 0,
    from: 0,
    to: 0
})

// Statistiques
const stats = reactive<Stats>({
    total_transporteurs: 0,
    transporteurs_actifs: 0,
    livraisons_en_cours: 0,
    bordereaux_associes: 0
})

// Formulaire
const formTransporteur = reactive<FormTransporteur>({
    id: null,
    nom: '',
    adresse: '',
    telephone: '',
    email: '',
    contact_principal: '',
    numero_agrement: '',
    actif: true,
    ville: '',
    pays: 'Burkina Faso',
    zone_geographique: '',
    zone_couverture: '',
    type_vehicule: '',
    capacite_charge: 0,
    tarif_base: 0,
    tarif_km: 0,
    tarif_kg: 0,
    date_agrement: '',
    date_expiration_agrement: '',
    notes: ''
})

// Formulaire de tarif
const tarifForm = reactive({
    distance: 0,
    poids: 0
})

// Zones disponibles
const zonesDisponibles = computed(() => {
    const zones = new Set<string>()
    transporteurs.value.forEach(t => {
        if (t.zone_geographique) {
            zones.add(t.zone_geographique)
        }
    })
    return Array.from(zones).sort()
})

// Méthodes
const ouvrirModalTransporteur = () => {
    showForm.value = true
    isEditing.value = false
    reinitialiserFormulaire()
}

const reinitialiserFormulaire = () => {
    Object.assign(formTransporteur, {
        id: null,
        nom: '',
        adresse: '',
        telephone: '',
        email: '',
        contact_principal: '',
        numero_agrement: '',
        actif: true,
        ville: '',
        pays: 'Burkina Faso',
        zone_geographique: '',
        zone_couverture: '',
        type_vehicule: '',
        capacite_charge: 0,
        tarif_base: 0,
        tarif_km: 0,
        tarif_kg: 0,
        date_agrement: '',
        date_expiration_agrement: '',
        notes: ''
    })
}

const editerTransporteur = (transporteur: Transporteur) => {
    isEditing.value = true
    showForm.value = true
    Object.assign(formTransporteur, transporteur)
}

const annulerTransporteur = () => {
    showForm.value = false
    reinitialiserFormulaire()
}

const sauvegarderTransporteur = async () => {
    try {
        if (isEditing.value && formTransporteur.id) {
            await axiosInstance.put(`/transporteurs/${formTransporteur.id}`, formTransporteur)
            alert('Transporteur modifié avec succès!')
        } else {
            await axiosInstance.post('/transporteurs', formTransporteur)
            alert('Transporteur créé avec succès!')
        }

        await chargerDonnees()
        annulerTransporteur()
    } catch (error: any) {
        console.error('Erreur lors de la sauvegarde:', error)
        const message = error.response?.data?.error || 'Erreur lors de la sauvegarde du transporteur'
        alert(message)
    }
}

const supprimerTransporteur = async (transporteur: Transporteur) => {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer le transporteur "${transporteur.nom}" ?`)) {
        return
    }

    try {
        await axiosInstance.delete(`/transporteurs/${transporteur.id}`)
        alert('Transporteur supprimé avec succès!')
        await chargerDonnees()
    } catch (error: any) {
        console.error('Erreur lors de la suppression:', error)
        const message = error.response?.data?.error || 'Erreur lors de la suppression du transporteur'
        alert(message)
    }
}

const voirDetails = async (transporteur: Transporteur) => {
    try {
        const response = await axiosInstance.get(`/transporteurs/${transporteur.id}`)
        transporteurSelectionne.value = response.data
        showDetailsModal.value = true
    } catch (error: any) {
        console.error('Erreur lors du chargement des détails:', error)
        alert('Erreur lors du chargement des détails du transporteur')
    }
}

const fermerDetailsModal = () => {
    showDetailsModal.value = false
    transporteurSelectionne.value = null
}

const calculerTarif = (transporteur: Transporteur) => {
    transporteurTarif.value = transporteur
    showTarifModal.value = true
}

const fermerTarifModal = () => {
    showTarifModal.value = false
    transporteurTarif.value = null
    tarifForm.distance = 0
    tarifForm.poids = 0
}

const calculerTarifFinal = async () => {
    if (!transporteurTarif.value) return

    try {
        const response = await axiosInstance.post(`/transporteurs/${transporteurTarif.value.id}/calculer-tarif`, tarifForm)
        const resultat = response.data

        alert(`Tarif calculé pour ${transporteurTarif.value.nom}:\n` +
            `Distance: ${resultat.distance} km\n` +
            `Poids: ${resultat.poids} kg\n` +
            `Tarif total: ${formatMontant(resultat.tarif_calcule)} FCFA`)

        fermerTarifModal()
    } catch (error: any) {
        console.error('Erreur lors du calcul du tarif:', error)
        alert('Erreur lors du calcul du tarif')
    }
}

const exporterDonnees = async () => {
    try {
        const response = await axiosInstance.get('/transporteurs/export', {
            params: {
                format: 'json',
                recherche: filtres.recherche,
                statut: filtres.statut,
                zone: filtres.zone,
                type_vehicule: filtres.type_vehicule
            }
        })

        // Créer un fichier de téléchargement
        const dataStr = JSON.stringify(response.data, null, 2)
        const dataBlob = new Blob([dataStr], { type: 'application/json' })
        const url = URL.createObjectURL(dataBlob)
        const link = document.createElement('a')
        link.href = url
        link.download = 'transporteurs.json'
        link.click()
        URL.revokeObjectURL(url)

        alert('Export terminé avec succès!')
    } catch (error: any) {
        console.error('Erreur lors de l\'export:', error)
        alert('Erreur lors de l\'export des données')
    }
}

// Timer pour la recherche dynamique
let searchTimer: number | null = null

const rechercheDynamique = () => {
    if (searchTimer) {
        clearTimeout(searchTimer)
    }

    searchTimer = setTimeout(() => {
        pagination.current_page = 1
        chargerDonnees()
    }, 300)
}

const pagePrecedente = async () => {
    if (pagination.current_page > 1) {
        pagination.current_page--
        await chargerDonnees()
    }
}

const pageSuivante = async () => {
    if (pagination.current_page < pagination.last_page) {
        pagination.current_page++
        await chargerDonnees()
    }
}

const chargerDonnees = async () => {
    try {
        const params = {
            page: pagination.current_page,
            recherche: filtres.recherche,
            statut: filtres.statut,
            zone: filtres.zone,
            type_vehicule: filtres.type_vehicule
        }

        const response = await axiosInstance.get('/transporteurs', { params })
        transporteurs.value = response.data.data || response.data

        if (response.data.meta) {
            Object.assign(pagination, response.data.meta)
        }

        const statsRes = await axiosInstance.get('/transporteurs/statistiques')
        Object.assign(stats, statsRes.data)

    } catch (error: any) {
        console.error('Erreur lors du chargement des données:', error)
        const message = error.response?.data?.error || 'Erreur lors du chargement des données'
        alert(message)
    }
}

const formatMontant = (montant: number | undefined): string => {
    return new Intl.NumberFormat('fr-FR').format(montant || 0)
}

// Chargement initial
onMounted(async () => {
    await chargerDonnees()
})
</script>

<style module>
.input {
    @apply w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500;
}
</style>
