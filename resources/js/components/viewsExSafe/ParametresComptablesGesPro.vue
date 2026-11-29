<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Paramètres Comptables GesPro</h1>
                <p class="mt-2 text-gray-600">Configurez les paramètres comptables pour la gestion de production</p>
            </div>

            <!-- Formulaire de configuration -->
            <div class="rounded-lg bg-white p-8 shadow-lg">
                <form @submit.prevent="sauvegarderParametres" class="space-y-8">
                    <!-- Comptes de charges de production -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">💰 Comptes de charges de production</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Consommation matières premières </label>
                                <input
                                    v-model="parametres.compte_consommation_mp"
                                    placeholder="601000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour la consommation de matières premières</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Main d'œuvre directe </label>
                                <input
                                    v-model="parametres.compte_main_oeuvre_directe"
                                    placeholder="641000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour la main d'œuvre directe</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Charges indirectes </label>
                                <input
                                    v-model="parametres.compte_charges_indirectes"
                                    placeholder="602000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour les charges indirectes de production</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Amortissements production </label>
                                <input
                                    v-model="parametres.compte_amortissements_production"
                                    placeholder="681000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour les amortissements liés à la production</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Autres charges production </label>
                                <input
                                    v-model="parametres.compte_autres_charges_production"
                                    placeholder="606000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour les autres charges de production</p>
                            </div>
                        </div>
                    </div>

                    <!-- Comptes de stocks produits -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">📦 Comptes de stocks produits</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Stocks produits finis </label>
                                <input
                                    v-model="parametres.compte_stocks_produits_finis"
                                    placeholder="350000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte d'actif pour les stocks de produits finis</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Stocks produits semi-finis </label>
                                <input
                                    v-model="parametres.compte_stocks_produits_semi_finis"
                                    placeholder="351000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte d'actif pour les stocks de produits semi-finis</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Stocks en cours de production </label>
                                <input
                                    v-model="parametres.compte_stocks_en_cours"
                                    placeholder="352000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte d'actif pour les stocks en cours de production</p>
                            </div>
                        </div>
                    </div>

                    <!-- Comptes de variation de stocks -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">📊 Comptes de variation de stocks</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Variation stocks matières premières </label>
                                <input
                                    v-model="parametres.compte_variation_stocks_mp"
                                    placeholder="603000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges/produits pour la variation des stocks MP</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Variation stocks produits finis </label>
                                <input
                                    v-model="parametres.compte_variation_stocks_pf"
                                    placeholder="703000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges/produits pour la variation des stocks PF</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Variation stocks en cours </label>
                                <input
                                    v-model="parametres.compte_variation_stocks_encours"
                                    placeholder="704000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges/produits pour la variation des stocks en cours</p>
                            </div>
                        </div>
                    </div>

                    <!-- Comptes de coûts de production -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">⚙️ Comptes de coûts de production</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Coûts de production </label>
                                <input
                                    v-model="parametres.compte_couts_production"
                                    placeholder="710000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour les coûts de production</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Coûts de revient </label>
                                <input
                                    v-model="parametres.compte_couts_revient"
                                    placeholder="720000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour les coûts de revient</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Coûts de distribution </label>
                                <input
                                    v-model="parametres.compte_couts_distribution"
                                    placeholder="730000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de charges pour les coûts de distribution</p>
                            </div>
                        </div>
                    </div>

                    <!-- Comptes de produits -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">📈 Comptes de produits</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Ventes de produits finis </label>
                                <input
                                    v-model="parametres.compte_ventes_produits_finis"
                                    placeholder="701000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de produits pour les ventes de produits finis</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Production stockée </label>
                                <input
                                    v-model="parametres.compte_production_stockee"
                                    placeholder="702000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de produits pour la production stockée</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Production immobilisée </label>
                                <input
                                    v-model="parametres.compte_production_immobilisee"
                                    placeholder="705000"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Compte de produits pour la production immobilisée</p>
                            </div>
                        </div>
                    </div>

                    <!-- Paramètres de calcul -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">🧮 Paramètres de calcul</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Méthode de valorisation des stocks </label>
                                <select
                                    v-model="parametres.methode_valorisation_stocks"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                >
                                    <option value="FIFO">FIFO (Premier entré, premier sorti)</option>
                                    <option value="LIFO">LIFO (Dernier entré, premier sorti)</option>
                                    <option value="CMUP">CMUP (Coût moyen unitaire pondéré)</option>
                                    <option value="STANDARD">Coût standard</option>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Méthode utilisée pour valoriser les stocks</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Taux de charge indirecte (%) </label>
                                <input
                                    v-model.number="parametres.taux_charges_indirectes"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    placeholder="25"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Taux de charges indirectes à appliquer</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Marge bénéficiaire standard (%) </label>
                                <input
                                    v-model.number="parametres.marge_beneficiaire_standard"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    placeholder="20"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">Marge bénéficiaire standard pour les calculs</p>
                            </div>
                        </div>
                    </div>

                    <!-- Options de génération automatique -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">🔄 Options de génération automatique</h2>
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <input
                                    v-model="parametres.generation_automatique_ecritures"
                                    type="checkbox"
                                    id="gen_auto"
                                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500"
                                />
                                <label for="gen_auto" class="ml-2 text-sm font-medium text-gray-700">
                                    Génération automatique des écritures comptables
                                </label>
                            </div>
                            <div class="flex items-center">
                                <input
                                    v-model="parametres.validation_automatique"
                                    type="checkbox"
                                    id="val_auto"
                                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500"
                                />
                                <label for="val_auto" class="ml-2 text-sm font-medium text-gray-700"> Validation automatique des écritures </label>
                            </div>
                            <div class="flex items-center">
                                <input
                                    v-model="parametres.comptabilisation_automatique"
                                    type="checkbox"
                                    id="comp_auto"
                                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500"
                                />
                                <label for="comp_auto" class="ml-2 text-sm font-medium text-gray-700"> Comptabilisation automatique </label>
                            </div>
                            <div class="flex items-center">
                                <input
                                    v-model="parametres.alertes_stocks"
                                    type="checkbox"
                                    id="alertes"
                                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500"
                                />
                                <label for="alertes" class="ml-2 text-sm font-medium text-gray-700"> Alertes automatiques sur les stocks </label>
                            </div>
                        </div>
                    </div>

                    <!-- Paramètres de reporting -->
                    <div class="border-b pb-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">📊 Paramètres de reporting</h2>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Devise de reporting </label>
                                <select
                                    v-model="parametres.devise_reporting"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                >
                                    <option value="XAF">FCFA (XAF)</option>
                                    <option value="EUR">Euro (EUR)</option>
                                    <option value="USD">Dollar US (USD)</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Période de reporting </label>
                                <select
                                    v-model="parametres.periode_reporting"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                >
                                    <option value="MENSUEL">Mensuel</option>
                                    <option value="TRIMESTRIEL">Trimestriel</option>
                                    <option value="SEMESTRIEL">Semestriel</option>
                                    <option value="ANNUEL">Annuel</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Format des rapports </label>
                                <select
                                    v-model="parametres.format_rapports"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                >
                                    <option value="PDF">PDF</option>
                                    <option value="EXCEL">Excel</option>
                                    <option value="CSV">CSV</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex items-center justify-between pt-6">
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="chargerParametres"
                                class="rounded-lg bg-gray-600 px-6 py-3 font-medium text-white transition-colors hover:bg-gray-700"
                            >
                                🔄 Charger
                            </button>
                            <button
                                type="button"
                                @click="reinitialiserParametres"
                                class="rounded-lg bg-orange-600 px-6 py-3 font-medium text-white transition-colors hover:bg-orange-700"
                            >
                                🔄 Réinitialiser
                            </button>
                            <button
                                type="button"
                                @click="exporterParametres"
                                class="rounded-lg bg-purple-600 px-6 py-3 font-medium text-white transition-colors hover:bg-purple-700"
                            >
                                📤 Exporter
                            </button>
                        </div>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="testerConfiguration"
                                class="rounded-lg bg-blue-600 px-6 py-3 font-medium text-white transition-colors hover:bg-blue-700"
                            >
                                🧪 Tester
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-green-600 px-6 py-3 font-medium text-white transition-colors hover:bg-green-700"
                            >
                                💾 Sauvegarder
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Messages de statut -->
            <div v-if="messageStatut" class="mt-6 rounded-lg p-4" :class="messageClass">
                <div class="flex items-center">
                    <span class="mr-2">{{ messageIcon }}</span>
                    <span>{{ messageStatut }}</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { onMounted, ref } from 'vue';

// État réactif
const parametres = ref({
    // Comptes de charges de production
    compte_consommation_mp: '601000',
    compte_main_oeuvre_directe: '641000',
    compte_charges_indirectes: '602000',
    compte_amortissements_production: '681000',
    compte_autres_charges_production: '606000',

    // Comptes de stocks produits
    compte_stocks_produits_finis: '350000',
    compte_stocks_produits_semi_finis: '351000',
    compte_stocks_en_cours: '352000',

    // Comptes de variation de stocks
    compte_variation_stocks_mp: '603000',
    compte_variation_stocks_pf: '703000',
    compte_variation_stocks_encours: '704000',

    // Comptes de coûts de production
    compte_couts_production: '710000',
    compte_couts_revient: '720000',
    compte_couts_distribution: '730000',

    // Comptes de produits
    compte_ventes_produits_finis: '701000',
    compte_production_stockee: '702000',
    compte_production_immobilisee: '705000',

    // Paramètres de calcul
    methode_valorisation_stocks: 'CMUP',
    taux_charges_indirectes: 25.0,
    marge_beneficiaire_standard: 20.0,

    // Options de génération automatique
    generation_automatique_ecritures: true,
    validation_automatique: false,
    comptabilisation_automatique: false,
    alertes_stocks: true,

    // Paramètres de reporting
    devise_reporting: 'XAF',
    periode_reporting: 'MENSUEL',
    format_rapports: 'PDF',
});

const messageStatut = ref('');
const messageClass = ref('');
const messageIcon = ref('');

// Méthodes
const chargerParametres = async () => {
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gespro/comptes-production');
        const comptes = response.data?.data ?? response.data ?? {};
        const aliasComptes = {
            compte_amortissements_production: 'amortissement',
            compte_stocks_produits_finis: 'stock_produits_finis',
            compte_stocks_produits_semi_finis: 'stock_produits_semi_finis',
            compte_stocks_en_cours: 'stock_en_cours',
            compte_variation_stocks_mp: 'variation_stock_mp',
            compte_variation_stocks_pf: 'variation_stock_pf',
            compte_variation_stocks_encours: 'variation_stock_encours',
            compte_couts_production: 'cout_production',
            compte_couts_revient: 'cout_vente',
            compte_couts_distribution: 'charges_distribution',
            compte_production_stockee: 'stockage_production',
            compte_production_immobilisee: 'production_capitalisee',
        };

        Object.keys(parametres.value).forEach((cle) => {
            const alias = aliasComptes[cle] || cle.replace(/^compte_/, '');
            const valeur = comptes[cle] ?? comptes[alias];
            if (valeur !== undefined && valeur !== null && valeur !== '') {
                parametres.value[cle] = valeur;
            }
        });

        afficherMessage('Paramètres chargés avec succès', 'success');
    } catch (error) {
        console.error('Erreur lors du chargement des paramètres:', error);
        afficherMessage('Erreur lors du chargement des paramètres', 'error');
    }
};

const sauvegarderParametres = async () => {
    try {
        await axiosInstance.post('/api/parametres-comptables-gespro', parametres.value);
        afficherMessage('Paramètres sauvegardés avec succès', 'success');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        afficherMessage('Erreur lors de la sauvegarde des paramètres', 'error');
    }
};

const reinitialiserParametres = () => {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser tous les paramètres ?')) {
        parametres.value = {
            // Réinitialiser avec les valeurs par défaut
            compte_consommation_mp: '601000',
            compte_main_oeuvre_directe: '641000',
            compte_charges_indirectes: '602000',
            compte_amortissements_production: '681000',
            compte_autres_charges_production: '606000',
            compte_stocks_produits_finis: '350000',
            compte_stocks_produits_semi_finis: '351000',
            compte_stocks_en_cours: '352000',
            compte_variation_stocks_mp: '603000',
            compte_variation_stocks_pf: '703000',
            compte_variation_stocks_encours: '704000',
            compte_couts_production: '710000',
            compte_couts_revient: '720000',
            compte_couts_distribution: '730000',
            compte_ventes_produits_finis: '701000',
            compte_production_stockee: '702000',
            compte_production_immobilisee: '705000',
            methode_valorisation_stocks: 'CMUP',
            taux_charges_indirectes: 25.0,
            marge_beneficiaire_standard: 20.0,
            generation_automatique_ecritures: true,
            validation_automatique: false,
            comptabilisation_automatique: false,
            alertes_stocks: true,
            devise_reporting: 'XAF',
            periode_reporting: 'MENSUEL',
            format_rapports: 'PDF',
        };
        afficherMessage('Paramètres réinitialisés', 'info');
    }
};

const exporterParametres = async () => {
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gespro/export', {
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `parametres_comptables_gespro_${new Date().toISOString().split('T')[0]}.json`);
        document.body.appendChild(link);
        link.click();
        link.remove();

        afficherMessage('Paramètres exportés avec succès', 'success');
    } catch (error) {
        console.error("Erreur lors de l'export:", error);
        afficherMessage("Erreur lors de l'export des paramètres", 'error');
    }
};

const testerConfiguration = async () => {
    try {
        const response = await axiosInstance.post('/api/parametres-comptables-gespro/test', parametres.value);

        if (response.data.valid) {
            afficherMessage('Configuration testée avec succès - Tous les paramètres sont valides', 'success');
        } else {
            afficherMessage(`Configuration testée - ${response.data.message}`, 'warning');
        }
    } catch (error) {
        console.error('Erreur lors du test:', error);
        afficherMessage('Erreur lors du test de la configuration', 'error');
    }
};

const afficherMessage = (message, type) => {
    // Utiliser le système de toast si disponible
    if (window.$toast) {
        switch (type) {
            case 'success':
                window.$toast.success(message);
                break;
            case 'error':
                window.$toast.error(message);
                break;
            case 'warning':
                window.$toast.warning(message);
                break;
            case 'info':
                window.$toast.info(message);
                break;
            default:
                window.$toast.info(message);
        }
        return;
    }

    // Fallback vers l'ancien système si toast non disponible
    messageStatut.value = message;

    switch (type) {
        case 'success':
            messageClass.value = 'bg-green-100 border border-green-400 text-green-700';
            messageIcon.value = '✅';
            break;
        case 'error':
            messageClass.value = 'bg-red-100 border border-red-400 text-red-700';
            messageIcon.value = '❌';
            break;
        case 'warning':
            messageClass.value = 'bg-yellow-100 border border-yellow-400 text-yellow-700';
            messageIcon.value = '⚠️';
            break;
        case 'info':
            messageClass.value = 'bg-blue-100 border border-blue-400 text-blue-700';
            messageIcon.value = 'ℹ️';
            break;
        default:
            messageClass.value = 'bg-gray-100 border border-gray-400 text-gray-700';
            messageIcon.value = '💬';
    }

    // Masquer le message après 5 secondes
    setTimeout(() => {
        messageStatut.value = '';
    }, 5000);
};

// Initialisation
onMounted(() => {
    chargerParametres();
});
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}
</style>
