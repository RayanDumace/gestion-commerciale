<template>
    <div class="min-h-screen bg-gradient-to-br from-slate-50 to-blue-50">
        <!-- HEADER PRINCIPAL -->
        <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-indigo-700 text-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4 py-6">
                <div class="flex items-center space-x-3 mb-2">
                    <div class="p-2 bg-white/20 rounded-full backdrop-blur-sm">
                        <i class="fas fa-calculator text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold">Écritures Comptables - Production</h1>
                        <p class="text-blue-100 mt-1 text-sm">Gestion et consultation des écritures comptables</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION STATISTIQUES -->
        <div class="max-w-7xl mx-auto px-4 py-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <!-- Carte Achats MP -->
                <div @click="filterByType('serie_lot')"
                    class="group cursor-pointer transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                    <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-green-100 text-xs font-medium">Achats MP</p>
                                <p class="text-2xl font-bold mt-1">{{ stats.achatsMP }}</p>
                            </div>
                            <div
                                class="p-2 bg-white/20 rounded-full backdrop-blur-sm group-hover:bg-white/30 transition-all">
                                <i class="fas fa-boxes text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-green-100 text-xs">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>Écritures d'achat</span>
                        </div>
                    </div>
                </div>

                <!-- Carte Consommation -->
                <div @click="filterByType('ligne_ordre_production')"
                    class="group cursor-pointer transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                    <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-orange-100 text-xs font-medium">Consommation</p>
                                <p class="text-2xl font-bold mt-1">{{ stats.consommation }}</p>
                            </div>
                            <div
                                class="p-2 bg-white/20 rounded-full backdrop-blur-sm group-hover:bg-white/30 transition-all">
                                <i class="fas fa-industry text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-orange-100 text-xs">
                            <i class="fas fa-arrow-down mr-1"></i>
                            <span>Écritures de production</span>
                        </div>
                    </div>
                </div>

                <!-- Carte Sorties Ponctuelles -->
                <div @click="filterByType('sortie_stock_mp')"
                    class="group cursor-pointer transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                    <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-red-100 text-xs font-medium">Sorties Ponctuelles</p>
                                <p class="text-2xl font-bold mt-1">{{ stats.sortiesPonctuelles }}</p>
                            </div>
                            <div
                                class="p-2 bg-white/20 rounded-full backdrop-blur-sm group-hover:bg-white/30 transition-all">
                                <i class="fas fa-arrow-up text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-red-100 text-xs">
                            <i class="fas fa-external-link-alt mr-1"></i>
                            <span>Écritures ponctuelles</span>
                        </div>
                    </div>
                </div>

                <!-- Carte Total -->
                <div @click="filterByType('')"
                    class="group cursor-pointer transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                    <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-lg p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-indigo-100 text-xs font-medium">Total</p>
                                <p class="text-2xl font-bold mt-1">{{ stats.total }}</p>
                            </div>
                            <div
                                class="p-2 bg-white/20 rounded-full backdrop-blur-sm group-hover:bg-white/30 transition-all">
                                <i class="fas fa-chart-line text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-indigo-100 text-xs">
                            <i class="fas fa-list mr-1"></i>
                            <span>Toutes les écritures</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION FILTRES -->
            <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex-1 min-w-48">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            <i class="fas fa-filter mr-1 text-blue-500"></i>
                            Type d'écriture
                        </label>
                        <select v-model="selectedType" @change="loadEcritures"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-sm">
                            <option value="">Tous les types</option>
                            <option value="serie_lot">Achats MP</option>
                            <option value="ligne_ordre_production">Consommation Production</option>
                            <option value="sortie_stock_mp">Sorties Ponctuelles</option>
                        </select>
                    </div>

                    <div class="flex-1 min-w-48">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            <i class="fas fa-calendar mr-1 text-blue-500"></i>
                            Période
                        </label>
                        <div class="flex items-center space-x-2">
                            <input type="date" v-model="dateDebut" @change="loadEcritures"
                                class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-sm">
                            <span class="text-gray-500 font-medium text-xs">à</span>
                            <input type="date" v-model="dateFin" @change="loadEcritures"
                                class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-sm">
                        </div>
                    </div>

                    <div class="flex space-x-2">
                        <button @click="resetFilters"
                            class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-all duration-200 flex items-center space-x-1 text-sm">
                            <i class="fas fa-undo"></i>
                            <span>Réinitialiser</span>
                        </button>
                        <button @click="loadEcritures"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all duration-200 flex items-center space-x-1 text-sm">
                            <i class="fas fa-search"></i>
                            <span>Rechercher</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- SECTION CONTENU -->
            <div class="space-y-4">
                <!-- ÉTAT DE CHARGEMENT -->
                <div v-if="loading" class="bg-white rounded-xl shadow-lg p-8 text-center">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-3"></div>
                    <p class="text-gray-600">Chargement des écritures...</p>
                </div>

                <!-- ÉTAT VIDE -->
                <div v-else-if="ecritures.length === 0" class="bg-white rounded-xl shadow-lg p-8 text-center">
                    <div class="text-gray-400 mb-4">
                        <i class="fas fa-file-invoice text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">Aucune écriture trouvée</h3>
                    <p class="text-gray-500 mb-4">Aucune écriture ne correspond aux critères de recherche</p>
                    <button @click="resetFilters"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all duration-200 text-sm">
                        Voir toutes les écritures
                    </button>
                </div>

                <!-- LISTE DES ÉCRITURES -->
                <div v-else>
                    <!-- RÉSUMÉ DES RÉSULTATS -->
                    <div class="bg-white rounded-xl shadow-lg p-4 mb-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <div class="p-1 bg-blue-100 rounded-lg">
                                    <i class="fas fa-list text-blue-600 text-sm"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-800">Résultats ({{ ecritures.length }} écritures)
                                </h3>
                            </div>
                            <button @click="exportEcritures"
                                class="px-3 py-1 border border-blue-600 text-blue-600 rounded-lg hover:bg-blue-600 hover:text-white transition-all duration-200 flex items-center space-x-1 text-sm">
                                <i class="fas fa-download"></i>
                                <span>Exporter</span>
                            </button>
                        </div>
                    </div>

                    <!-- CARDS DES ÉCRITURES -->
                    <div class="grid gap-4">
                        <div v-for="ecriture in ecritures" :key="ecriture.id"
                            class="group bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">

                            <!-- EN-TÊTE DE LA CARD -->
                            <div class="p-4 border-b border-gray-100">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="p-2 rounded-lg" :class="getTypeBgClass(ecriture.type_source)">
                                            <i class="text-lg" :class="getTypeIcon(ecriture.type_source)"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-lg font-bold text-gray-800">{{ ecriture.numero }}</h4>
                                            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold"
                                                :class="getTypeBadgeClass(ecriture.type_source)">
                                                {{ getTypeLabel(ecriture.type_source) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs text-gray-500 flex items-center space-x-1">
                                            <i class="fas fa-calendar"></i>
                                            <span>{{ formatDate(ecriture.date_ecriture) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CORPS DE LA CARD -->
                            <div class="p-4">
                                <p class="text-gray-700 mb-3 leading-relaxed text-sm">{{ ecriture.libelle }}</p>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xs text-gray-500">Montant:</span>
                                        <span class="text-lg font-bold text-blue-600">{{ formatMontant(ecriture.montant)
                                            }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- DÉTAILS DES LIGNES -->
                            <div class="border-t border-gray-100">
                                <div @click="toggleDetails(ecriture.id)"
                                    class="p-3 cursor-pointer hover:bg-gray-50 transition-colors duration-200">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-2">
                                            <i class="fas fa-list-ul text-gray-400 text-sm"></i>
                                            <span class="font-medium text-gray-700 text-sm">Lignes d'écriture ({{
                                                ecriture.lignes.length }})</span>
                                        </div>
                                        <i class="fas fa-chevron-down text-gray-400 transition-transform duration-200 text-sm"
                                            :class="{ 'rotate-180': expandedDetails.includes(ecriture.id) }"></i>
                                    </div>
                                </div>

                                <div v-if="expandedDetails.includes(ecriture.id)" class="px-4 pb-4 animate-fadeIn">
                                    <div class="bg-gray-50 rounded-lg overflow-hidden">
                                        <div
                                            class="grid grid-cols-4 gap-3 p-3 bg-gray-100 font-semibold text-xs text-gray-700">
                                            <span>Compte</span>
                                            <span class="col-span-2">Libellé</span>
                                            <span class="text-right">Montant</span>
                                        </div>
                                        <div v-for="ligne in ecriture.lignes" :key="ligne.id"
                                            class="grid grid-cols-4 gap-3 p-3 border-t border-gray-200 hover:bg-gray-100 transition-colors">
                                            <span class="font-mono text-xs font-semibold text-gray-600">{{ ligne.compte
                                                }}</span>
                                            <span class="col-span-2 text-xs text-gray-700">{{ ligne.libelle }}</span>
                                            <div class="text-right">
                                                <span v-if="ligne.debit > 0" class="text-red-600 font-semibold text-xs">
                                                    {{ formatMontant(ligne.debit) }}
                                                </span>
                                                <span v-else-if="ligne.credit > 0"
                                                    class="text-green-600 font-semibold text-xs">
                                                    {{ formatMontant(ligne.credit) }}
                                                </span>
                                                <span v-else class="text-gray-400 text-xs">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ACTIONS DE LA CARD -->
                            <div class="p-4 border-t border-gray-100 bg-gray-50 rounded-b-xl">
                                <div class="flex justify-end space-x-2">
                                    <button @click="regenererEcriture(ecriture)" :disabled="regenerating"
                                        class="px-3 py-1 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 disabled:opacity-50 transition-all duration-200 flex items-center space-x-1 text-xs">
                                        <i class="fas fa-sync-alt"></i>
                                        <span>Régénérer</span>
                                    </button>
                                    <button @click="viewDetails(ecriture)"
                                        class="px-3 py-1 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all duration-200 flex items-center space-x-1 text-xs">
                                        <i class="fas fa-eye"></i>
                                        <span>Détails</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL DÉTAILS -->
        <div v-if="selectedEcriture"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50" @click="closeModal">
            <div @click.stop class="bg-white rounded-xl shadow-2xl max-w-sm w-full max-h-80 overflow-y-auto">
                <div class="p-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-gray-800">Détails de l'écriture</h3>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600 transition-colors">
                            <i class="fas fa-times text-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="p-4 space-y-3">
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="font-semibold text-gray-700 text-sm">Numéro:</span>
                        <span class="text-gray-600 text-sm">{{ selectedEcriture.numero }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="font-semibold text-gray-700 text-sm">Date:</span>
                        <span class="text-gray-600 text-sm">{{ formatDate(selectedEcriture.date_ecriture) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="font-semibold text-gray-700 text-sm">Libellé:</span>
                        <span class="text-gray-600 text-sm">{{ selectedEcriture.libelle }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="font-semibold text-gray-700 text-sm">Montant:</span>
                        <span class="text-blue-600 font-bold text-sm">{{ formatMontant(selectedEcriture.montant)
                            }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2">
                        <span class="font-semibold text-gray-700 text-sm">Type:</span>
                        <span class="text-gray-600 text-sm">{{ getTypeLabel(selectedEcriture.type_source) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axiosInstance from '@/lib/axios';

export default {
    name: 'EcrituresProduction',
    data() {
        return {
            ecritures: [],
            loading: false,
            regenerating: false,
            selectedType: '',
            dateDebut: '',
            dateFin: '',
            expandedDetails: [],
            selectedEcriture: null,
            stats: {
                achatsMP: 0,
                consommation: 0,
                sortiesPonctuelles: 0,
                total: 0
            }
        };
    },
    mounted() {
        this.loadEcritures();
        this.loadStats();
    },
    methods: {
        async loadEcritures() {
            this.loading = true;
            try {
                let url = '/ecritures-comptables/production';
                const params = {};

                if (this.selectedType) {
                    params.type_source = this.selectedType;
                }
                if (this.dateDebut) {
                    params.date_debut = this.dateDebut;
                }
                if (this.dateFin) {
                    params.date_fin = this.dateFin;
                }

                const response = await axiosInstance.get(url, { params });
                this.ecritures = response.data;

                // Recharger les statistiques avec les mêmes filtres
                await this.loadStats();
            } catch (error) {
                console.error('Erreur lors du chargement des écritures:', error);
                this.$toast.error('Erreur lors du chargement des écritures');
            } finally {
                this.loading = false;
            }
        },

        async loadStats() {
            try {
                const params = {};
                if (this.dateDebut) {
                    params.date_debut = this.dateDebut;
                }
                if (this.dateFin) {
                    params.date_fin = this.dateFin;
                }

                const [achatsMP, consommation, sortiesPonctuelles] = await Promise.all([
                    axiosInstance.get('/ecritures-comptables/achat-mp', { params }),
                    axiosInstance.get('/ecritures-comptables/consommation-production', { params }),
                    axiosInstance.get('/ecritures-comptables/sorties-ponctuelles', { params })
                ]);

                this.stats = {
                    achatsMP: achatsMP.data.length,
                    consommation: consommation.data.length,
                    sortiesPonctuelles: sortiesPonctuelles.data.length,
                    total: achatsMP.data.length + consommation.data.length + sortiesPonctuelles.data.length
                };
            } catch (error) {
                console.error('Erreur lors du chargement des statistiques:', error);
            }
        },

        filterByType(type) {
            this.selectedType = type;
            this.loadEcritures();
        },

        resetFilters() {
            this.selectedType = '';
            this.dateDebut = '';
            this.dateFin = '';
            this.loadEcritures();
        },

        toggleDetails(ecritureId) {
            const index = this.expandedDetails.indeXAF(ecritureId);
            if (index > -1) {
                this.expandedDetails.splice(index, 1);
            } else {
                this.expandedDetails.push(ecritureId);
            }
        },

        viewDetails(ecriture) {
            this.selectedEcriture = ecriture;
        },

        closeModal() {
            this.selectedEcriture = null;
        },

        async regenererEcriture(ecriture) {
            if (!ecriture.type_source || !ecriture.source_id) {
                this.$toast.warning('Impossible de régénérer cette écriture');
                return;
            }

            this.regenerating = true;
            try {
                await axiosInstance.post('/ecritures-comptables/regenerer', {
                    type_source: ecriture.type_source,
                    source_id: ecriture.source_id
                });

                this.$toast.success('Écriture régénérée avec succès');
                this.loadEcritures();
            } catch (error) {
                console.error('Erreur lors de la régénération:', error);
                this.$toast.error('Erreur lors de la régénération');
            } finally {
                this.regenerating = false;
            }
        },

        exportEcritures() {
            this.$toast.info('Fonctionnalité d\'export à venir');
        },

        formatDate(date) {
            return new Date(date).toLocaleDateString('fr-FR');
        },

        formatMontant(montant) {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'XAF'
            }).format(montant);
        },

        getTypeLabel(type) {
            const labels = {
                'serie_lot': 'Achat MP',
                'ligne_ordre_production': 'Consommation',
                'sortie_stock_mp': 'Sortie Ponctuelle'
            };
            return labels[type] || type;
        },

        getTypeIcon(type) {
            const icons = {
                'serie_lot': 'fas fa-boxes text-green-600',
                'ligne_ordre_production': 'fas fa-industry text-orange-600',
                'sortie_stock_mp': 'fas fa-arrow-up text-red-600'
            };
            return icons[type] || 'fas fa-file text-gray-600';
        },

        getTypeBgClass(type) {
            const classes = {
                'serie_lot': 'bg-green-100',
                'ligne_ordre_production': 'bg-orange-100',
                'sortie_stock_mp': 'bg-red-100'
            };
            return classes[type] || 'bg-gray-100';
        },

        getTypeBadgeClass(type) {
            const classes = {
                'serie_lot': 'bg-green-100 text-green-800',
                'ligne_ordre_production': 'bg-orange-100 text-orange-800',
                'sortie_stock_mp': 'bg-red-100 text-red-800'
            };
            return classes[type] || 'bg-gray-100 text-gray-800';
        }
    }
};
</script>

<style scoped>
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}
</style>