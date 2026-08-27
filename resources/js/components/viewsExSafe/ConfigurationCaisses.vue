<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">🏦 Configuration Caisses</h1>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_caisses }}</div>
                <div class="text-sm text-blue-700">Total caisses</div>
            </div>
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-2xl font-bold text-green-600">{{ stats.caisses_actives }}</div>
                <div class="text-sm text-green-700">Caisses actives</div>
            </div>
            <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                <div class="text-2xl font-bold text-purple-600">{{ stats.total_pieces }}</div>
                <div class="text-sm text-purple-700">Pièces de caisse</div>
            </div>
            <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                <div class="text-2xl font-bold text-orange-600">{{ stats.valeur_totale }}</div>
                <div class="text-sm text-orange-700">Valeur totale</div>
            </div>
        </div>

        <!-- Onglets -->
        <div class="mb-6 flex space-x-1 rounded-lg bg-white p-2 shadow">
            <button
                @click="ongletActif = 'caisses'"
                :class="ongletActif === 'caisses' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 transition-colors"
            >
                🏦 Caisses
            </button>
            <button
                @click="ongletActif = 'pieces'"
                :class="ongletActif === 'pieces' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 transition-colors"
            >
                💰 Pièces de caisse
            </button>
            <button
                @click="ongletActif = 'securite'"
                :class="ongletActif === 'securite' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 transition-colors"
            >
                🔐 Sécurité
            </button>
        </div>

        <!-- Contenu de l'onglet Caisses -->
        <div v-if="ongletActif === 'caisses'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-blue-700">🏦 Gestion des Caisses</h3>
                    <button @click="ouvrirModalCaisse()" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                        ➕ Ajouter caisse
                    </button>
                </div>

                <!-- Filtres -->
                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                        <input type="text" v-model="filtres.recherche" class="input" placeholder="Nom de la caisse..." />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                        <select v-model="filtres.statut" class="input">
                            <option value="">Tous les statuts</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">🏷️ Type</label>
                        <select v-model="filtres.type" class="input">
                            <option value="">Tous les types</option>
                            <option value="principale">Principale</option>
                            <option value="secondaire">Secondaire</option>
                            <option value="mobile">Mobile</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">🏢 Agence</label>
                        <select v-model="filtres.agence_id" class="input">
                            <option value="">Toutes les agences</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle || agence.nom }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Tableau des caisses -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Caisse</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Agence</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Caissier</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase">Solde initial</th>
                                <th class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase">Solde mouvements</th>
                                <th class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase">Solde actuel</th>
                                <th class="px-6 py-3 text-right text-xs font-medium tracking-wider text-gray-500 uppercase">Limite</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="caisse in caisses" :key="caisse.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="h-10 w-10 flex-shrink-0">
                                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100">
                                                <span class="font-semibold text-blue-600">🏦</span>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">{{ caisse.nom }}</div>
                                            <div class="text-sm text-gray-500">{{ caisse.description }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ caisse.agence }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span v-if="caisse.caissier" class="text-sm text-gray-900">{{ caisse.caissier }}</span>
                                    <span v-else class="text-sm text-gray-400 italic">Non assigné</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getTypeClass(caisse.type)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ caisse.type }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-right">
                                    <span class="font-medium text-gray-700">{{ formatMontant(caisse.solde_initial || 0) }}</span>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-right">
                                    <span :class="(caisse.solde_mouvements || 0) >= 0 ? 'font-medium text-blue-600' : 'font-medium text-red-600'">
                                        {{ (caisse.solde_mouvements || 0) >= 0 ? '+' : '' }}{{ caisse.solde_mouvements_formate || formatMontant(0) }}
                                    </span>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        ({{ (caisse.solde_mouvements || 0) >= 0 ? 'Entrées' : 'Sorties' }})
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-right">
                                    <span class="font-semibold text-green-600">{{ caisse.solde }}</span>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        = Initial + Mouvements
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-right text-gray-900">{{ caisse.limite }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(caisse.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ caisse.statut }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                    <button @click="editerCaisse(caisse)" class="mr-3 text-blue-600 hover:text-blue-900" title="Modifier">✏️</button>
                                    <button @click="voirDetailsCaisse(caisse)" class="mr-3 text-green-600 hover:text-green-900" title="Voir détails">
                                        👁️
                                    </button>
                                    <button @click="gererPieces(caisse)" class="mr-3 text-purple-600 hover:text-purple-900" title="Gérer pièces">
                                        💰
                                    </button>
                                    <button
                                        @click="configurerSecurite(caisse)"
                                        class="mr-3 text-orange-600 hover:text-orange-900"
                                        title="Configurer sécurité"
                                    >
                                        🔐
                                    </button>
                                    <button @click="supprimerCaisse(caisse)" class="text-red-600 hover:text-red-900" title="Supprimer">🗑️</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Pièces -->
        <div v-if="ongletActif === 'pieces'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-blue-700">💰 Gestion des Pièces de Caisse</h3>
                    <button @click="ouvrirModalPiece()" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                        ➕ Ajouter pièce
                    </button>
                </div>

                <!-- Inventaire des pièces -->
                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div v-for="piece in pieces" :key="piece.id" class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <div class="mb-2 flex items-center justify-between">
                            <div class="text-lg font-semibold">{{ piece.valeur }} FCFA</div>
                            <span :class="getPieceClass(piece.type)" class="rounded-full px-2 py-1 text-xs font-medium">
                                {{ piece.type }}
                            </span>
                        </div>
                        <div class="mb-2 text-sm text-gray-600">{{ piece.description }}</div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium">Quantité: {{ piece.quantite }}</span>
                            <span class="text-sm font-bold text-green-600">{{ piece.valeur_totale }} FCFA</span>
                        </div>
                        <div class="mt-3 flex justify-end space-x-2">
                            <button @click="editerPiece(piece)" class="text-sm text-blue-600 hover:text-blue-900">✏️</button>
                            <button @click="ajusterQuantite(piece)" class="text-sm text-green-600 hover:text-green-900">📊</button>
                        </div>
                    </div>
                </div>

                <!-- Résumé des pièces -->
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <h4 class="mb-2 font-semibold text-blue-800">📊 Résumé des Pièces</h4>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <div class="text-sm text-blue-600">Total espèces</div>
                            <div class="text-lg font-bold text-blue-800">{{ resume.total_especes }} FCFA</div>
                        </div>
                        <div>
                            <div class="text-sm text-blue-600">Total billets</div>
                            <div class="text-lg font-bold text-blue-800">{{ resume.total_billets }} FCFA</div>
                        </div>
                        <div>
                            <div class="text-sm text-blue-600">Valeur totale</div>
                            <div class="text-lg font-bold text-blue-800">{{ resume.valeur_totale }} FCFA</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Sécurité -->
        <div v-if="ongletActif === 'securite'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">🔐 Paramètres de Sécurité</h3>

                <!-- Configuration des limites -->
                <div class="space-y-6">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <h4 class="mb-4 font-semibold text-gray-800">💰 Limites de Caisse</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Limite journalière</label>
                                <input type="number" v-model="securite.limite_journaliere" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Limite transaction</label>
                                <input type="number" v-model="securite.limite_transaction" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Seuil d'alerte</label>
                                <input type="number" v-model="securite.seuil_alerte" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Limite de sécurité</label>
                                <input type="number" v-model="securite.limite_securite" class="input" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4">
                        <h4 class="mb-4 font-semibold text-gray-800">🔐 Contrôles d'Accès</h4>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="font-medium">Validation obligatoire</div>
                                    <div class="text-sm text-gray-600">Toutes les transactions importantes nécessitent une validation</div>
                                </div>
                                <input type="checkbox" v-model="securite.validation_obligatoire" class="h-4 w-4 rounded text-blue-600" />
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="font-medium">Double authentification</div>
                                    <div class="text-sm text-gray-600">Authentification à deux facteurs pour les caissiers</div>
                                </div>
                                <input type="checkbox" v-model="securite.double_auth" class="h-4 w-4 rounded text-blue-600" />
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="font-medium">Traçabilité complète</div>
                                    <div class="text-sm text-gray-600">Enregistrement de toutes les actions sur les caisses</div>
                                </div>
                                <input type="checkbox" v-model="securite.tracabilite" class="h-4 w-4 rounded text-blue-600" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4">
                        <h4 class="mb-4 font-semibold text-gray-800">⏰ Horaires de Fonctionnement</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Heure d'ouverture</label>
                                <input type="time" v-model="securite.heure_ouverture" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Heure de fermeture</label>
                                <input type="time" v-model="securite.heure_fermeture" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Jours ouverts</label>
                                <select v-model="securite.jours_ouverts" class="input">
                                    <option value="lundi_vendredi">Lundi - Vendredi</option>
                                    <option value="lundi_samedi">Lundi - Samedi</option>
                                    <option value="tous_jours">Tous les jours</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Fuseau horaire</label>
                                <select v-model="securite.fuseau_horaire" class="input">
                                    <option value="GMT">GMT</option>
                                    <option value="GMT+1">GMT+1</option>
                                    <option value="GMT+2">GMT+2</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="mt-6 flex justify-end space-x-3">
                    <button @click="sauvegarderSecurite" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                        💾 Sauvegarder
                    </button>
                    <button @click="restaurerDefauts" class="rounded bg-gray-600 px-4 py-2 text-white transition hover:bg-gray-700">
                        🔄 Restaurer défauts
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal pour ajouter/éditer caisse -->
        <transition name="modal">
            <div
                v-if="modalCaisseOuvert"
                class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4"
                @click.self="fermerModalCaisse"
            >
                <div class="max-h-[90vh] w-full max-w-2xl transform overflow-y-auto rounded-2xl bg-white shadow-2xl transition-all">
                    <!-- En-tête du modal -->
                    <div class="rounded-t-2xl bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="bg-opacity-20 rounded-lg bg-white p-2">
                                    <span class="text-3xl">🏦</span>
                                </div>
                                <div>
                                    <h3 class="text-2xl font-bold text-white">{{ modeEdition ? 'Modifier' : 'Nouvelle' }} caisse</h3>
                                    <p class="mt-1 text-sm text-blue-100">
                                        {{
                                            modeEdition
                                                ? 'Mettre à jour les informations de la caisse'
                                                : 'Créer une nouvelle caisse pour votre agence'
                                        }}
                                    </p>
                                </div>
                            </div>
                            <button @click="fermerModalCaisse" class="hover:bg-opacity-20 rounded-lg p-2 text-white transition-colors hover:bg-white">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Corps du modal -->
                    <form @submit.prevent="sauvegarderCaisse" class="p-6">
                        <!-- Section 1: Informations générales -->
                        <div class="mb-6">
                            <div class="mb-4 flex items-center">
                                <div class="mr-3 rounded-lg bg-blue-100 p-2">
                                    <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                        />
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Informations générales</h4>
                            </div>
                            <div class="grid grid-cols-1 gap-4 rounded-xl bg-gray-50 p-4 md:grid-cols-2">
                                <div class="md:col-span-2">
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">
                                            📝 Nom de la caisse
                                            <span class="ml-1 text-red-500">*</span>
                                        </span>
                                    </label>
                                    <input
                                        type="text"
                                        v-model="formCaisse.nom_caisse"
                                        class="w-full rounded-lg border border-gray-300 px-4 py-3 transition focus:border-transparent focus:ring-2 focus:ring-blue-500"
                                        placeholder="Ex: Caisse Principale Abidjan"
                                        required
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">💬 Description</span>
                                    </label>
                                    <textarea
                                        v-model="formCaisse.description"
                                        rows="3"
                                        class="w-full rounded-lg border border-gray-300 px-4 py-3 transition focus:border-transparent focus:ring-2 focus:ring-blue-500"
                                        placeholder="Décrivez l'usage ou les particularités de cette caisse..."
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Localisation et responsable -->
                        <div class="mb-6">
                            <div class="mb-4 flex items-center">
                                <div class="mr-3 rounded-lg bg-purple-100 p-2">
                                    <svg class="h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                        />
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Localisation et responsable</h4>
                            </div>
                            <div class="grid grid-cols-1 gap-4 rounded-xl bg-gray-50 p-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">
                                            🏢 Agence
                                            <span class="ml-1 text-red-500">*</span>
                                        </span>
                                    </label>
                                    <select
                                        v-model="formCaisse.agence_id"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition focus:border-transparent focus:ring-2 focus:ring-blue-500"
                                        required
                                    >
                                        <option value="">Sélectionner une agence</option>
                                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                            {{ agence.libelle || agence.nom }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">👤 Caissier responsable</span>
                                    </label>
                                    <select
                                        v-model="formCaisse.caissier_id"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition focus:border-transparent focus:ring-2 focus:ring-blue-500 disabled:cursor-not-allowed disabled:bg-gray-100"
                                        :disabled="!formCaisse.agence_id"
                                    >
                                        <option value="">
                                            {{
                                                formCaisse.agence_id
                                                    ? caissiers.length > 0
                                                        ? 'Aucun caissier assigné'
                                                        : 'Aucun caissier disponible'
                                                    : "Sélectionnez d'abord une agence"
                                            }}
                                        </option>
                                        <option v-for="caissier in caissiers" :key="caissier.id" :value="caissier.id">
                                            {{ caissier.nom }}
                                        </option>
                                    </select>
                                    <p v-if="!formCaisse.agence_id" class="mt-1 flex items-center text-xs text-amber-600">
                                        <svg class="mr-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                fill-rule="evenodd"
                                                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        Veuillez d'abord sélectionner une agence
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Configuration -->
                        <div class="mb-6">
                            <div class="mb-4 flex items-center">
                                <div class="mr-3 rounded-lg bg-green-100 p-2">
                                    <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                        />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Configuration</h4>
                            </div>
                            <div class="grid grid-cols-1 gap-4 rounded-xl bg-gray-50 p-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">
                                            🏷️ Type de caisse
                                            <span class="ml-1 text-red-500">*</span>
                                        </span>
                                    </label>
                                    <select
                                        v-model="formCaisse.type"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition focus:border-transparent focus:ring-2 focus:ring-blue-500"
                                        required
                                    >
                                        <option value="principale">🏆 Caisse principale</option>
                                        <option value="secondaire">📦 Caisse secondaire</option>
                                        <option value="mobile">📱 Caisse mobile</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">
                                            📊 Statut
                                            <span class="ml-1 text-red-500">*</span>
                                        </span>
                                    </label>
                                    <select
                                        v-model="formCaisse.statut"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition focus:border-transparent focus:ring-2 focus:ring-blue-500"
                                        required
                                    >
                                        <option value="active">✅ Active</option>
                                        <option value="inactive">❌ Inactive</option>
                                        <option value="maintenance">🔧 Maintenance</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Montants -->
                        <div class="mb-6">
                            <div class="mb-4 flex items-center">
                                <div class="mr-3 rounded-lg bg-orange-100 p-2">
                                    <svg class="h-5 w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                        />
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Montants</h4>
                            </div>
                            <div class="grid grid-cols-1 gap-4 rounded-xl bg-gray-50 p-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">💰 Solde initial</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            type="number"
                                            v-model="formCaisse.solde_initial"
                                            class="w-full rounded-lg border border-gray-300 px-4 py-3 pr-16 transition focus:border-transparent focus:ring-2 focus:ring-blue-500"
                                            min="0"
                                            step="1"
                                            placeholder="0"
                                        />
                                        <span class="absolute top-3 right-4 font-medium text-gray-500">FCFA</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        <span class="flex items-center">🔒 Limite journalière</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            type="number"
                                            v-model="formCaisse.limite_journaliere"
                                            class="w-full rounded-lg border border-gray-300 px-4 py-3 pr-16 transition focus:border-transparent focus:ring-2 focus:ring-blue-500"
                                            min="0"
                                            step="1"
                                            placeholder="0"
                                        />
                                        <span class="absolute top-3 right-4 font-medium text-gray-500">FCFA</span>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Laisser 0 pour aucune limite</p>
                                </div>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                            <button
                                type="button"
                                @click="fermerModalCaisse"
                                class="flex items-center space-x-2 rounded-lg bg-gray-100 px-6 py-3 font-medium text-gray-700 transition-colors hover:bg-gray-200"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Annuler</span>
                            </button>
                            <button
                                type="submit"
                                class="flex items-center space-x-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3 font-medium text-white shadow-lg transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-xl"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>{{ modeEdition ? '✏️ Modifier' : '➕ Créer' }} la caisse</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>

        <!-- Modal de confirmation de suppression -->
        <transition name="modal">
            <div
                v-if="modalConfirmationOuvert"
                class="bg-opacity-50 fixed inset-0 z-[60] flex items-center justify-center bg-black p-4"
                @click.self="annulerSuppression"
            >
                <div class="w-full max-w-md transform rounded-2xl bg-white shadow-2xl transition-all">
                    <!-- En-tête -->
                    <div class="rounded-t-2xl bg-gradient-to-r from-red-600 to-red-700 px-6 py-5">
                        <div class="flex items-center space-x-3">
                            <div class="bg-opacity-20 rounded-lg bg-white p-2">
                                <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                    />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white">Confirmer la suppression</h3>
                            </div>
                        </div>
                    </div>

                    <!-- Corps -->
                    <div class="p-6">
                        <div class="mb-6">
                            <p class="mb-4 text-base text-gray-700">Êtes-vous sûr de vouloir supprimer cette caisse ?</p>
                            <div v-if="caisseASupprimer" class="rounded-lg border border-red-200 bg-red-50 p-4">
                                <div class="flex items-center space-x-3">
                                    <div class="h-12 w-12 flex-shrink-0">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
                                            <span class="text-2xl font-semibold text-red-600">🏦</span>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="text-base font-semibold text-gray-900">
                                            {{ caisseASupprimer.nom }}
                                        </div>
                                        <div class="text-sm text-gray-600">{{ caisseASupprimer.agence }}</div>
                                        <div class="text-sm text-gray-600">Type: {{ caisseASupprimer.type }}</div>
                                    </div>
                                </div>
                            </div>
                            <p class="mt-4 text-sm font-medium text-red-600">⚠️ Cette action est irréversible !</p>
                        </div>

                        <!-- Boutons -->
                        <div class="flex justify-end space-x-3">
                            <button
                                type="button"
                                @click="annulerSuppression"
                                class="flex items-center space-x-2 rounded-lg bg-gray-100 px-6 py-3 font-medium text-gray-700 transition-colors hover:bg-gray-200"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Annuler</span>
                            </button>
                            <button
                                type="button"
                                @click="confirmerSuppression"
                                class="flex items-center space-x-2 rounded-lg bg-gradient-to-r from-red-600 to-red-700 px-6 py-3 font-medium text-white shadow-lg transition-all hover:from-red-700 hover:to-red-800 hover:shadow-xl"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                    />
                                </svg>
                                <span>🗑️ Supprimer définitivement</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </transition>

        <!-- Modal des détails de la caisse -->
        <transition name="modal">
            <div
                v-if="modalDetailsOuvert"
                class="bg-opacity-50 fixed inset-0 z-[60] flex items-center justify-center bg-black p-4"
                @click.self="fermerModalDetails"
            >
                <div class="max-h-[90vh] w-full max-w-3xl transform overflow-y-auto rounded-2xl bg-white shadow-2xl transition-all">
                    <!-- En-tête -->
                    <div class="rounded-t-2xl bg-gradient-to-r from-green-600 to-green-700 px-6 py-5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="bg-opacity-20 rounded-lg bg-white p-2">
                                    <span class="text-3xl">🏦</span>
                                </div>
                                <div>
                                    <h3 class="text-2xl font-bold text-white">Détails de la caisse</h3>
                                    <p class="mt-1 text-sm text-green-100">Informations complètes</p>
                                </div>
                            </div>
                            <button
                                @click="fermerModalDetails"
                                class="hover:bg-opacity-20 rounded-lg p-2 text-white transition-colors hover:bg-white"
                            >
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Corps -->
                    <div v-if="caisseDetails" class="space-y-6 p-6">
                        <!-- Informations générales -->
                        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                            <h4 class="mb-3 flex items-center font-semibold text-blue-800">
                                <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                                Informations générales
                            </h4>
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div>
                                    <div class="text-sm font-medium text-blue-600">Nom</div>
                                    <div class="text-gray-900">{{ caisseDetails.nom }}</div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-blue-600">Agence</div>
                                    <div class="text-gray-900">{{ caisseDetails.agence }}</div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-blue-600">Type</div>
                                    <div>
                                        <span :class="getTypeClass(caisseDetails.type)" class="rounded-full px-2 py-1 text-xs font-medium">{{
                                            caisseDetails.type
                                        }}</span>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-blue-600">Statut</div>
                                    <div>
                                        <span :class="getStatutClass(caisseDetails.statut)" class="rounded-full px-2 py-1 text-xs font-medium">{{
                                            caisseDetails.statut
                                        }}</span>
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <div class="text-sm font-medium text-blue-600">Description</div>
                                    <div class="text-gray-900">{{ caisseDetails.description || 'Aucune description' }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Responsabilité -->
                        <div class="rounded-xl border border-purple-200 bg-purple-50 p-4">
                            <h4 class="mb-3 flex items-center font-semibold text-purple-800">
                                <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                    />
                                </svg>
                                Responsabilité
                            </h4>
                            <div>
                                <div class="text-sm font-medium text-purple-600">Caissier responsable</div>
                                <div class="text-gray-900">{{ caisseDetails.caissier || 'Non assigné' }}</div>
                            </div>
                        </div>

                        <!-- Finances -->
                        <div class="rounded-xl border border-green-200 bg-green-50 p-4">
                            <h4 class="mb-3 flex items-center font-semibold text-green-800">
                                <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                                Informations financières
                            </h4>
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div>
                                    <div class="text-sm font-medium text-green-600">Solde actuel</div>
                                    <div class="text-xl font-bold text-green-700">{{ caisseDetails.solde }}</div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-green-600">Limite journalière</div>
                                    <div class="text-gray-900">{{ caisseDetails.limite }}</div>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-green-600">Solde initial</div>
                                    <div class="text-gray-900">{{ caisseDetails.solde_initial_formate || '0 FCFA' }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Dates -->
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-3 flex items-center font-semibold text-gray-800">
                                <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                    />
                                </svg>
                                Dates
                            </h4>
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div>
                                    <div class="text-sm font-medium text-gray-600">Date de création</div>
                                    <div class="text-gray-900">{{ caisseDetails.created_at }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Historique des mouvements -->
                        <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
                            <div class="mb-4 flex items-center justify-between">
                                <h4 class="flex items-center font-semibold text-orange-800">
                                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"
                                        />
                                    </svg>
                                    Historique des opérations
                                </h4>
                                <button
                                    @click="chargerHistorique"
                                    :disabled="chargementHistorique"
                                    class="flex items-center space-x-2 rounded-lg bg-orange-600 px-3 py-1.5 text-sm font-medium text-white transition-colors hover:bg-orange-700 disabled:opacity-50"
                                >
                                    <svg v-if="!chargementHistorique" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                        />
                                    </svg>
                                    <span v-if="chargementHistorique">Chargement...</span>
                                    <span v-else>📊 Voir l'historique</span>
                                </button>
                            </div>

                            <!-- Résumé -->
                            <div v-if="historiqueMouvements" class="mb-4 grid grid-cols-2 gap-4 rounded-lg bg-white p-3">
                                <div>
                                    <div class="text-xs text-gray-500">Total entrées</div>
                                    <div class="text-lg font-bold text-green-600">{{ formatMontant(historiqueMouvements.total_entrees) }}</div>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-500">Total sorties</div>
                                    <div class="text-lg font-bold text-red-600">{{ formatMontant(historiqueMouvements.total_sorties) }}</div>
                                </div>
                                <div class="col-span-2">
                                    <div class="text-xs text-gray-500">Nombre d'opérations</div>
                                    <div class="text-lg font-bold text-gray-800">{{ historiqueMouvements.nombre_mouvements }} opération(s)</div>
                                </div>
                            </div>

                            <!-- Liste des mouvements -->
                            <div
                                v-if="historiqueMouvements && historiqueMouvements.historique && historiqueMouvements.historique.length > 0"
                                class="max-h-96 overflow-y-auto"
                            >
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="sticky top-0 bg-orange-100">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-medium tracking-wider text-orange-800 uppercase">Date</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium tracking-wider text-orange-800 uppercase">Type</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium tracking-wider text-orange-800 uppercase">
                                                Description
                                            </th>
                                            <th class="px-3 py-2 text-right text-xs font-medium tracking-wider text-orange-800 uppercase">Montant</th>
                                            <th class="px-3 py-2 text-right text-xs font-medium tracking-wider text-orange-800 uppercase">
                                                Solde cumulé
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr v-for="mouvement in historiqueMouvements.historique" :key="mouvement.id" class="hover:bg-gray-50">
                                            <td class="px-3 py-2 text-xs whitespace-nowrap text-gray-600">{{ mouvement.date_operation }}</td>
                                            <td class="px-3 py-2 whitespace-nowrap">
                                                <span
                                                    :class="mouvement.impact >= 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                                >
                                                    {{ mouvement.type_libelle }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 text-xs text-gray-700">
                                                <div>{{ mouvement.description || mouvement.motif || '-' }}</div>
                                                <div v-if="mouvement.caisse_destination" class="text-xs text-gray-500">
                                                    → {{ mouvement.caisse_destination }}
                                                </div>
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right text-xs font-semibold whitespace-nowrap"
                                                :class="mouvement.impact >= 0 ? 'text-green-600' : 'text-red-600'"
                                            >
                                                {{ mouvement.impact_formate }}
                                            </td>
                                            <td class="px-3 py-2 text-right text-xs font-bold whitespace-nowrap text-gray-800">
                                                {{ mouvement.solde_cumule_formate }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div
                                v-else-if="historiqueMouvements && historiqueMouvements.historique && historiqueMouvements.historique.length === 0"
                                class="py-8 text-center text-sm text-gray-500"
                            >
                                Aucun mouvement enregistré pour cette caisse
                            </div>
                            <div v-else class="py-8 text-center text-sm text-gray-400">
                                Cliquez sur "Voir l'historique" pour charger les opérations
                            </div>
                        </div>
                    </div>

                    <!-- Bouton fermer -->
                    <div class="px-6 pb-6">
                        <button
                            @click="fermerModalDetails"
                            class="w-full rounded-lg bg-gray-100 px-6 py-3 font-medium text-gray-700 transition-colors hover:bg-gray-200"
                        >
                            Fermer
                        </button>
                    </div>
                </div>
            </div>
        </transition>

        <!-- Notification Toast -->
        <transition name="notification">
            <div
                v-if="notification.visible"
                :class="[
                    'fixed top-4 right-4 z-[70] flex max-w-md min-w-[300px] items-center space-x-3 rounded-lg px-6 py-4 shadow-2xl',
                    notification.type === 'success' ? 'bg-green-500 text-white' : '',
                    notification.type === 'error' ? 'bg-red-500 text-white' : '',
                    notification.type === 'warning' ? 'bg-amber-500 text-white' : '',
                    notification.type === 'info' ? 'bg-blue-500 text-white' : '',
                ]"
            >
                <div class="flex-shrink-0">
                    <svg v-if="notification.type === 'success'" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg v-else-if="notification.type === 'error'" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <svg v-else-if="notification.type === 'warning'" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                        />
                    </svg>
                    <svg v-else class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>
                <div class="flex-1 font-medium">{{ notification.message }}</div>
                <button @click="notification.visible = false" class="flex-shrink-0 transition-opacity hover:opacity-75">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </transition>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { onMounted, reactive, ref, watch } from 'vue';

// État réactif
const ongletActif = ref('caisses');
const modalCaisseOuvert = ref(false);
const modeEdition = ref(false);
const notification = ref({ visible: false, message: '', type: 'success' });
const modalConfirmationOuvert = ref(false);
const caisseASupprimer = ref(null);
const modalDetailsOuvert = ref(false);
const caisseDetails = ref(null);
const historiqueMouvements = ref(null);
const chargementHistorique = ref(false);

// Données
const caisses = ref([]);
const pieces = ref([]);
const agences = ref([]);
const caissiers = ref([]);

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    type: '',
    agence_id: '',
});

// Statistiques
const stats = reactive({
    total_caisses: 0,
    caisses_actives: 0,
    total_pieces: 0,
    valeur_totale: '0 FCFA',
});

// Résumé des pièces
const resume = reactive({
    total_especes: '0 FCFA',
    total_billets: '0 FCFA',
    valeur_totale: '0 FCFA',
});

// Sécurité
const securite = reactive({
    limite_journaliere: 0,
    limite_transaction: 0,
    seuil_alerte: 0,
    limite_securite: 0,
    validation_obligatoire: false,
    double_auth: false,
    tracabilite: false,
    heure_ouverture: '08:00',
    heure_fermeture: '18:00',
    jours_ouverts: 'lundi_vendredi',
    fuseau_horaire: 'GMT+1',
});

// Formulaires
const formCaisse = reactive({
    id: null,
    nom_caisse: '',
    description: '',
    agence_id: '',
    caissier_id: '',
    type: 'principale',
    statut: 'active',
    solde_initial: 0,
    solde_actuel: 0,
    limite_journaliere: 0,
});

// Méthodes
const getTypeClass = (type: string) => {
    switch (type) {
        case 'principale':
            return 'bg-blue-100 text-blue-800';
        case 'secondaire':
            return 'bg-green-100 text-green-800';
        case 'mobile':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'active':
            return 'bg-green-100 text-green-800';
        case 'inactive':
            return 'bg-red-100 text-red-800';
        case 'maintenance':
            return 'bg-yellow-100 text-yellow-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getPieceClass = (type: string) => {
    switch (type) {
        case 'billet':
            return 'bg-green-100 text-green-800';
        case 'piece':
            return 'bg-blue-100 text-blue-800';
        case 'monnaie':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const ouvrirModalCaisse = (caisse = null) => {
    if (caisse) {
        Object.assign(formCaisse, {
            id: caisse.id,
            nom_caisse: caisse.nom,
            description: caisse.description,
            agence_id: caisse.agence_id,
            caissier_id: caisse.caissier_id,
            type: caisse.type,
            statut: caisse.statut,
            solde_initial: caisse.solde_initial,
            solde_actuel: caisse.solde_actuel,
            limite_journaliere: caisse.limite_journaliere,
        });
        modeEdition.value = true;
    } else {
        Object.assign(formCaisse, {
            id: null,
            nom_caisse: '',
            description: '',
            agence_id: '',
            caissier_id: '',
            type: 'principale',
            statut: 'active',
            solde_initial: 0,
            solde_actuel: 0,
            limite_journaliere: 0,
        });
        modeEdition.value = false;
    }
    modalCaisseOuvert.value = true;
};

const fermerModalCaisse = () => {
    modalCaisseOuvert.value = false;
    modeEdition.value = false;
};

const sauvegarderCaisse = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/caisses/${formCaisse.id}`, formCaisse);
        } else {
            await axiosInstance.post('/caisses', formCaisse);
        }
        fermerModalCaisse();
        await chargerDonnees();
        afficherNotification(modeEdition.value ? '✅ Caisse modifiée avec succès!' : '✅ Caisse créée avec succès!', 'success');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        afficherNotification('❌ Erreur lors de la sauvegarde de la caisse', 'error');
    }
};

const editerCaisse = (caisse: any) => {
    ouvrirModalCaisse(caisse);
};

const voirDetailsCaisse = async (caisse: any) => {
    try {
        const response = await axiosInstance.get(`/caisses/${caisse.id}`);
        caisseDetails.value = response.data;
        modalDetailsOuvert.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        afficherNotification('❌ Erreur lors du chargement des détails', 'error');
    }
};

const fermerModalDetails = () => {
    modalDetailsOuvert.value = false;
    caisseDetails.value = null;
    historiqueMouvements.value = null;
};

const chargerHistorique = async () => {
    if (!caisseDetails.value?.id) return;

    chargementHistorique.value = true;
    try {
        const response = await axiosInstance.get(`/caisses/${caisseDetails.value.id}/historique`);
        if (response.data.success) {
            historiqueMouvements.value = response.data;
        } else {
            afficherNotification("❌ Erreur lors du chargement de l'historique", 'error');
        }
    } catch (error) {
        console.error("Erreur lors du chargement de l'historique:", error);
        afficherNotification("❌ Erreur lors du chargement de l'historique", 'error');
    } finally {
        chargementHistorique.value = false;
    }
};

const formatMontant = (montant: number | string) => {
    if (!montant) return '0 FCFA';
    const num = typeof montant === 'string' ? parseFloat(montant) : montant;
    return (
        new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(num) + ' FCFA'
    );
};

const gererPieces = (caisse: any) => {
    afficherNotification('💰 Gestion des pièces en développement...', 'info');
    // TODO: Implémenter la gestion des pièces
    console.log('Gérer pièces:', caisse);
};

const configurerSecurite = (caisse: any) => {
    afficherNotification('🔐 Configuration sécurité en développement...', 'info');
    // TODO: Implémenter la configuration de sécurité
    console.log('Configurer sécurité:', caisse);
};

const supprimerCaisse = (caisse: any) => {
    caisseASupprimer.value = caisse;
    modalConfirmationOuvert.value = true;
};

const confirmerSuppression = async () => {
    if (!caisseASupprimer.value) return;

    try {
        await axiosInstance.delete(`/caisses/${(caisseASupprimer.value as any).id}`);
        modalConfirmationOuvert.value = false;
        caisseASupprimer.value = null;
        await chargerDonnees();
        afficherNotification('🗑️ Caisse supprimée avec succès!', 'success');
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        afficherNotification('❌ Erreur lors de la suppression de la caisse', 'error');
    }
};

const annulerSuppression = () => {
    modalConfirmationOuvert.value = false;
    caisseASupprimer.value = null;
};

const ouvrirModalPiece = () => {
    console.log('Ouvrir modal pièce');
};

const editerPiece = (piece: any) => {
    console.log('Éditer pièce:', piece);
};

const ajusterQuantite = (piece: any) => {
    console.log('Ajuster quantité:', piece);
};

const sauvegarderSecurite = async () => {
    try {
        await axiosInstance.post('/caisses/securite', securite);
        afficherNotification('🔐 Paramètres de sécurité sauvegardés avec succès!', 'success');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        afficherNotification('❌ Erreur lors de la sauvegarde des paramètres', 'error');
    }
};

const restaurerDefauts = () => {
    Object.assign(securite, {
        limite_journaliere: 1000000,
        limite_transaction: 500000,
        seuil_alerte: 800000,
        limite_securite: 1200000,
        validation_obligatoire: true,
        double_auth: false,
        tracabilite: true,
        heure_ouverture: '08:00',
        heure_fermeture: '18:00',
        jours_ouverts: 'lundi_vendredi',
        fuseau_horaire: 'GMT+1',
    });
    afficherNotification('🔄 Paramètres par défaut restaurés!', 'success');
};

const afficherNotification = (message: string, type: 'success' | 'error' | 'warning' | 'info' = 'success') => {
    notification.value = { visible: true, message, type };
    setTimeout(() => {
        notification.value.visible = false;
    }, 3000);
};

const chargerCaissiers = async (agenceId: string | null = null) => {
    try {
        const url = agenceId ? `/caisses/caissiers?agence_id=${agenceId}` : '/caisses/caissiers';
        const response = await axiosInstance.get(url);
        caissiers.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des caissiers:', error);
        caissiers.value = [];
    }
};

const chargerDonnees = async () => {
    try {
        // Charger les caisses avec filtres
        const params = new URLSearchParams();
        if (filtres.recherche) params.append('recherche', filtres.recherche);
        if (filtres.statut) params.append('statut', filtres.statut);
        if (filtres.type) params.append('type', filtres.type);
        if (filtres.agence_id) params.append('agence_id', filtres.agence_id);

        const caissesRes = await axiosInstance.get(`/caisses?${params.toString()}`);
        caisses.value = caissesRes.data;

        // Charger les agences
        const agencesRes = await axiosInstance.get('/caisses/agences');
        agences.value = agencesRes.data;

        // Charger tous les caissiers (initial)
        await chargerCaissiers();

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/caisses/statistiques');
        Object.assign(stats, statsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        afficherNotification('❌ Erreur lors du chargement des données', 'error');
    }
};

// Watcher pour recharger les caissiers quand l'agence change
watch(
    () => formCaisse.agence_id,
    async (newAgenceId, oldAgenceId) => {
        if (newAgenceId !== oldAgenceId) {
            // Réinitialiser le caissier sélectionné
            formCaisse.caissier_id = '';

            // Recharger les caissiers de l'agence sélectionnée
            if (newAgenceId) {
                await chargerCaissiers(newAgenceId);
            } else {
                caissiers.value = [];
            }
        }
    },
);

// Watchers pour recharger automatiquement les données quand les filtres changent
watch(
    () => filtres.recherche,
    () => {
        chargerDonnees();
    },
);

watch(
    () => filtres.statut,
    () => {
        chargerDonnees();
    },
);

watch(
    () => filtres.agence_id,
    () => {
        chargerDonnees();
    },
);

watch(
    () => filtres.type,
    () => {
        chargerDonnees();
    },
);

// Chargement initial
onMounted(async () => {
    await chargerDonnees();
});
</script>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}

/* Animation du modal */
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.3s ease;
}

.modal-enter-active .bg-white,
.modal-leave-active .bg-white {
    transition:
        transform 0.3s ease,
        opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from .bg-white,
.modal-leave-to .bg-white {
    transform: scale(0.95);
    opacity: 0;
}

.modal-enter-to .bg-white,
.modal-leave-from .bg-white {
    transform: scale(1);
    opacity: 1;
}

/* Animation des notifications */
.notification-enter-active {
    animation: slideInRight 0.4s ease-out;
}

.notification-leave-active {
    animation: slideOutRight 0.3s ease-in;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}
</style>
