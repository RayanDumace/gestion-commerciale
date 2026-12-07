<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col items-start justify-between sm:flex-row sm:items-center">
            <div>
                <h1 class="mb-2 text-3xl font-bold text-blue-800">💳 Modes de Paiement</h1>
                <p class="text-gray-600">Gérez vos modes de paiement</p>
            </div>
            <button @click="ouvrirModal()" class="rounded-lg bg-blue-600 px-4 py-2 text-white shadow transition hover:bg-blue-700">
                ➕ Ajouter un mode de paiement
            </button>
        </div>

        <!-- Tableau des modes de paiement -->
        <div class="overflow-hidden rounded-lg bg-white shadow">
            <div class="border-b p-4">
                <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-lg font-semibold">📋 Liste des modes de paiement</h3>
                        <p class="text-sm text-gray-600">{{ modesPaiementFiltres.length }} mode(s) de paiement</p>
                    </div>
                    <div class="flex gap-2">
                        <!-- Recherche -->
                        <input
                            type="text"
                            v-model="recherche"
                            placeholder="Rechercher un mode de paiement..."
                            class="rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        />
                        <!-- Filtre par statut -->
                        <select v-model="filtreStatut" class="rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous les statuts</option>
                            <option value="true">Actifs</option>
                            <option value="false">Inactifs</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-blue-100 tracking-wider text-blue-800 uppercase">
                        <tr>
                            <th class="p-3 text-left">Libellé</th>
                            <th class="p-3 text-left">Description</th>
                            <th class="p-3 text-center">Délai échéance</th>
                            <th class="p-3 text-center">Groupe</th>
                            <th class="p-3 text-center">Sécurité</th>
                            <th class="p-3 text-center">Statut</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="mode in modesPaiementFiltres" :key="mode.id" class="border-b transition-colors hover:bg-gray-50">
                            <td class="p-3 font-medium">
                                <div class="flex items-center gap-2">
                                    <span class="text-lg" :style="{ color: mode.couleur_complet }">{{ mode.icone_complet }}</span>
                                    <span>{{ mode.libelle }}</span>
                                    <span v-if="mode.systeme" class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600"
                                        >Système</span
                                    >
                                    <span v-if="mode.securise" class="rounded bg-blue-100 px-1 text-xs text-blue-800">🔒</span>
                                </div>
                            </td>
                            <td class="p-3 text-gray-600">{{ mode.description || 'Aucune description' }}</td>
                            <td class="p-3 text-center">
                                <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800">
                                    {{ mode.delai_echeance || 30 }} jours
                                </span>
                            </td>
                            <td class="p-3 text-center">
                                <span v-if="mode.groupe" class="rounded-full bg-purple-100 px-2 py-1 text-xs font-medium text-purple-800">
                                    {{ mode.groupe }}
                                </span>
                                <span v-else class="text-xs text-gray-400">-</span>
                            </td>
                            <td class="p-3 text-center">
                                <div class="flex flex-col gap-1">
                                    <span v-if="mode.securise" class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800">
                                        Sécurisé
                                    </span>
                                    <span
                                        v-if="mode.exige_reference"
                                        class="rounded-full bg-orange-100 px-2 py-1 text-xs font-medium text-orange-800"
                                    >
                                        Réf. requise
                                    </span>
                                </div>
                            </td>
                            <td class="p-3 text-center">
                                <span
                                    :class="mode.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                    class="rounded-full px-2 py-1 text-xs font-medium"
                                >
                                    {{ mode.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td class="p-3 text-center">
                                <div class="inline-block text-left">
                                    <button
                                        type="button"
                                        class="rounded-lg border border-slate-200 px-2 py-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                                        @click="toggleMenu($event, mode.id)"
                                        title="Actions"
                                    >
                                        ⋯
                                    </button>
                                    <Teleport to="body">
                                        <div v-if="menuOuvert?.id === mode.id" class="fixed inset-0 z-[1990]" @click="fermerMenu"></div>
                                        <div
                                            v-if="menuOuvert?.id === mode.id"
                                            class="fixed z-[2000] w-44 rounded-xl border border-slate-200 bg-white py-1 shadow-xl"
                                            :style="{ top: menuOuvert.top + 'px', left: menuOuvert.left + 'px' }"
                                        >
                                            <button
                                                class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                @click="
                                                    fermerMenu();
                                                    modifierMode(mode);
                                                "
                                            >
                                                Modifier
                                            </button>
                                            <button
                                                v-if="mode.actif"
                                                class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                @click="
                                                    fermerMenu();
                                                    desactiverMode(mode);
                                                "
                                            >
                                                Désactiver
                                            </button>
                                            <button
                                                v-else
                                                class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                @click="
                                                    fermerMenu();
                                                    reactiverMode(mode);
                                                "
                                            >
                                                Réactiver
                                            </button>
                                            <button
                                                v-if="!mode.systeme"
                                                class="block w-full px-3 py-2 text-left text-xs text-rose-600 hover:bg-rose-50"
                                                @click="
                                                    fermerMenu();
                                                    supprimerMode(mode);
                                                "
                                            >
                                                Supprimer
                                            </button>
                                        </div>
                                    </Teleport>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucun mode de paiement -->
            <div v-if="modesPaiementFiltres.length === 0" class="p-8 text-center text-gray-500">
                <div class="mb-4 text-4xl">💳</div>
                <div class="mb-2 text-lg font-semibold">Aucun mode de paiement</div>
                <div class="text-sm">Cliquez sur "Ajouter un mode de paiement" pour commencer</div>
            </div>
        </div>

        <!-- Modal pour ajouter/modifier -->
        <div v-if="modalOuvert" class="bg-opacity-50 fixed inset-0 flex items-center justify-center bg-black" style="z-index: 2000">
            <div class="mx-4 max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold">{{ modeEnCours ? 'Modifier' : 'Ajouter' }} un mode de paiement</h3>
                    <button @click="fermerModal" class="text-gray-500 hover:text-gray-700">✕</button>
                </div>

                <form @submit.prevent="sauvegarderMode" class="space-y-4">
                    <!-- Onglets -->
                    <div class="border-b border-gray-200">
                        <nav class="-mb-px flex space-x-8">
                            <button
                                type="button"
                                @click="ongletActif = 'general'"
                                :class="
                                    ongletActif === 'general'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                📋 Général
                            </button>
                            <button
                                type="button"
                                @click="ongletActif = 'comptabilite'"
                                :class="
                                    ongletActif === 'comptabilite'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                📊 Comptabilité
                            </button>
                            <button
                                type="button"
                                @click="ongletActif = 'securite'"
                                :class="
                                    ongletActif === 'securite'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                🔒 Sécurité
                            </button>
                            <button
                                type="button"
                                @click="ongletActif = 'avance'"
                                :class="
                                    ongletActif === 'avance'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                ⚙️ Avancé
                            </button>
                        </nav>
                    </div>

                    <!-- Onglet Général -->
                    <div v-if="ongletActif === 'general'" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Libellé -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Libellé <span class="text-red-500">*</span></label>
                                <input
                                    type="text"
                                    v-model="form.libelle"
                                    required
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Ex: Espèces, Chèque, Virement, Mobile Money, etc."
                                />
                            </div>

                            <!-- Groupe -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Groupe</label>
                                <select
                                    v-model="form.groupe"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                >
                                    <option value="">Aucun groupe</option>
                                    <option value="especes">Espèces</option>
                                    <option value="bancaire">Bancaire</option>
                                    <option value="mobile">Mobile Money</option>
                                    <option value="crypto">Cryptomonnaies</option>
                                    <option value="international">International</option>
                                </select>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                placeholder="Description du mode de paiement..."
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <!-- Délai d'échéance -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"
                                    >Délai d'échéance (jours) <span class="text-red-500">*</span></label
                                >
                                <input
                                    type="number"
                                    v-model="form.delai_echeance"
                                    required
                                    min="0"
                                    max="365"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Ex: 30 pour 30 jours"
                                />
                                <p class="mt-1 text-xs text-gray-500">Nombre de jours avant l'échéance</p>
                            </div>

                            <!-- Ordre d'affichage -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Ordre d'affichage</label>
                                <input
                                    type="number"
                                    v-model="form.ordre_affichage"
                                    min="0"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="0"
                                />
                            </div>

                            <!-- Statut -->
                            <div>
                                <label class="mt-6 flex items-center">
                                    <input type="checkbox" v-model="form.actif" class="mr-2" />
                                    <span class="text-sm font-medium text-gray-700">Actif</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Comptabilité -->
                    <div v-if="ongletActif === 'comptabilite'" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <!-- Compte comptable -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Compte comptable</label>
                                <input
                                    type="text"
                                    v-model="form.compte_comptable"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Ex: 512000"
                                />
                            </div>

                            <!-- Type de comptabilisation -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Type comptabilisation</label>
                                <select
                                    v-model="form.type_comptabilisation"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                >
                                    <option value="credit">Crédit</option>
                                    <option value="debit">Débit</option>
                                </select>
                            </div>

                            <!-- Journal comptable -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Journal comptable</label>
                                <input
                                    type="text"
                                    v-model="form.journal_comptable"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Ex: BQ"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <!-- Commission fixe -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Commission fixe (FCFA)</label>
                                <input
                                    type="number"
                                    v-model="form.commission_fixe"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="0"
                                />
                            </div>

                            <!-- Commission pourcentage -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Commission (%)</label>
                                <input
                                    type="number"
                                    v-model="form.commission_pourcentage"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="0"
                                />
                            </div>

                            <!-- Frais fixes -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Frais fixes (FCFA)</label>
                                <input
                                    type="number"
                                    v-model="form.frais_fixes"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="0"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Sécurité -->
                    <div v-if="ongletActif === 'securite'" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Sécurisé -->
                            <div>
                                <label class="flex items-center">
                                    <input type="checkbox" v-model="form.securise" class="mr-2" />
                                    <span class="text-sm font-medium text-gray-700">Mode de paiement sécurisé</span>
                                </label>
                                <p class="mt-1 text-xs text-gray-500">Exige des vérifications supplémentaires</p>
                            </div>

                            <!-- Exige référence -->
                            <div>
                                <label class="flex items-center">
                                    <input type="checkbox" v-model="form.exige_reference" class="mr-2" />
                                    <span class="text-sm font-medium text-gray-700">Exige une référence</span>
                                </label>
                                <p class="mt-1 text-xs text-gray-500">Numéro de chèque, référence bancaire, etc.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Exige justificatif -->
                            <div>
                                <label class="flex items-center">
                                    <input type="checkbox" v-model="form.exige_justificatif" class="mr-2" />
                                    <span class="text-sm font-medium text-gray-700">Exige un justificatif</span>
                                </label>
                                <p class="mt-1 text-xs text-gray-500">Reçu, bordereau, etc.</p>
                            </div>

                            <!-- Valide automatiquement -->
                            <div>
                                <label class="flex items-center">
                                    <input type="checkbox" v-model="form.valide_automatiquement" class="mr-2" />
                                    <span class="text-sm font-medium text-gray-700">Validation automatique</span>
                                </label>
                                <p class="mt-1 text-xs text-gray-500">Pas de validation manuelle requise</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Montant minimum -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Montant minimum (FCFA)</label>
                                <input
                                    type="number"
                                    v-model="form.montant_minimum"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="0"
                                />
                            </div>

                            <!-- Montant maximum -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Montant maximum (FCFA)</label>
                                <input
                                    type="number"
                                    v-model="form.montant_maximum"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="0"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Avancé -->
                    <div v-if="ongletActif === 'avance'" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Icône -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Icône</label>
                                <input
                                    type="text"
                                    v-model="form.icone"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Ex: 💳, 📱, 💰"
                                />
                            </div>

                            <!-- Couleur -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Couleur</label>
                                <input
                                    type="color"
                                    v-model="form.couleur"
                                    class="h-10 w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- Banque associée -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Banque associée</label>
                                <input
                                    type="text"
                                    v-model="form.banque_associee"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Nom de la banque"
                                />
                            </div>

                            <!-- Numéro de compte -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Numéro de compte</label>
                                <input
                                    type="text"
                                    v-model="form.numero_compte"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Numéro de compte bancaire"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <!-- SWIFT Code -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">SWIFT Code</label>
                                <input
                                    type="text"
                                    v-model="form.swift_code"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Code SWIFT"
                                />
                            </div>

                            <!-- IBAN -->
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">IBAN</label>
                                <input
                                    type="text"
                                    v-model="form.iban"
                                    class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    placeholder="Code IBAN"
                                />
                            </div>
                        </div>

                        <!-- Notes internes -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Notes internes</label>
                            <textarea
                                v-model="form.notes_internes"
                                rows="3"
                                class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                placeholder="Notes internes pour l'équipe..."
                            ></textarea>
                        </div>
                    </div>

                    <!-- Boutons -->
                    <div class="flex justify-end gap-2 border-t pt-4">
                        <button type="button" @click="fermerModal" class="rounded border border-gray-300 px-4 py-2 transition hover:bg-gray-50">
                            Annuler
                        </button>
                        <button
                            type="submit"
                            :disabled="sauvegardeEnCours"
                            class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700 disabled:bg-gray-400"
                        >
                            {{ sauvegardeEnCours ? 'Sauvegarde...' : modeEnCours ? 'Modifier' : 'Ajouter' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de confirmation de suppression -->
        <div v-if="modalSuppressionOuvert" class="bg-opacity-50 fixed inset-0 flex items-center justify-center bg-black" style="z-index: 2000">
            <div class="mx-4 w-full max-w-md rounded-lg bg-white p-6">
                <div class="text-center">
                    <div class="mb-4 text-4xl">⚠️</div>
                    <h3 class="mb-2 text-lg font-semibold">⚠️ Suppression définitive</h3>
                    <p class="mb-4 text-gray-600">
                        Êtes-vous sûr de vouloir <strong>supprimer définitivement</strong> le mode de paiement
                        <strong>{{ modeASupprimer?.libelle }}</strong> ?
                    </p>
                    <p class="mb-4 text-sm text-red-600">
                        ⚠️ Cette action est irréversible. Si vous voulez juste désactiver temporairement, utilisez le bouton "Désactiver" à la place.
                    </p>
                    <div class="flex justify-center gap-2">
                        <button @click="modalSuppressionOuvert = false" class="rounded border border-gray-300 px-4 py-2 transition hover:bg-gray-50">
                            Annuler
                        </button>
                        <button
                            @click="confirmerSuppression"
                            :disabled="suppressionEnCours"
                            class="rounded bg-red-600 px-4 py-2 text-white transition hover:bg-red-700 disabled:bg-gray-400"
                        >
                            {{ suppressionEnCours ? 'Suppression...' : 'Supprimer' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { onMounted, ref, watch } from 'vue';

// État réactif
const modesPaiement = ref([]);
const modalOuvert = ref(false);
const modalSuppressionOuvert = ref(false);
const modeEnCours = ref(null);
const modeASupprimer = ref(null);
const sauvegardeEnCours = ref(false);
const suppressionEnCours = ref(false);
const menuOuvert = ref(null);

const toggleMenu = (event, id) => {
    if (menuOuvert.value?.id === id) {
        menuOuvert.value = null;
        return;
    }
    const rect = event.currentTarget.getBoundingClientRect();
    const menuWidth = 176;
    const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
    const top = Math.min(rect.bottom + 6, window.innerHeight - 180);
    menuOuvert.value = { id, top, left };
};

const fermerMenu = () => {
    menuOuvert.value = null;
};

// Formulaire
const form = ref({
    libelle: '',
    description: '',
    delai_echeance: 30,
    actif: true,
    // Champs de gestion comptable
    compte_comptable: '',
    type_comptabilisation: 'credit',
    journal_comptable: '',
    // Champs de sécurité et traçabilité
    securise: false,
    exige_reference: false,
    exige_justificatif: false,
    // Champs de gestion des commissions
    commission_fixe: 0,
    commission_pourcentage: 0,
    frais_fixes: 0,
    // Champs de configuration avancée
    ordre_affichage: 0,
    couleur: '#6B7280',
    icone: '',
    groupe: '',
    // Champs de validation et limites
    montant_minimum: null,
    montant_maximum: null,
    valide_automatiquement: false,
    // Champs de configuration bancaire
    banque_associee: '',
    numero_compte: '',
    swift_code: '',
    iban: '',
    // Champs de métadonnées
    parametres_specifiques: {},
    notes_internes: '',
});

// Filtres
const recherche = ref('');
const filtreStatut = ref('');

// Onglets
const ongletActif = ref('general');

// Méthodes
const chargerModesPaiement = async () => {
    try {
        const response = await axiosInstance.get('/mode-paiements');
        modesPaiement.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des modes de paiement:', error);
        alert('Erreur lors du chargement des modes de paiement');
    }
};

const ouvrirModal = (mode = null) => {
    modeEnCours.value = mode;
    ongletActif.value = 'general'; // Réinitialiser l'onglet actif
    if (mode) {
        form.value = {
            libelle: mode.libelle,
            description: mode.description || '',
            delai_echeance: mode.delai_echeance || 30,
            actif: mode.actif,
            // Champs de gestion comptable
            compte_comptable: mode.compte_comptable || '',
            type_comptabilisation: mode.type_comptabilisation || 'credit',
            journal_comptable: mode.journal_comptable || '',
            // Champs de sécurité et traçabilité
            securise: mode.securise || false,
            exige_reference: mode.exige_reference || false,
            exige_justificatif: mode.exige_justificatif || false,
            // Champs de gestion des commissions
            commission_fixe: mode.commission_fixe || 0,
            commission_pourcentage: mode.commission_pourcentage || 0,
            frais_fixes: mode.frais_fixes || 0,
            // Champs de configuration avancée
            ordre_affichage: mode.ordre_affichage || 0,
            couleur: mode.couleur || '#6B7280',
            icone: mode.icone || '',
            groupe: mode.groupe || '',
            // Champs de validation et limites
            montant_minimum: mode.montant_minimum || null,
            montant_maximum: mode.montant_maximum || null,
            valide_automatiquement: mode.valide_automatiquement || false,
            // Champs de configuration bancaire
            banque_associee: mode.banque_associee || '',
            numero_compte: mode.numero_compte || '',
            swift_code: mode.swift_code || '',
            iban: mode.iban || '',
            // Champs de métadonnées
            parametres_specifiques: mode.parametres_specifiques || {},
            notes_internes: mode.notes_internes || '',
        };
    } else {
        form.value = {
            libelle: '',
            description: '',
            delai_echeance: 30,
            actif: true,
            // Champs de gestion comptable
            compte_comptable: '',
            type_comptabilisation: 'credit',
            journal_comptable: '',
            // Champs de sécurité et traçabilité
            securise: false,
            exige_reference: false,
            exige_justificatif: false,
            // Champs de gestion des commissions
            commission_fixe: 0,
            commission_pourcentage: 0,
            frais_fixes: 0,
            // Champs de configuration avancée
            ordre_affichage: 0,
            couleur: '#6B7280',
            icone: '',
            groupe: '',
            // Champs de validation et limites
            montant_minimum: null,
            montant_maximum: null,
            valide_automatiquement: false,
            // Champs de configuration bancaire
            banque_associee: '',
            numero_compte: '',
            swift_code: '',
            iban: '',
            // Champs de métadonnées
            parametres_specifiques: {},
            notes_internes: '',
        };
    }
    modalOuvert.value = true;
};

const fermerModal = () => {
    modalOuvert.value = false;
    modeEnCours.value = null;
    ongletActif.value = 'general';
    form.value = {
        libelle: '',
        description: '',
        delai_echeance: 30,
        actif: true,
        // Champs de gestion comptable
        compte_comptable: '',
        type_comptabilisation: 'credit',
        journal_comptable: '',
        // Champs de sécurité et traçabilité
        securise: false,
        exige_reference: false,
        exige_justificatif: false,
        // Champs de gestion des commissions
        commission_fixe: 0,
        commission_pourcentage: 0,
        frais_fixes: 0,
        // Champs de configuration avancée
        ordre_affichage: 0,
        couleur: '#6B7280',
        icone: '',
        groupe: '',
        // Champs de validation et limites
        montant_minimum: null,
        montant_maximum: null,
        valide_automatiquement: false,
        // Champs de configuration bancaire
        banque_associee: '',
        numero_compte: '',
        swift_code: '',
        iban: '',
        // Champs de métadonnées
        parametres_specifiques: {},
        notes_internes: '',
    };
};

const modifierMode = (mode) => {
    ouvrirModal(mode);
};

const supprimerMode = (mode) => {
    modeASupprimer.value = mode;
    modalSuppressionOuvert.value = true;
};

const desactiverMode = async (mode) => {
    if (!confirm(`Êtes-vous sûr de vouloir désactiver le mode de paiement "${mode.libelle}" ?`)) {
        return;
    }

    try {
        await axiosInstance.patch(`/mode-paiements/${routeIdentifier(mode)}/desactiver`);
        await chargerModesPaiement();
        alert('Mode de paiement désactivé avec succès');
    } catch (error) {
        console.error('Erreur lors de la désactivation:', error);
        alert('Erreur lors de la désactivation');
    }
};

const reactiverMode = async (mode) => {
    if (!confirm(`Êtes-vous sûr de vouloir réactiver le mode de paiement "${mode.libelle}" ?`)) {
        return;
    }

    try {
        await axiosInstance.patch(`/mode-paiements/${routeIdentifier(mode)}/reactiver`);
        await chargerModesPaiement();
        alert('Mode de paiement réactivé avec succès');
    } catch (error) {
        console.error('Erreur lors de la réactivation:', error);
        alert('Erreur lors de la réactivation');
    }
};

const confirmerSuppression = async () => {
    if (!modeASupprimer.value) return;

    try {
        suppressionEnCours.value = true;
        await axiosInstance.delete(`/mode-paiements/${routeIdentifier(modeASupprimer.value)}`);
        await chargerModesPaiement();
        modalSuppressionOuvert.value = false;
        modeASupprimer.value = null;
        alert('Mode de paiement supprimé avec succès');
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        alert('Erreur lors de la suppression');
    } finally {
        suppressionEnCours.value = false;
    }
};

const sauvegarderMode = async () => {
    try {
        // Validation
        if (!form.value.libelle.trim()) {
            alert('Le libellé est obligatoire');
            return;
        }

        if (form.value.delai_echeance < 0 || form.value.delai_echeance > 365) {
            alert("Le délai d'échéance doit être entre 0 et 365 jours");
            return;
        }

        // Valider et nettoyer la couleur
        form.value.couleur = validerCouleur(form.value.couleur);

        sauvegardeEnCours.value = true;

        if (modeEnCours.value) {
            // Modification
            await axiosInstance.put(`/mode-paiements/${routeIdentifier(modeEnCours.value)}`, form.value);
        } else {
            // Ajout
            await axiosInstance.post('/mode-paiements', form.value);
        }

        await chargerModesPaiement();
        fermerModal();
        alert(modeEnCours.value ? 'Mode de paiement modifié avec succès' : 'Mode de paiement ajouté avec succès');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        let message = 'Erreur lors de la sauvegarde';

        if (error.response?.data?.message) {
            message = error.response.data.message;
        } else if (error.response?.status === 422) {
            message = 'Données invalides. Veuillez vérifier les informations saisies.';
        }

        alert(message);
    } finally {
        sauvegardeEnCours.value = false;
    }
};

const getModePaiementLabel = (libelle) => {
    const labels = {
        espece: 'Espèces',
        cheque: 'Chèque',
        virement: 'Virement',
        mobile: 'Mobile Money',
        carte: 'Carte bancaire',
        credit: 'Crédit',
        non_specifie: 'Non spécifié',
    };
    return labels[libelle] || libelle;
};

// Fonction utilitaire pour valider les couleurs
const validerCouleur = (couleur) => {
    if (!couleur || couleur.trim() === '') {
        return '#6B7280'; // Couleur par défaut
    }

    // Vérifier si c'est un format hexadécimal valide
    if (/^#[0-9A-Fa-f]{6}$/.test(couleur)) {
        return couleur;
    }

    // Si ce n'est pas valide, retourner la couleur par défaut
    return '#6B7280';
};

const modesPaiementFiltres = ref([]);

watch(
    [modesPaiement, recherche, filtreStatut],
    () => {
        modesPaiementFiltres.value = modesPaiement.value.filter((mode) => {
            const matchesSearch =
                mode.libelle.toLowerCase().includes(recherche.value.toLowerCase()) ||
                mode.description?.toLowerCase().includes(recherche.value.toLowerCase());
            const matchesStatus = filtreStatut.value === '' || mode.actif === (filtreStatut.value === 'true');
            return matchesSearch && matchesStatus;
        });
    },
    { immediate: true },
);

// Chargement initial
onMounted(() => {
    chargerModesPaiement();
});
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}
</style>
