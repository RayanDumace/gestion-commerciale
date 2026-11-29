<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col items-start justify-between sm:flex-row sm:items-center">
            <div>
                <h1 class="mb-2 text-3xl font-bold text-blue-800">🏪 Gestion des Comptes Standards - Gestion de Stock</h1>
                <p class="text-gray-600">Configurez les comptes comptables pour tous les mouvements de stock</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 sm:mt-0">
                <button @click="sauvegarderTousComptes" class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700">
                    💾 Sauvegarder tout
                </button>
                <button @click="chargerComptesStandards" class="rounded-lg bg-purple-600 px-4 py-2 text-white shadow transition hover:bg-purple-700">
                    📥 Charger standards
                </button>
                <button
                    @click="chargerTousComptesParDefaut"
                    class="rounded-lg bg-orange-600 px-4 py-2 text-white shadow transition hover:bg-orange-700"
                >
                    🔄 Charger tous par défaut
                </button>
            </div>
        </div>

        <!-- Onglets -->
        <div class="mb-6">
            <nav class="flex space-x-8">
                <button
                    @click="ongletActif = 'mouvements'"
                    :class="ongletActif === 'mouvements' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="border-b-2 px-1 py-2 text-sm font-medium transition"
                >
                    📦 Mouvements de Stock
                </button>
                <button
                    @click="ongletActif = 'evaluation'"
                    :class="ongletActif === 'evaluation' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="border-b-2 px-1 py-2 text-sm font-medium transition"
                >
                    💰 Évaluation & Coûts
                </button>
                <button
                    @click="ongletActif = 'production'"
                    :class="ongletActif === 'production' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="border-b-2 px-1 py-2 text-sm font-medium transition"
                >
                    🏭 Production
                </button>
                <button
                    @click="ongletActif = 'parametres'"
                    :class="ongletActif === 'parametres' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="border-b-2 px-1 py-2 text-sm font-medium transition"
                >
                    ⚙️ Paramètres
                </button>
            </nav>
        </div>

        <!-- Onglet Mouvements de Stock -->
        <div v-if="ongletActif === 'mouvements'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-800">📦 Mouvements de Stock</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Entrées de stock</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.entrees_stock"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="607"
                            />
                            <input
                                v-model="comptes.entrees_stock_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Sorties de stock</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.sorties_stock"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="607"
                            />
                            <input
                                v-model="comptes.sorties_stock_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Transferts internes</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.transferts_internes"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="603"
                            />
                            <input
                                v-model="comptes.transferts_internes_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Ajustements de stock</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.ajustements_stock"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="6037"
                            />
                            <input
                                v-model="comptes.ajustements_stock_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Pertes et vols</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.pertes_vols"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="6068"
                            />
                            <input
                                v-model="comptes.pertes_vols_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Dépréciations stock</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.depreciations_stock"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="6817"
                            />
                            <input
                                v-model="comptes.depreciations_stock_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comptes par type d'article -->
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-800">📋 Comptes par Type d'Article</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Matières premières</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.matiere_premiere"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="601"
                            />
                            <input
                                v-model="comptes.matiere_premiere_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Marchandises</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.marchandise"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="607"
                            />
                            <input
                                v-model="comptes.marchandise_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Produits finis</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.produit_fini"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="351"
                            />
                            <input
                                v-model="comptes.produit_fini_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Emballages</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.emballage"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="602"
                            />
                            <input
                                v-model="comptes.emballage_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Produits en cours</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.produit_en_cours"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="353"
                            />
                            <input
                                v-model="comptes.produit_en_cours_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Fournitures</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.fournitures"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="602"
                            />
                            <input
                                v-model="comptes.fournitures_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Onglet Évaluation & Coûts -->
        <div v-if="ongletActif === 'evaluation'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-800">💰 Méthodes d'Évaluation</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Méthode d'évaluation par défaut</label>
                        <select v-model="parametres.methode_evaluation" class="w-full rounded border p-2 focus:ring-2 focus:ring-blue-500">
                            <option value="fifo">FIFO (Premier entré, premier sorti)</option>
                            <option value="lifo">LIFO (Dernier entré, premier sorti)</option>
                            <option value="cmup">CMUP (Coût moyen unitaire pondéré)</option>
                            <option value="standard">Coût standard</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Compte de variation d'évaluation</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.variation_evaluation"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="6037"
                            />
                            <input
                                v-model="comptes.variation_evaluation_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-800">💵 Coûts et Charges</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Coût d'achat</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.cout_achat"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="606"
                            />
                            <input
                                v-model="comptes.cout_achat_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Frais de transport</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.frais_transport"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="624"
                            />
                            <input
                                v-model="comptes.frais_transport_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Frais de manutention</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.frais_manutention"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="624"
                            />
                            <input
                                v-model="comptes.frais_manutention_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Coût de stockage</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.cout_stockage"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="625"
                            />
                            <input
                                v-model="comptes.cout_stockage_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Assurance stock</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.assurance_stock"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="616"
                            />
                            <input
                                v-model="comptes.assurance_stock_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Coût de gestion</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.cout_gestion"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="625"
                            />
                            <input
                                v-model="comptes.cout_gestion_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Onglet Production -->
        <div v-if="ongletActif === 'production'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-800">🏭 Comptes de Production</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Consommation MP</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.consommation_mp"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="601"
                            />
                            <input
                                v-model="comptes.consommation_mp_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Main d'œuvre directe</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.main_oeuvre_directe"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="641"
                            />
                            <input
                                v-model="comptes.main_oeuvre_directe_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Charges indirectes</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.charges_indirectes"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="625"
                            />
                            <input
                                v-model="comptes.charges_indirectes_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Stock produits finis</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.stock_produits_finis"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="351"
                            />
                            <input
                                v-model="comptes.stock_produits_finis_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Stock en cours</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.stock_en_cours"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="353"
                            />
                            <input
                                v-model="comptes.stock_en_cours_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Coût de production</label>
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="comptes.cout_production"
                                type="text"
                                class="col-span-1 rounded border p-2 text-sm focus:ring-2 focus:ring-blue-500"
                                placeholder="713"
                            />
                            <input
                                v-model="comptes.cout_production_libelle"
                                type="text"
                                class="col-span-2 rounded border p-2 text-xs focus:ring-2 focus:ring-blue-500"
                                placeholder="Libellé"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Onglet Paramètres -->
        <div v-if="ongletActif === 'parametres'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-800">⚙️ Paramètres Généraux</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Génération automatique d'écritures</label>
                        <select v-model="parametres.generation_automatique" class="w-full rounded border p-2 focus:ring-2 focus:ring-blue-500">
                            <option value="true">Activée</option>
                            <option value="false">Désactivée</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Validation automatique</label>
                        <select v-model="parametres.validation_automatique" class="w-full rounded border p-2 focus:ring-2 focus:ring-blue-500">
                            <option value="true">Activée</option>
                            <option value="false">Désactivée</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Seuil d'alerte stock (%)</label>
                        <input
                            v-model="parametres.seuil_alerte"
                            type="number"
                            min="0"
                            max="100"
                            class="w-full rounded border p-2 focus:ring-2 focus:ring-blue-500"
                            placeholder="20"
                        />
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Devise par défaut</label>
                        <select v-model="parametres.devise" class="w-full rounded border p-2 focus:ring-2 focus:ring-blue-500">
                            <option value="EUR">EUR (Euro)</option>
                            <option value="USD">USD (Dollar US)</option>
                            <option value="XAF">XAF (Franc CFA)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-800">📊 Options de Reporting</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Format de rapport</label>
                        <select v-model="parametres.format_rapport" class="w-full rounded border p-2 focus:ring-2 focus:ring-blue-500">
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Période de rapport</label>
                        <select v-model="parametres.periode_rapport" class="w-full rounded border p-2 focus:ring-2 focus:ring-blue-500">
                            <option value="mensuel">Mensuel</option>
                            <option value="trimestriel">Trimestriel</option>
                            <option value="annuel">Annuel</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message de succès/erreur -->
        <div
            v-if="message"
            class="mt-4 rounded-lg p-4"
            :class="messageType === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
        >
            {{ message }}
        </div>

        <!-- Résumé de configuration -->
        <div class="rounded-lg bg-white p-6 shadow">
            <h3 class="mb-4 text-lg font-semibold text-blue-800">📋 Résumé de Configuration</h3>
            <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-3">
                <div>
                    <h4 class="mb-2 font-medium text-gray-700">Comptes configurés</h4>
                    <p class="text-gray-600">{{ comptesConfigures }}/{{ totalComptes }}</p>
                </div>
                <div>
                    <h4 class="mb-2 font-medium text-gray-700">Méthode d'évaluation</h4>
                    <p class="text-gray-600">{{ parametres.methode_evaluation?.toUpperCase() || 'Non définie' }}</p>
                </div>
                <div>
                    <h4 class="mb-2 font-medium text-gray-700">Génération automatique</h4>
                    <p class="text-gray-600">{{ parametres.generation_automatique === 'true' ? 'Activée' : 'Désactivée' }}</p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

// État réactif
const ongletActif = ref('mouvements');
const message = ref('');
const messageType = ref('success');

// Comptes de gestion de stock
const comptes = ref({
    // Mouvements de stock
    entrees_stock: '',
    entrees_stock_libelle: '',
    sorties_stock: '',
    sorties_stock_libelle: '',
    transferts_internes: '',
    transferts_internes_libelle: '',
    ajustements_stock: '',
    ajustements_stock_libelle: '',
    pertes_vols: '',
    pertes_vols_libelle: '',
    depreciations_stock: '',
    depreciations_stock_libelle: '',

    // Types d'articles
    matiere_premiere: '',
    matiere_premiere_libelle: '',
    marchandise: '',
    marchandise_libelle: '',
    produit_fini: '',
    produit_fini_libelle: '',
    emballage: '',
    emballage_libelle: '',
    produit_en_cours: '',
    produit_en_cours_libelle: '',
    fournitures: '',
    fournitures_libelle: '',

    // Évaluation
    variation_evaluation: '',
    variation_evaluation_libelle: '',

    // Coûts
    cout_achat: '',
    cout_achat_libelle: '',
    frais_transport: '',
    frais_transport_libelle: '',
    frais_manutention: '',
    frais_manutention_libelle: '',
    cout_stockage: '',
    cout_stockage_libelle: '',
    assurance_stock: '',
    assurance_stock_libelle: '',
    cout_gestion: '',
    cout_gestion_libelle: '',

    // Production
    consommation_mp: '',
    consommation_mp_libelle: '',
    main_oeuvre_directe: '',
    main_oeuvre_directe_libelle: '',
    charges_indirectes: '',
    charges_indirectes_libelle: '',
    stock_produits_finis: '',
    stock_produits_finis_libelle: '',
    stock_en_cours: '',
    stock_en_cours_libelle: '',
    cout_production: '',
    cout_production_libelle: '',
});

// Paramètres généraux
const parametres = ref({
    methode_evaluation: 'fifo',
    generation_automatique: 'true',
    validation_automatique: 'false',
    seuil_alerte: 20,
    devise: 'EUR',
    format_rapport: 'pdf',
    periode_rapport: 'mensuel',
});

// Computed properties
const comptesConfigures = computed(() => {
    return Object.values(comptes.value).filter((v) => v !== '').length / 2;
});

const totalComptes = computed(() => {
    return Object.keys(comptes.value).length / 2;
});

// Méthodes
const chargerComptes = async () => {
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gespro/categorie/stock');
        const parametresStock = response.data;

        // Mapper les paramètres aux comptes
        parametresStock.forEach((param) => {
            if (comptes.value.hasOwnProperty(param.cle)) {
                comptes.value[param.cle] = param.valeur;
            }
        });
    } catch (error) {
        console.error('Erreur lors du chargement des comptes:', error);
        // En cas d'erreur, on peut charger des valeurs par défaut
        chargerComptesParDefaut();
    }
};

const chargerComptesParDefaut = () => {
    // Valeurs par défaut pour les comptes de gestion de stock selon normes OHADA
    const comptesDefaut = {
        // Mouvements de stock
        entrees_stock: '607',
        entrees_stock_libelle: 'Achats de marchandises',
        sorties_stock: '607',
        sorties_stock_libelle: 'Achats de marchandises',
        transferts_internes: '603',
        transferts_internes_libelle: 'Variations des stocks de biens achetés',
        ajustements_stock: '6037',
        ajustements_stock_libelle: 'Variations des stocks',
        pertes_vols: '6068',
        pertes_vols_libelle: 'Pertes et vols',
        depreciations_stock: '6817',
        depreciations_stock_libelle: 'Dépréciations stock',

        // Types d'articles
        matiere_premiere: '601',
        matiere_premiere_libelle: 'Achats stockés - Matières premières',
        marchandise: '607',
        marchandise_libelle: 'Achats de marchandises',
        produit_fini: '351',
        produit_fini_libelle: 'Produits finis',
        emballage: '602',
        emballage_libelle: 'Achats stockés - Autres approvisionnements',
        produit_en_cours: '353',
        produit_en_cours_libelle: 'Produits en cours',
        fournitures: '602',
        fournitures_libelle: 'Achats stockés - Autres approvisionnements',

        // Évaluation
        variation_evaluation: '6037',
        variation_evaluation_libelle: 'Variations des stocks',

        // Coûts
        cout_achat: '606',
        cout_achat_libelle: 'Achats non stockés de matières et fournitures',
        frais_transport: '624',
        frais_transport_libelle: 'Frais de transport',
        frais_manutention: '624',
        frais_manutention_libelle: 'Frais de manutention',
        cout_stockage: '625',
        cout_stockage_libelle: 'Coût de stockage',
        assurance_stock: '616',
        assurance_stock_libelle: 'Assurance stock',
        cout_gestion: '625',
        cout_gestion_libelle: 'Coût de gestion',

        // Production
        consommation_mp: '601',
        consommation_mp_libelle: 'Consommation matières premières',
        main_oeuvre_directe: '641',
        main_oeuvre_directe_libelle: "Main d'œuvre directe",
        charges_indirectes: '625',
        charges_indirectes_libelle: 'Charges indirectes',
        stock_produits_finis: '351',
        stock_produits_finis_libelle: 'Stock produits finis',
        stock_en_cours: '353',
        stock_en_cours_libelle: 'Stock en cours',
        cout_production: '713',
        cout_production_libelle: 'Coût de production',
    };

    // Ne remplacer que les champs vides
    Object.entries(comptesDefaut).forEach(([cle, valeur]) => {
        if (!comptes.value[cle] || comptes.value[cle] === '') {
            comptes.value[cle] = valeur;
        }
    });
};

const chargerParametres = async () => {
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gespro/categorie/parametres');
        const parametresData = response.data;

        parametresData.forEach((param) => {
            if (parametres.value.hasOwnProperty(param.cle)) {
                parametres.value[param.cle] = param.valeur;
            }
        });
    } catch (error) {
        console.error('Erreur lors du chargement des paramètres:', error);
    }
};

const sauvegarderTousComptes = async () => {
    try {
        const parametresAEnvoyer = [];

        // Préparer les comptes
        Object.entries(comptes.value).forEach(([cle, valeur]) => {
            if (valeur !== '') {
                parametresAEnvoyer.push({
                    cle: cle,
                    valeur: valeur,
                    description: `Compte pour ${cle.replace(/_/g, ' ')}`,
                    categorie: 'stock',
                });
            }
        });

        // Préparer les paramètres
        Object.entries(parametres.value).forEach(([cle, valeur]) => {
            parametresAEnvoyer.push({
                cle: cle,
                valeur: valeur.toString(),
                description: `Paramètre ${cle.replace(/_/g, ' ')}`,
                categorie: 'parametres',
            });
        });

        await axiosInstance.post('/api/parametres-comptables-gespro/sauvegarder', {
            parametres: parametresAEnvoyer,
        });

        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success('Configuration sauvegardée avec succès !');
        } else {
            afficherMessage('Configuration sauvegardée avec succès', 'success');
        }
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        // Utiliser le système de toast pour l'erreur
        if (window.$toast) {
            window.$toast.error('Erreur lors de la sauvegarde de la configuration');
        } else {
            afficherMessage('Erreur lors de la sauvegarde', 'error');
        }
    }
};

const chargerComptesStandards = async () => {
    try {
        // Essayer d'abord de charger depuis le plan comptable
        const response = await axiosInstance.get('/plan-comptable/comptes');
        const planComptable = response.data;

        // Créer un map pour faciliter la recherche
        const comptesMap = new Map();
        planComptable.forEach((compte) => {
            comptesMap.set(compte.numero, compte);
        });

        // Mapper les comptes selon les normes OHADA
        const mappings = [
            // Mouvements de stock
            { numero: '607', fields: ['entrees_stock', 'sorties_stock', 'marchandise'] },
            { numero: '603', fields: ['transferts_internes'] },
            { numero: '6037', fields: ['ajustements_stock', 'variation_evaluation'] },
            { numero: '6068', fields: ['pertes_vols'] },
            { numero: '6817', fields: ['depreciations_stock'] },

            // Types d'articles
            { numero: '601', fields: ['matiere_premiere', 'consommation_mp'] },
            { numero: '351', fields: ['produit_fini', 'stock_produits_finis'] },
            { numero: '353', fields: ['produit_en_cours', 'stock_en_cours'] },
            { numero: '602', fields: ['emballage', 'fournitures'] },

            // Coûts et charges
            { numero: '606', fields: ['cout_achat'] },
            { numero: '624', fields: ['frais_transport', 'frais_manutention'] },
            { numero: '625', fields: ['cout_stockage', 'cout_gestion', 'charges_indirectes'] },
            { numero: '616', fields: ['assurance_stock'] },
            { numero: '641', fields: ['main_oeuvre_directe'] },
            { numero: '713', fields: ['cout_production'] },
        ];

        let comptesTrouves = 0;
        let comptesManquants = [];

        // Appliquer les mappings
        mappings.forEach((mapping) => {
            const compte = comptesMap.get(mapping.numero);
            if (compte) {
                comptesTrouves++;
                mapping.fields.forEach((field) => {
                    comptes.value[field] = compte.numero;
                    comptes.value[`${field}_libelle`] = compte.libelle;
                });
            } else {
                comptesManquants.push(mapping.numero);
            }
        });

        // Si certains comptes sont manquants, charger les valeurs par défaut pour les champs vides
        if (comptesManquants.length > 0) {
            chargerComptesParDefaut();
        }

        const message = `Comptes chargés: ${comptesTrouves}/${mappings.length}. ${comptesManquants.length > 0 ? 'Valeurs par défaut utilisées pour les comptes manquants.' : ''}`;
        if (window.$toast) {
            window.$toast.success(message);
        } else {
            afficherMessage(message, 'success');
        }
    } catch (error) {
        console.error('Erreur lors du chargement des comptes standards:', error);
        // En cas d'erreur, charger les valeurs par défaut
        chargerComptesParDefaut();
        if (window.$toast) {
            window.$toast.info('Chargement des comptes par défaut');
        } else {
            afficherMessage('Chargement des comptes par défaut', 'success');
        }
    }
};

const chargerTousComptesParDefaut = () => {
    // Forcer le chargement de tous les comptes par défaut
    const comptesDefaut = {
        // Mouvements de stock
        entrees_stock: '607',
        entrees_stock_libelle: 'Achats de marchandises',
        sorties_stock: '607',
        sorties_stock_libelle: 'Achats de marchandises',
        transferts_internes: '603',
        transferts_internes_libelle: 'Variations des stocks de biens achetés',
        ajustements_stock: '6037',
        ajustements_stock_libelle: 'Variations des stocks',
        pertes_vols: '6068',
        pertes_vols_libelle: 'Pertes et vols',
        depreciations_stock: '6817',
        depreciations_stock_libelle: 'Dépréciations stock',

        // Types d'articles
        matiere_premiere: '601',
        matiere_premiere_libelle: 'Achats stockés - Matières premières',
        marchandise: '607',
        marchandise_libelle: 'Achats de marchandises',
        produit_fini: '351',
        produit_fini_libelle: 'Produits finis',
        emballage: '602',
        emballage_libelle: 'Achats stockés - Autres approvisionnements',
        produit_en_cours: '353',
        produit_en_cours_libelle: 'Produits en cours',
        fournitures: '602',
        fournitures_libelle: 'Achats stockés - Autres approvisionnements',

        // Évaluation
        variation_evaluation: '6037',
        variation_evaluation_libelle: 'Variations des stocks',

        // Coûts
        cout_achat: '606',
        cout_achat_libelle: 'Achats non stockés de matières et fournitures',
        frais_transport: '624',
        frais_transport_libelle: 'Frais de transport',
        frais_manutention: '624',
        frais_manutention_libelle: 'Frais de manutention',
        cout_stockage: '625',
        cout_stockage_libelle: 'Coût de stockage',
        assurance_stock: '616',
        assurance_stock_libelle: 'Assurance stock',
        cout_gestion: '625',
        cout_gestion_libelle: 'Coût de gestion',

        // Production
        consommation_mp: '601',
        consommation_mp_libelle: 'Consommation matières premières',
        main_oeuvre_directe: '641',
        main_oeuvre_directe_libelle: "Main d'œuvre directe",
        charges_indirectes: '625',
        charges_indirectes_libelle: 'Charges indirectes',
        stock_produits_finis: '351',
        stock_produits_finis_libelle: 'Stock produits finis',
        stock_en_cours: '353',
        stock_en_cours_libelle: 'Stock en cours',
        cout_production: '713',
        cout_production_libelle: 'Coût de production',
    };

    // Remplacer tous les comptes
    Object.assign(comptes.value, comptesDefaut);
    if (window.$toast) {
        window.$toast.success('Tous les comptes par défaut chargés avec succès !');
    } else {
        afficherMessage('Tous les comptes par défaut chargés avec succès', 'success');
    }
};

const afficherMessage = (msg, type = 'success') => {
    message.value = msg;
    messageType.value = type;
    setTimeout(() => {
        message.value = '';
    }, 5000);
};

// Chargement initial
onMounted(() => {
    chargerComptes();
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
