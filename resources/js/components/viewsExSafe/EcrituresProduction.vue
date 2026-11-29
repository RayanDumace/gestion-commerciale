<template>
    <div class="min-h-screen bg-gradient-to-br from-slate-50 to-blue-50">
        <!-- HEADER PRINCIPAL -->
        <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-indigo-700 text-white shadow-lg">
            <div class="mx-auto max-w-7xl px-4 py-6">
                <div class="mb-2 flex items-center space-x-3">
                    <div class="rounded-full bg-white/20 p-2 backdrop-blur-sm">
                        <i class="fas fa-calculator text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold">Écritures Comptables - Production</h1>
                        <p class="mt-1 text-sm text-blue-100">Gestion et consultation des écritures comptables</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION STATISTIQUES -->
        <div class="mx-auto max-w-7xl px-4 py-6">
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <!-- Carte Achats MP -->
                <div
                    @click="filterByType('serie_lot')"
                    class="group transform cursor-pointer transition-all duration-300 hover:scale-105 hover:shadow-xl"
                >
                    <div class="rounded-lg bg-gradient-to-br from-green-500 to-green-600 p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-green-100">Achats MP</p>
                                <p class="mt-1 text-2xl font-bold">{{ stats.achatsMP }}</p>
                            </div>
                            <div class="rounded-full bg-white/20 p-2 backdrop-blur-sm transition-all group-hover:bg-white/30">
                                <i class="fas fa-boxes text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-xs text-green-100">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>Écritures d'achat</span>
                        </div>
                    </div>
                </div>

                <!-- Carte Consommation -->
                <div
                    @click="filterByType('ligne_ordre_production')"
                    class="group transform cursor-pointer transition-all duration-300 hover:scale-105 hover:shadow-xl"
                >
                    <div class="rounded-lg bg-gradient-to-br from-orange-500 to-orange-600 p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-orange-100">Consommation</p>
                                <p class="mt-1 text-2xl font-bold">{{ stats.consommation }}</p>
                            </div>
                            <div class="rounded-full bg-white/20 p-2 backdrop-blur-sm transition-all group-hover:bg-white/30">
                                <i class="fas fa-industry text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-xs text-orange-100">
                            <i class="fas fa-arrow-down mr-1"></i>
                            <span>Écritures de production</span>
                        </div>
                    </div>
                </div>

                <!-- Carte Sorties Ponctuelles -->
                <div
                    @click="filterByType('sortie_stock_mp')"
                    class="group transform cursor-pointer transition-all duration-300 hover:scale-105 hover:shadow-xl"
                >
                    <div class="rounded-lg bg-gradient-to-br from-red-500 to-red-600 p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-red-100">Sorties Ponctuelles</p>
                                <p class="mt-1 text-2xl font-bold">{{ stats.sortiesPonctuelles }}</p>
                            </div>
                            <div class="rounded-full bg-white/20 p-2 backdrop-blur-sm transition-all group-hover:bg-white/30">
                                <i class="fas fa-arrow-up text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-xs text-red-100">
                            <i class="fas fa-external-link-alt mr-1"></i>
                            <span>Écritures ponctuelles</span>
                        </div>
                    </div>
                </div>

                <!-- Carte Total -->
                <div @click="filterByType('')" class="group transform cursor-pointer transition-all duration-300 hover:scale-105 hover:shadow-xl">
                    <div class="rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-600 p-4 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-indigo-100">Total</p>
                                <p class="mt-1 text-2xl font-bold">{{ stats.total }}</p>
                            </div>
                            <div class="rounded-full bg-white/20 p-2 backdrop-blur-sm transition-all group-hover:bg-white/30">
                                <i class="fas fa-chart-line text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-xs text-indigo-100">
                            <i class="fas fa-list mr-1"></i>
                            <span>Toutes les écritures</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION FILTRES -->
            <div class="mb-6 rounded-xl bg-white p-4 shadow-lg">
                <div class="flex flex-wrap items-center gap-4">
                    <div class="min-w-48 flex-1">
                        <label class="mb-1 block text-xs font-semibold text-gray-700">
                            <i class="fas fa-filter mr-1 text-blue-500"></i>
                            Type d'écriture
                        </label>
                        <select
                            v-model="selectedType"
                            @change="loadEcritures"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm transition-all focus:border-transparent focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="">Tous les types</option>
                            <option value="serie_lot">Achats MP</option>
                            <option value="ligne_ordre_production">Consommation Production</option>
                            <option value="sortie_stock_mp">Sorties Ponctuelles</option>
                        </select>
                    </div>

                    <div class="min-w-48 flex-1">
                        <label class="mb-1 block text-xs font-semibold text-gray-700">
                            <i class="fas fa-calendar mr-1 text-blue-500"></i>
                            Période
                        </label>
                        <div class="flex items-center space-x-2">
                            <input
                                type="date"
                                v-model="dateDebut"
                                @change="loadEcritures"
                                class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm transition-all focus:border-transparent focus:ring-2 focus:ring-blue-500"
                            />
                            <span class="text-xs font-medium text-gray-500">à</span>
                            <input
                                type="date"
                                v-model="dateFin"
                                @change="loadEcritures"
                                class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm transition-all focus:border-transparent focus:ring-2 focus:ring-blue-500"
                            />
                        </div>
                    </div>

                    <div class="flex space-x-2">
                        <button
                            @click="resetFilters"
                            class="flex items-center space-x-1 rounded-lg bg-gray-500 px-4 py-2 text-sm text-white transition-all duration-200 hover:bg-gray-600"
                        >
                            <i class="fas fa-undo"></i>
                            <span>Réinitialiser</span>
                        </button>
                        <button
                            @click="loadEcritures"
                            class="flex items-center space-x-1 rounded-lg bg-blue-600 px-4 py-2 text-sm text-white transition-all duration-200 hover:bg-blue-700"
                        >
                            <i class="fas fa-search"></i>
                            <span>Rechercher</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- SECTION CONTENU -->
            <div class="space-y-4">
                <!-- ÉTAT DE CHARGEMENT -->
                <div v-if="loading" class="rounded-xl bg-white p-8 text-center shadow-lg">
                    <div class="mx-auto mb-3 h-12 w-12 animate-spin rounded-full border-b-2 border-blue-600"></div>
                    <p class="text-gray-600">Chargement des écritures...</p>
                </div>

                <!-- ÉTAT VIDE -->
                <div v-else-if="ecritures.length === 0" class="rounded-xl bg-white p-8 text-center shadow-lg">
                    <div class="mb-4 text-gray-400">
                        <i class="fas fa-file-invoice text-4xl"></i>
                    </div>
                    <h3 class="mb-2 text-xl font-bold text-gray-700">Aucune écriture trouvée</h3>
                    <p class="mb-4 text-gray-500">Aucune écriture ne correspond aux critères de recherche</p>
                    <button
                        @click="resetFilters"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white transition-all duration-200 hover:bg-blue-700"
                    >
                        Voir toutes les écritures
                    </button>
                </div>

                <!-- LISTE DES ÉCRITURES -->
                <div v-else>
                    <!-- RÉSUMÉ DES RÉSULTATS -->
                    <div class="mb-4 rounded-xl bg-white p-4 shadow-lg">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <div class="rounded-lg bg-blue-100 p-1">
                                    <i class="fas fa-list text-sm text-blue-600"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-800">Résultats ({{ ecritures.length }} écritures)</h3>
                            </div>
                            <button
                                @click="exportEcritures"
                                class="flex items-center space-x-1 rounded-lg border border-blue-600 px-3 py-1 text-sm text-blue-600 transition-all duration-200 hover:bg-blue-600 hover:text-white"
                            >
                                <i class="fas fa-download"></i>
                                <span>Exporter</span>
                            </button>
                        </div>
                    </div>

                    <!-- CARDS DES ÉCRITURES -->
                    <div class="grid gap-4">
                        <div
                            v-for="ecriture in ecritures"
                            :key="identifiantEcriture(ecriture)"
                            class="group transform rounded-xl bg-white shadow-lg transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
                        >
                            <!-- EN-TÊTE DE LA CARD -->
                            <div class="border-b border-gray-100 p-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="rounded-lg p-2" :class="getTypeBgClass(ecriture.type_source)">
                                            <i class="text-lg" :class="getTypeIcon(ecriture.type_source)"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-lg font-bold text-gray-800">{{ ecriture.numero }}</h4>
                                            <span
                                                class="inline-block rounded-full px-2 py-1 text-xs font-semibold"
                                                :class="getTypeBadgeClass(ecriture.type_source)"
                                            >
                                                {{ getTypeLabel(ecriture.type_source) }}
                                            </span>
                                            <span
                                                v-if="ecriture.statut"
                                                class="inline-block rounded-full px-2 py-1 text-xs font-semibold"
                                                :class="getStatutBadgeClass(ecriture.statut)"
                                            >
                                                {{ getStatutLabel(ecriture.statut) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="flex items-center space-x-1 text-xs text-gray-500">
                                            <i class="fas fa-calendar"></i>
                                            <span>{{ formatDate(ecriture.date_ecriture) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CORPS DE LA CARD -->
                            <div class="p-4">
                                <p class="mb-3 text-sm leading-relaxed text-gray-700">{{ ecriture.libelle }}</p>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xs text-gray-500">Montant:</span>
                                        <span class="text-lg font-bold text-blue-600">{{ formatMontant(ecriture.montant) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- DÉTAILS DES LIGNES -->
                            <div class="border-t border-gray-100">
                                <div
                                    @click="toggleDetails(identifiantEcriture(ecriture))"
                                    class="cursor-pointer p-3 transition-colors duration-200 hover:bg-gray-50"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-2">
                                            <i class="fas fa-list-ul text-sm text-gray-400"></i>
                                            <span class="text-sm font-medium text-gray-700">Lignes d'écriture ({{ ecriture.lignes.length }})</span>
                                        </div>
                                        <i
                                            class="fas fa-chevron-down text-sm text-gray-400 transition-transform duration-200"
                                            :class="{ 'rotate-180': expandedDetails.includes(identifiantEcriture(ecriture)) }"
                                        ></i>
                                    </div>
                                </div>

                                <div v-if="expandedDetails.includes(ecriture.id)" class="animate-fadeIn px-4 pb-4">
                                    <div class="overflow-hidden rounded-lg bg-gray-50">
                                        <div class="grid grid-cols-4 gap-3 bg-gray-100 p-3 text-xs font-semibold text-gray-700">
                                            <span>Compte</span>
                                            <span class="col-span-2">Libellé</span>
                                            <span class="text-right">Montant</span>
                                        </div>
                                        <div
                                            v-for="ligne in ecriture.lignes"
                                            :key="ligne.id"
                                            class="grid grid-cols-4 gap-3 border-t border-gray-200 p-3 transition-colors hover:bg-gray-100"
                                        >
                                            <span class="font-mono text-xs font-semibold text-gray-600">{{ ligne.compte }}</span>
                                            <span class="col-span-2 text-xs text-gray-700">{{ ligne.libelle }}</span>
                                            <div class="text-right">
                                                <span v-if="ligne.debit > 0" class="text-xs font-semibold text-red-600">
                                                    {{ formatMontant(ligne.debit) }}
                                                </span>
                                                <span v-else-if="ligne.credit > 0" class="text-xs font-semibold text-green-600">
                                                    {{ formatMontant(ligne.credit) }}
                                                </span>
                                                <span v-else class="text-xs text-gray-400">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ACTIONS DE LA CARD -->
                            <div class="rounded-b-xl border-t border-gray-100 bg-gray-50 p-4">
                                <div class="flex justify-end space-x-2">
                                    <button
                                        @click="regenererEcriture(ecriture)"
                                        :disabled="regenerating"
                                        class="flex items-center space-x-1 rounded-lg bg-yellow-500 px-3 py-1 text-xs text-white transition-all duration-200 hover:bg-yellow-600 disabled:opacity-50"
                                    >
                                        <i class="fas fa-sync-alt"></i>
                                        <span>Régénérer</span>
                                    </button>
                                    <button
                                        @click="viewDetails(ecriture)"
                                        class="flex items-center space-x-1 rounded-lg bg-blue-600 px-3 py-1 text-xs text-white transition-all duration-200 hover:bg-blue-700"
                                    >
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
        <div v-if="selectedEcriture" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4" @click="closeModal">
            <div @click.stop class="max-h-80 w-full max-w-sm overflow-y-auto rounded-xl bg-white shadow-2xl">
                <div class="border-b border-gray-200 p-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-gray-800">Détails de l'écriture</h3>
                        <button @click="closeModal" class="text-gray-400 transition-colors hover:text-gray-600">
                            <i class="fas fa-times text-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="space-y-3 p-4">
                    <div class="flex items-center justify-between border-b border-gray-100 py-2">
                        <span class="text-sm font-semibold text-gray-700">Numéro:</span>
                        <span class="text-sm text-gray-600">{{ selectedEcriture.numero }}</span>
                    </div>
                    <div class="flex items-center justify-between border-b border-gray-100 py-2">
                        <span class="text-sm font-semibold text-gray-700">Date:</span>
                        <span class="text-sm text-gray-600">{{ formatDate(selectedEcriture.date_ecriture) }}</span>
                    </div>
                    <div class="flex items-center justify-between border-b border-gray-100 py-2">
                        <span class="text-sm font-semibold text-gray-700">Libellé:</span>
                        <span class="text-sm text-gray-600">{{ selectedEcriture.libelle }}</span>
                    </div>
                    <div class="flex items-center justify-between border-b border-gray-100 py-2">
                        <span class="text-sm font-semibold text-gray-700">Montant:</span>
                        <span class="text-sm font-bold text-blue-600">{{ formatMontant(selectedEcriture.montant) }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-sm font-semibold text-gray-700">Type:</span>
                        <span class="text-sm text-gray-600">{{ getTypeLabel(selectedEcriture.type_source) }}</span>
                    </div>
                    <div v-if="selectedEcriture.statut" class="flex items-center justify-between border-t border-gray-100 py-2">
                        <span class="text-sm font-semibold text-gray-700">Statut:</span>
                        <span class="text-sm text-gray-600">{{ getStatutLabel(selectedEcriture.statut) }}</span>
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
                total: 0,
            },
        };
    },
    mounted() {
        this.loadEcritures();
        this.loadStats();
    },
    methods: {
        identifiantEcriture(ecriture) {
            return ecriture?.uuid || ecriture?.id;
        },

        normaliserStatut(statut) {
            const statuts = {
                valide: 'validé',
                comptabilise: 'comptabilisé',
                annule: 'annulé',
            };
            return statuts[statut] || statut;
        },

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
                const data = response.data?.data ?? response.data ?? [];
                this.ecritures = data.map((ecriture) => ({
                    ...ecriture,
                    statut: this.normaliserStatut(ecriture.statut),
                }));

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
                    axiosInstance.get('/ecritures-comptables/sorties-ponctuelles', { params }),
                ]);

                this.stats = {
                    achatsMP: achatsMP.data.length,
                    consommation: consommation.data.length,
                    sortiesPonctuelles: sortiesPonctuelles.data.length,
                    total: achatsMP.data.length + consommation.data.length + sortiesPonctuelles.data.length,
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
            const index = this.expandedDetails.indexOf(ecritureId);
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
                    source_id: ecriture.source_id,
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
            this.$toast.info("Fonctionnalité d'export à venir");
        },

        formatDate(date) {
            return new Date(date).toLocaleDateString('fr-FR');
        },

        formatMontant(montant) {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'XAF',
            }).format(montant);
        },

        getStatutLabel(statut) {
            const statutNormalise = this.normaliserStatut(statut);
            const labels = {
                brouillon: 'Brouillon',
                'validé': 'Validé',
                'comptabilisé': 'Comptabilisé',
                'annulé': 'Annulé',
            };
            return labels[statutNormalise] || statut;
        },

        getStatutBadgeClass(statut) {
            const statutNormalise = this.normaliserStatut(statut);
            const classes = {
                brouillon: 'bg-yellow-100 text-yellow-800',
                'validé': 'bg-blue-100 text-blue-800',
                'comptabilisé': 'bg-green-100 text-green-800',
                'annulé': 'bg-red-100 text-red-800',
            };
            return classes[statutNormalise] || 'bg-gray-100 text-gray-800';
        },

        getTypeLabel(type) {
            const labels = {
                serie_lot: 'Achat MP',
                ligne_ordre_production: 'Consommation',
                sortie_stock_mp: 'Sortie Ponctuelle',
            };
            return labels[type] || type;
        },

        getTypeIcon(type) {
            const icons = {
                serie_lot: 'fas fa-boxes text-green-600',
                ligne_ordre_production: 'fas fa-industry text-orange-600',
                sortie_stock_mp: 'fas fa-arrow-up text-red-600',
            };
            return icons[type] || 'fas fa-file text-gray-600';
        },

        getTypeBgClass(type) {
            const classes = {
                serie_lot: 'bg-green-100',
                ligne_ordre_production: 'bg-orange-100',
                sortie_stock_mp: 'bg-red-100',
            };
            return classes[type] || 'bg-gray-100';
        },

        getTypeBadgeClass(type) {
            const classes = {
                serie_lot: 'bg-green-100 text-green-800',
                ligne_ordre_production: 'bg-orange-100 text-orange-800',
                sortie_stock_mp: 'bg-red-100 text-red-800',
            };
            return classes[type] || 'bg-gray-100 text-gray-800';
        },
    },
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
