<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-4 sm:p-6">
        <div
            class="relative mb-5 overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-blue-950 to-indigo-950 px-5 py-5 shadow-lg shadow-slate-900/10 sm:px-6 sm:py-6"
        >
            <div class="pointer-events-none absolute -top-24 -right-16 h-56 w-56 rounded-full bg-blue-500/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-indigo-500/20 blur-3xl"></div>

            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-3.5">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-white ring-1 ring-white/20 backdrop-blur sm:h-12 sm:w-12"
                    >
                        <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M3 10l9-6 9 6M4.5 10h15M5 10v7m4-7v7m6-7v7m4-7v7M4 17h16v3H4z"
                            />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold tracking-[0.2em] text-blue-300 uppercase sm:text-[11px]">Gestion financière · Trésorerie</p>
                        <h1 class="mt-1 truncate text-xl font-black tracking-tight text-white sm:text-2xl">{{ enTeteOnglet.titre }}</h1>
                        <p class="mt-0.5 truncate text-xs text-blue-100/75 sm:text-sm">{{ enTeteOnglet.sousTitre }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-blue-100 ring-1 ring-white/10 sm:text-[11px]"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Paramètres trésorerie
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-blue-100 ring-1 ring-white/10 sm:text-[11px]"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-400"></span> Plan OHADA
                    </span>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div v-if="ongletActif !== 'banques'" class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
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
        <div class="mb-6 flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
            <button
                @click="ongletActif = 'caisses'"
                :class="ongletActif === 'caisses' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
            >
                <span>🏦</span> Caisses
            </button>
            <button
                @click="ongletActif = 'pieces'"
                :class="ongletActif === 'pieces' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
            >
                <span>💰</span> Pièces de caisse
            </button>
            <button
                @click="ongletActif = 'banques'"
                :class="ongletActif === 'banques' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
            >
                <span>🏛️</span> Configuration banques
            </button>
            <button
                @click="ongletActif = 'securite'"
                :class="ongletActif === 'securite' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
            >
                <span>🔐</span> Sécurité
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
                                <td class="px-6 py-4 text-right text-sm whitespace-nowrap">
                                    <span class="font-medium text-gray-700">{{ formatMontant(caisse.solde_initial || 0) }}</span>
                                </td>
                                <td class="px-6 py-4 text-right text-sm whitespace-nowrap">
                                    <span :class="(caisse.solde_mouvements || 0) >= 0 ? 'font-medium text-blue-600' : 'font-medium text-red-600'">
                                        {{ (caisse.solde_mouvements || 0) >= 0 ? '+' : '' }}{{ caisse.solde_mouvements_formate || formatMontant(0) }}
                                    </span>
                                    <div class="mt-0.5 text-xs text-gray-500">
                                        ({{ (caisse.solde_mouvements || 0) >= 0 ? 'Entrées' : 'Sorties' }})
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right text-sm whitespace-nowrap">
                                    <span class="font-semibold text-green-600">{{ displayNumber(caisse.solde) }}</span>
                                    <div class="mt-0.5 text-xs text-gray-500">= Initial + Mouvements</div>
                                </td>
                                <td class="px-6 py-4 text-right text-sm whitespace-nowrap text-gray-900">{{ caisse.limite }}</td>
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
                            <span class="text-sm font-medium">Quantité: {{ displayNumber(piece.quantite) }}</span>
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

        <!-- Contenu de l'onglet Banques -->
        <div v-if="ongletActif === 'banques'" class="space-y-6">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 via-blue-50/40 to-white px-4 py-5 sm:px-6">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                            <span
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-600/20"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M3 10l9-6 9 6M4.5 10h15M5 10v7m4-7v7m6-7v7m4-7v7M4 17h16v3H4z"
                                    />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold tracking-[0.16em] text-blue-600 uppercase">Paramètres trésorerie</p>
                                <h3 class="mt-1 text-xl font-black tracking-tight text-slate-900">Configuration des banques</h3>
                                <p class="mt-1 text-sm text-slate-500">Gérez les banques partenaires utilisées pour les opérations de trésorerie.</p>
                            </div>
                        </div>
                        <button
                            @click="ouvrirModalBanque()"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 sm:w-auto"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nouvelle banque
                        </button>
                    </div>
                </div>

                <div class="p-4 sm:p-6">
                    <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-bold tracking-widest text-slate-400 uppercase">Total</p>
                            <p class="mt-2 text-2xl font-black text-slate-900 tabular-nums">{{ banquesStats.total }}</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                            <p class="text-[11px] font-bold tracking-widest text-emerald-600/80 uppercase">Actives</p>
                            <p class="mt-2 text-2xl font-black text-emerald-700 tabular-nums">{{ banquesStats.actives }}</p>
                        </div>
                        <div class="rounded-2xl border border-amber-100 bg-amber-50/60 p-4">
                            <p class="text-[11px] font-bold tracking-widest text-amber-600/80 uppercase">Inactives</p>
                            <p class="mt-2 text-2xl font-black text-amber-700 tabular-nums">{{ banquesStats.inactives }}</p>
                        </div>
                        <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                            <p class="text-[11px] font-bold tracking-widest text-blue-600/80 uppercase">Comptes</p>
                            <p class="mt-2 text-2xl font-black text-blue-700 tabular-nums">{{ banquesStats.comptes }}</p>
                        </div>
                    </div>

                    <div class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <div class="md:col-span-2 xl:col-span-1">
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Recherche</label>
                                <input v-model="filtresBanques.search" type="text" class="input" placeholder="Code, libellé, pays..." />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Pays</label>
                                <select v-model="filtresBanques.pays" class="input">
                                    <option value="">Tous les pays</option>
                                    <option v-for="p in paysBanqueOptions" :key="p" :value="p">{{ p }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Devise</label>
                                <select v-model="filtresBanques.devise" class="input">
                                    <option value="">Toutes</option>
                                    <option v-for="d in devisesBanqueOptions" :key="d.value" :value="d.value">{{ d.label }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Statut</label>
                                <select v-model="filtresBanques.statut" class="input">
                                    <option value="">Tous</option>
                                    <option value="actif">Actives</option>
                                    <option value="inactif">Inactives</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-slate-500">
                                <span class="font-semibold text-slate-700">{{ banquesFiltrees.length }}</span> banque(s)
                            </p>
                            <div class="flex gap-2">
                                <button
                                    @click="reinitialiserFiltresBanques"
                                    class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 sm:flex-none"
                                >
                                    Réinitialiser
                                </button>
                                <button
                                    @click="chargerBanques"
                                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 sm:flex-none"
                                >
                                    Actualiser
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-200">
                        <div v-if="chargementBanques" class="space-y-3 p-6">
                            <div v-for="n in 4" :key="n" class="h-12 animate-pulse rounded-xl bg-slate-100"></div>
                        </div>
                        <div v-else-if="banquesFiltrees.length === 0" class="px-6 py-14 text-center">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M3 10l9-6 9 6M4.5 10h15M5 10v7m4-7v7m6-7v7m4-7v7M4 17h16v3H4z"
                                    />
                                </svg>
                            </div>
                            <h4 class="mt-4 text-base font-bold text-slate-900">Aucune banque trouvée</h4>
                            <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                                Ajoutez une banque pour l'utiliser dans vos opérations de trésorerie.
                            </p>
                            <button
                                @click="ouvrirModalBanque()"
                                class="mt-5 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
                            >
                                Ajouter une banque
                            </button>
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3.5 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase sm:px-5">
                                            Banque
                                        </th>
                                        <th class="px-4 py-3.5 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase sm:px-5">
                                            Comptabilité
                                        </th>
                                        <th
                                            class="hidden px-5 py-3.5 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase lg:table-cell"
                                        >
                                            Contact
                                        </th>
                                        <th class="px-4 py-3.5 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase sm:px-5">
                                            Statut
                                        </th>
                                        <th class="px-4 py-3.5 text-right text-[11px] font-bold tracking-wider text-slate-500 uppercase sm:px-5">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="banque in banquesFiltrees" :key="banque.id" class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-4 sm:px-5">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-bold text-white"
                                                >
                                                    {{ (banque.code || 'B').slice(0, 2).toUpperCase() }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <p class="truncate text-sm font-bold text-slate-900">{{ banque.libelle }}</p>
                                                        <span
                                                            class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-600"
                                                            >{{ banque.code }}</span
                                                        >
                                                    </div>
                                                    <p class="mt-0.5 truncate text-xs text-slate-500">
                                                        {{ banque.pays || '—' }} · {{ banque.devise || 'FCFA' }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 sm:px-5">
                                            <p class="text-sm text-slate-700">
                                                <span class="text-slate-400">Journal:</span> {{ banque.code_journal || '—' }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                <span class="text-slate-400">Compte:</span> {{ banque.compte || '—' }}
                                                <span class="text-slate-300">·</span> Cl. {{ banque.classe || '—' }}
                                            </p>
                                        </td>
                                        <td class="hidden px-5 py-4 lg:table-cell">
                                            <p class="max-w-[220px] truncate text-sm text-slate-700">{{ banque.adresse || '—' }}</p>
                                            <p class="mt-0.5 truncate text-xs text-slate-500">
                                                {{ banque.telephone || banque.email || 'Aucun contact' }}
                                            </p>
                                        </td>
                                        <td class="px-4 py-4 sm:px-5">
                                            <button
                                                @click="toggleStatutBanque(banque)"
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 transition"
                                                :class="
                                                    banque.actif
                                                        ? 'bg-emerald-50 text-emerald-700 ring-emerald-200 hover:bg-emerald-100'
                                                        : 'bg-slate-100 text-slate-600 ring-slate-200 hover:bg-slate-200'
                                                "
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full"
                                                    :class="banque.actif ? 'bg-emerald-500' : 'bg-slate-400'"
                                                ></span>
                                                {{ banque.actif ? 'Active' : 'Inactive' }}
                                            </button>
                                        </td>
                                        <td class="px-4 py-4 sm:px-5">
                                            <div class="flex items-center justify-end gap-1">
                                                <button
                                                    @click="ouvrirModalBanque(banque)"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-blue-50 hover:text-blue-600"
                                                    title="Modifier"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"
                                                        />
                                                    </svg>
                                                </button>
                                                <button
                                                    @click="confirmerSuppressionBanque(banque)"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                    title="Supprimer"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"
                                                        />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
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
                                        <span class="flex items-center">👤 Caissiers attribués</span>
                                    </label>
                                    <div class="max-h-44 overflow-y-auto rounded-lg border border-gray-300 bg-white p-3">
                                        <div v-if="caissiers.length === 0" class="text-sm text-gray-500">Aucun caissier disponible.</div>
                                        <label
                                            v-for="caissier in caissiers"
                                            :key="caissier.id"
                                            class="flex cursor-pointer items-center gap-2 py-1 text-sm text-gray-700"
                                        >
                                            <input
                                                type="checkbox"
                                                class="h-4 w-4 rounded border-gray-300 text-blue-600"
                                                :checked="formCaisse.caissier_ids.includes(Number(caissier.id))"
                                                @change="toggleCaissierCaisse(Number(caissier.id))"
                                            />
                                            <span>{{ caissier.nom }}</span>
                                        </label>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Une caisse peut être attribuée à plusieurs caissiers.</p>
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

        <!-- Modal banque -->
        <transition name="modal">
            <div
                v-if="modalBanqueOuvert"
                class="fixed inset-0 z-50 flex items-stretch justify-center bg-slate-950/60 backdrop-blur-sm sm:items-center sm:p-4"
                @click.self="fermerModalBanque"
            >
                <div
                    class="modal-panel flex h-full w-full flex-col overflow-hidden bg-slate-50 shadow-2xl sm:h-auto sm:max-h-[92vh] sm:max-w-5xl sm:rounded-3xl sm:ring-1 sm:ring-slate-900/10"
                >
                    <!-- En-tête -->
                    <div
                        class="relative shrink-0 overflow-hidden bg-gradient-to-br from-slate-950 via-blue-950 to-indigo-950 px-5 py-5 sm:px-7 sm:py-6"
                    >
                        <div class="pointer-events-none absolute -top-24 -right-16 h-56 w-56 rounded-full bg-blue-500/25 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-28 left-1/3 h-52 w-52 rounded-full bg-indigo-500/20 blur-3xl"></div>

                        <div class="relative flex items-start justify-between gap-4">
                            <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-white ring-1 ring-white/20 backdrop-blur sm:h-12 sm:w-12"
                                >
                                    <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.8"
                                            d="M3 10l9-6 9 6M4.5 10h15M5 10v7m4-7v7m6-7v7m4-7v7M4 17h16v3H4z"
                                        />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold tracking-[0.2em] text-blue-300 uppercase sm:text-[11px]">Banque partenaire</p>
                                    <h3 class="mt-1 truncate text-lg font-black tracking-tight text-white sm:text-2xl">
                                        {{ modeEditionBanque ? 'Modifier la banque' : 'Nouvelle banque' }}
                                    </h3>
                                    <p class="mt-1 max-w-xl text-xs leading-relaxed text-blue-100/75 sm:text-sm">
                                        Identification, contacts et compte bancaire — tout au même endroit.
                                    </p>
                                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-blue-100 ring-1 ring-white/10 sm:text-[11px]"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Trésorerie
                                        </span>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-blue-100 ring-1 ring-white/10 sm:text-[11px]"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-blue-400"></span> Plan OHADA
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="fermerModalBanque"
                                class="shrink-0 rounded-xl p-2 text-white/70 transition hover:bg-white/10 hover:text-white focus:ring-2 focus:ring-white/40 focus:outline-none"
                                aria-label="Fermer"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <form @submit.prevent="sauvegarderBanque" class="flex min-h-0 flex-1 flex-col">
                        <div class="min-h-0 flex-1 overflow-y-auto px-4 py-5 sm:px-7 sm:py-6">
                            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                                <!-- Identification -->
                                <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                                    <div class="mb-4 flex items-start gap-3">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"
                                                />
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-bold text-slate-900">Identification</h4>
                                                <span
                                                    class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold tracking-wide text-slate-500 uppercase"
                                                    >Requis</span
                                                >
                                            </div>
                                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                                Le nom et le code qui identifieront la banque.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase">
                                                Code banque <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                v-model="formBanque.code"
                                                type="text"
                                                class="input font-mono uppercase"
                                                placeholder="Ex: ECOBANK"
                                                autocomplete="off"
                                                required
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase">
                                                Libellé <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                v-model="formBanque.libelle"
                                                type="text"
                                                class="input"
                                                placeholder="Ex: Ecobank Cameroun"
                                                autocomplete="off"
                                                required
                                            />
                                        </div>
                                        <div class="min-w-0 sm:col-span-2">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Sigle / nom usuel</label
                                            >
                                            <input
                                                v-model="formBanque.nom_affichage"
                                                type="text"
                                                class="input"
                                                placeholder="Ex: Ecobank (optionnel)"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase">
                                                Pays <span class="text-rose-500">*</span>
                                            </label>
                                            <select v-model="formBanque.pays" class="input" required>
                                                <option value="">Sélectionner un pays</option>
                                                <option v-for="p in paysBanqueOptions" :key="p" :value="p">{{ p }}</option>
                                            </select>
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase">
                                                Devise <span class="text-rose-500">*</span>
                                            </label>
                                            <select v-model="formBanque.devise" class="input" required>
                                                <option v-for="d in devisesBanqueOptions" :key="d.value" :value="d.value">{{ d.label }}</option>
                                            </select>
                                        </div>
                                    </div>
                                </section>

                                <!-- Contacts -->
                                <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                                    <div class="mb-4 flex items-start gap-3">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                                />
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <h4 class="text-sm font-bold text-slate-900">Contacts</h4>
                                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                                Coordonnées de l'agence et de votre interlocuteur.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div class="min-w-0 sm:col-span-2">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Adresse</label
                                            >
                                            <input
                                                v-model="formBanque.adresse"
                                                type="text"
                                                class="input"
                                                placeholder="Adresse de l'agence bancaire"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Ville / agence</label
                                            >
                                            <input v-model="formBanque.ville" type="text" class="input" placeholder="Ex: Douala" autocomplete="off" />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Téléphone</label
                                            >
                                            <input
                                                v-model="formBanque.telephone"
                                                type="tel"
                                                class="input"
                                                placeholder="+237 ..."
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Email</label
                                            >
                                            <input
                                                v-model="formBanque.email"
                                                type="email"
                                                class="input"
                                                placeholder="contact@banque.com"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Gestionnaire</label
                                            >
                                            <input
                                                v-model="formBanque.gestionnaire"
                                                type="text"
                                                class="input"
                                                placeholder="Nom du contact"
                                                autocomplete="off"
                                            />
                                        </div>
                                    </div>
                                </section>
                            </div>

                            <!-- Compte bancaire -->
                            <section class="mt-4 min-w-0 overflow-visible rounded-2xl border border-violet-200/70 bg-white p-4 shadow-sm sm:p-5">
                                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="flex items-start gap-3">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                                />
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-bold text-slate-900">Compte bancaire</h4>
                                                <span
                                                    class="rounded-md bg-violet-50 px-1.5 py-0.5 text-[10px] font-bold tracking-wide text-violet-600 uppercase ring-1 ring-violet-100"
                                                    >Comptabilité</span
                                                >
                                            </div>
                                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                                Choisissez un journal et un compte : la classe se déduit automatiquement.
                                            </p>
                                        </div>
                                    </div>
                                    <span
                                        class="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-100"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Classe auto
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <!-- Code journal avec suggestions -->
                                    <div class="min-w-0">
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase">
                                            Code journal <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                v-model="formBanque.code_journal"
                                                type="text"
                                                class="input font-mono uppercase"
                                                placeholder="Ex: BQ1"
                                                autocomplete="off"
                                                required
                                                @focus="ouvrirSuggestions('journal')"
                                                @input="ouvrirSuggestions('journal')"
                                                @blur="fermerSuggestionsDiffere"
                                            />
                                            <div
                                                v-if="champSuggestionActif === 'journal' && suggestionsJournalAffichees.length"
                                                class="suggestions-panel"
                                            >
                                                <button
                                                    v-for="suggestion in suggestionsJournalAffichees"
                                                    :key="suggestion.value"
                                                    type="button"
                                                    class="suggestion-item"
                                                    @mousedown.prevent="choisirSuggestion('journal', suggestion)"
                                                >
                                                    <span class="font-mono text-sm font-bold text-slate-900">{{ suggestion.value }}</span>
                                                    <span class="truncate text-xs text-slate-500">{{ suggestion.label }}</span>
                                                </button>
                                            </div>
                                        </div>
                                        <p class="mt-1 truncate text-[11px] text-slate-400">
                                            {{ libelleJournalSelectionne || 'Sélectionnez un journal proposé pour éviter les erreurs.' }}
                                        </p>
                                    </div>

                                    <!-- N° de compte avec suggestions -->
                                    <div class="min-w-0">
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase">
                                            N° de compte <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                v-model="formBanque.compte"
                                                type="text"
                                                inputmode="numeric"
                                                class="input font-mono"
                                                placeholder="Ex: 521100"
                                                autocomplete="off"
                                                required
                                                @focus="ouvrirSuggestions('compte')"
                                                @input="onSaisieCompte"
                                                @blur="fermerSuggestionsDiffere"
                                            />
                                            <div v-if="champSuggestionActif === 'compte'" class="suggestions-panel">
                                                <button
                                                    v-for="suggestion in suggestionsCompteAffichees"
                                                    :key="suggestion.value"
                                                    type="button"
                                                    class="suggestion-item"
                                                    @mousedown.prevent="choisirSuggestion('compte', suggestion)"
                                                >
                                                    <span class="font-mono text-sm font-bold text-slate-900">{{ suggestion.value }}</span>
                                                    <span class="truncate text-xs text-slate-500">{{ suggestion.label }}</span>
                                                </button>
                                                <p v-if="!suggestionsCompteAffichees.length" class="px-3 py-2 text-xs text-slate-500">
                                                    {{ chargementReferentiels ? 'Chargement des comptes…' : 'Aucun compte trouvé.' }}
                                                </p>
                                            </div>
                                        </div>
                                        <p class="mt-1 truncate text-[11px] text-slate-400">
                                            {{ libelleCompteSelectionne || 'Saisissez ou choisissez un compte du plan comptable.' }}
                                        </p>
                                    </div>

                                    <!-- Classe auto -->
                                    <div class="min-w-0">
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase">
                                            Classe <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                :value="classeBanqueCalculee"
                                                type="text"
                                                class="input bg-slate-100 pr-14 font-mono font-bold text-slate-700"
                                                placeholder="—"
                                                readonly
                                            />
                                            <span
                                                class="absolute top-1/2 right-2.5 -translate-y-1/2 rounded-md bg-violet-100 px-1.5 py-0.5 text-[10px] font-bold text-violet-700"
                                                >auto</span
                                            >
                                        </div>
                                        <p class="mt-1 truncate text-[11px] text-slate-400">
                                            {{ libelleClasseBanque || 'Déduite du numéro de compte.' }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Aperçu comptable -->
                                <div
                                    class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl bg-slate-900 px-3.5 py-2.5 text-[11px] text-slate-400 sm:text-xs"
                                >
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="text-slate-500">Compte</span>
                                        <span class="font-mono font-bold text-white">{{ formBanque.compte || '—' }}</span>
                                    </span>
                                    <span class="hidden text-slate-600 sm:inline">→</span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="text-slate-500">Classe</span>
                                        <span class="font-bold text-white">{{ classeBanqueCalculee || '—' }}</span>
                                        <span v-if="libelleClasseBanque" class="text-slate-500">· {{ libelleClasseBanque }}</span>
                                    </span>
                                    <span class="hidden text-slate-600 sm:inline">·</span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="text-slate-500">Journal</span>
                                        <span class="font-mono font-bold text-white">{{ formBanque.code_journal || '—' }}</span>
                                    </span>
                                </div>

                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2"></div>

                                <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <span
                                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-500 ring-1 ring-slate-200"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="1.8"
                                                        d="M2.25 8.25h19.5M4.5 6h15a2.25 2.25 0 012.25 2.25v7.5A2.25 2.25 0 0119.5 18h-15a2.25 2.25 0 01-2.25-2.25v-7.5A2.25 2.25 0 014.5 6z"
                                                    />
                                                </svg>
                                            </span>
                                            <div>
                                                <h5 class="text-sm font-bold text-slate-900">Informations bancaires (RIB)</h5>
                                                <p class="text-[11px] text-slate-500">
                                                    Optionnel — à renseigner si vous disposez des coordonnées bancaires.
                                                </p>
                                            </div>
                                        </div>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500">Optionnel</span>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 xl:grid-cols-4">
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Code banque</label
                                            >
                                            <input
                                                v-model="formBanque.code_banque_rib"
                                                type="text"
                                                class="input font-mono uppercase"
                                                placeholder="Ex: 10001"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Code guichet</label
                                            >
                                            <input
                                                v-model="formBanque.code_guichet"
                                                type="text"
                                                class="input font-mono uppercase"
                                                placeholder="Ex: 00001"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >N° de compte bancaire</label
                                            >
                                            <input
                                                v-model="formBanque.numero_compte_bancaire"
                                                type="text"
                                                class="input font-mono"
                                                placeholder="Ex: 12345678901"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Clé RIB</label
                                            >
                                            <input
                                                v-model="formBanque.cle_rib"
                                                type="text"
                                                class="input font-mono uppercase"
                                                placeholder="Ex: 12"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0 sm:col-span-2">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Domiciliation</label
                                            >
                                            <input
                                                v-model="formBanque.domiciliation"
                                                type="text"
                                                class="input"
                                                placeholder="Ex: Ecobank Douala Akwa"
                                                autocomplete="off"
                                            />
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Code SWIFT / BIC</label
                                            >
                                            <input
                                                v-model="formBanque.swift_code"
                                                type="text"
                                                class="input font-mono uppercase"
                                                placeholder="Ex: ECOCCMCX"
                                                autocomplete="off"
                                            />
                                            <p class="mt-1 text-[11px] text-slate-400">Identifiant international.</p>
                                        </div>
                                        <div class="min-w-0">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >IBAN</label
                                            >
                                            <input
                                                v-model="formBanque.iban_prefix"
                                                type="text"
                                                class="input font-mono uppercase"
                                                placeholder="Ex: CM21 ..."
                                                autocomplete="off"
                                            />
                                            <p class="mt-1 text-[11px] text-slate-400">IBAN / préfixe IBAN.</p>
                                        </div>
                                        <div class="min-w-0 sm:col-span-2 xl:col-span-4">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Aperçu du n° de compte / RIB</label
                                            >
                                            <div class="flex min-h-[44px] items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                                                <span
                                                    class="font-mono text-sm font-semibold tracking-[0.08em] break-all text-slate-900 sm:text-base"
                                                    >{{ ribApercu || '—' }}</span
                                                >
                                            </div>
                                            <p class="mt-1 text-[11px] text-slate-400">
                                                Affiché automatiquement au fur et à mesure de la saisie (code banque, guichet, n° de compte, clé).
                                            </p>
                                        </div>
                                        <div class="min-w-0 sm:col-span-2 xl:col-span-4">
                                            <label class="mb-1.5 block text-[11px] font-semibold tracking-[0.08em] text-slate-500 uppercase"
                                                >Notes internes</label
                                            >
                                            <textarea
                                                v-model="formBanque.notes"
                                                rows="2"
                                                class="input min-h-[74px] resize-y"
                                                placeholder="Informations complémentaires (interlocuteur, horaires, etc.)..."
                                            ></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <label
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-blue-200 hover:bg-blue-50/40"
                                    >
                                        <input
                                            v-model="formBanque.actif"
                                            type="checkbox"
                                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                        />
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-slate-800">Banque active</span>
                                            <span class="block text-xs leading-relaxed text-slate-500"
                                                >Disponible dans les opérations de trésorerie.</span
                                            >
                                        </span>
                                    </label>
                                    <label
                                        v-if="!modeEditionBanque"
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-blue-200 hover:bg-blue-50/40"
                                    >
                                        <input
                                            v-model="formBanque.creer_compte_defaut"
                                            type="checkbox"
                                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                        />
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-slate-800">Créer un compte par défaut</span>
                                            <span class="block text-xs leading-relaxed text-slate-500"
                                                >Un compte bancaire principal sera créé automatiquement.</span
                                            >
                                        </span>
                                    </label>
                                </div>
                            </section>

                            <div
                                v-if="erreursBanque.length"
                                class="mt-4 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
                            >
                                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 9v3.75m0 3.75h.008M10.34 3.94l-8.4 14.55A1.5 1.5 0 003.24 21h17.52a1.5 1.5 0 001.3-2.51l-8.4-14.55a1.5 1.5 0 00-2.6 0z"
                                    />
                                </svg>
                                <div class="min-w-0">
                                    <p class="font-semibold">Veuillez corriger les points suivants :</p>
                                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                        <li v-for="(err, i) in erreursBanque" :key="i" class="break-words">{{ err }}</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Pied du formulaire -->
                        <div class="shrink-0 border-t border-slate-200 bg-white/90 px-4 py-3.5 backdrop-blur sm:px-7 sm:py-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-[11px] text-slate-500"><span class="font-semibold text-rose-500">*</span> Champs obligatoires</p>
                                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:items-center">
                                    <button
                                        type="button"
                                        @click="fermerModalBanque"
                                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                    >
                                        Annuler
                                    </button>
                                    <button
                                        type="submit"
                                        :disabled="enregistrementBanque"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <svg v-if="enregistrementBanque" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                        </svg>
                                        <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        {{
                                            enregistrementBanque ? 'Enregistrement...' : modeEditionBanque ? 'Mettre à jour' : 'Enregistrer la banque'
                                        }}
                                    </button>
                                </div>
                            </div>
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
                                    <div class="text-xl font-bold text-green-700">{{ displayNumber(caisseDetails.solde) }}</div>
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
                                                {{ displayNumber(mouvement.solde_cumule_formate) }}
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
const props = defineProps<{
    initialTab?: string;
}>();
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { computed, onMounted, reactive, ref, watch } from 'vue';

// État réactif
const ongletActif = ref(props.initialTab || 'caisses');

watch(
    () => props.initialTab,
    (tab) => {
        if (tab) {
            ongletActif.value = tab;
        }
    },
);

const enTeteOnglet = computed(() => {
    switch (ongletActif.value) {
        case 'banques':
            return {
                titre: 'Configuration des banques',
                sousTitre: 'Banques partenaires, journaux et comptes bancaires.',
            };
        case 'pieces':
            return {
                titre: 'Pièces de caisse',
                sousTitre: 'Inventaire et suivi des coupures disponibles.',
            };
        case 'securite':
            return {
                titre: 'Paramètres de sécurité',
                sousTitre: 'Limites, contrôles d’accès et horaires.',
            };
        default:
            return {
                titre: 'Gestion des caisses',
                sousTitre: 'Caisses, soldes et affectations des caissiers.',
            };
    }
});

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
    agence_uuid: null,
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
    agence_uuid: null,
    caissier_ids: [] as number[],
    type: 'principale',
    statut: 'active',
    solde_initial: 0,
    solde_actuel: 0,
    limite_journaliere: 0,
});

// --- Banques ---
const banques = ref<any[]>([]);
const chargementBanques = ref(false);
const enregistrementBanque = ref(false);
const modalBanqueOuvert = ref(false);
const modeEditionBanque = ref(false);
const banqueASupprimer = ref<any>(null);
const erreursBanque = ref<string[]>([]);

const filtresBanques = reactive({
    search: '',
    pays: '',
    devise: '',
    statut: '',
});

const paysBanqueOptions = [
    'Cameroun',
    'Burkina Faso',
    "Côte d'Ivoire",
    'Mali',
    'Niger',
    'Sénégal',
    'Togo',
    'Bénin',
    'Guinée-Bissau',
    'Gabon',
    'Congo',
    'Tchad',
];

const devisesBanqueOptions = [
    { value: 'FCFA', label: 'FCFA (Franc CFA)' },
    { value: 'EUR', label: 'EUR (Euro)' },
    { value: 'USD', label: 'USD (Dollar US)' },
    { value: 'GBP', label: 'GBP (Livre Sterling)' },
];

const formBanque = reactive({
    id: null as number | null,
    code: '',
    libelle: '',
    nom_affichage: '',
    code_journal: '',
    compte: '',
    classe: '',
    adresse: '',
    ville: '',
    telephone: '',
    email: '',
    swift_code: '',
    iban_prefix: '',
    pays: 'Cameroun',
    devise: 'FCFA',
    gestionnaire: '',
    actif: true,
    notes: '',
    creer_compte_defaut: false,
});

const classeBanqueCalculee = computed(() => {
    const val = String(formBanque.compte || '').trim();
    if (!val) return '';
    const prefix = val.replace(/\s+/g, '');
    if (!prefix) return '';
    // déduction: premier chiffre = classe (plan comptable OHADA: 5 = trésorerie)
    return prefix.charAt(0);
});

const banquesStats = computed(() => {
    const list = banques.value || [];
    return {
        total: list.length,
        actives: list.filter((b: any) => b.actif).length,
        inactives: list.filter((b: any) => !b.actif).length,
        comptes: list.reduce((sum: number, b: any) => sum + Number(b.nombre_comptes || 0), 0),
    };
});

const banquesFiltrees = computed(() => {
    const q = filtresBanques.search.trim().toLowerCase();
    return (banques.value || []).filter((b: any) => {
        const matchSearch =
            !q ||
            [b.code, b.libelle, b.pays, b.ville, b.email, b.telephone, b.swift_code]
                .filter(Boolean)
                .some((v: any) => String(v).toLowerCase().includes(q));
        const matchPays = !filtresBanques.pays || b.pays === filtresBanques.pays;
        const matchDevise = !filtresBanques.devise || b.devise === filtresBanques.devise;
        const matchStatut = !filtresBanques.statut || (filtresBanques.statut === 'actif' ? !!b.actif : !b.actif);
        return matchSearch && matchPays && matchDevise && matchStatut;
    });
});

type SuggestionBanque = { value: string; label: string };

const journauxBanquePresets: SuggestionBanque[] = [
    { value: 'BQ1', label: 'Journal banque principal' },
    { value: 'BQ2', label: 'Journal banque secondaire' },
    { value: 'BQ3', label: 'Journal banque — devises' },
    { value: 'BQ4', label: 'Journal banque — mobile money' },
];

const comptesBanquePresets: SuggestionBanque[] = [
    { value: '521000', label: 'Banques locales' },
    { value: '521100', label: 'Banques locales — compte principal' },
    { value: '521200', label: 'Banques locales — compte secondaire' },
    { value: '521300', label: 'Banques locales — compte devises' },
    { value: '522000', label: 'Banques étrangères' },
    { value: '523000', label: 'Banques en liquidation' },
    { value: '524000', label: 'Chèques à encaisser' },
    { value: '525000', label: 'Virements à recevoir' },
];

const libellesClassesComptables: Record<string, string> = {
    '1': 'Ressources durables',
    '2': 'Actif immobilisé',
    '3': 'Stocks',
    '4': 'Tiers',
    '5': 'Trésorerie',
    '6': 'Charges',
    '7': 'Produits',
    '8': 'Comptes des autres charges et produits',
    '9': 'Comptabilité analytique',
};

const fusionnerSuggestions = (presets: SuggestionBanque[], existantes: SuggestionBanque[]): SuggestionBanque[] => {
    const map = new Map<string, SuggestionBanque>();
    [...presets, ...existantes].forEach((suggestion) => {
        if (suggestion.value && !map.has(suggestion.value)) {
            map.set(suggestion.value, suggestion);
        }
    });

    return Array.from(map.values());
};

const journauxComptables = ref<SuggestionBanque[]>([]);
const comptesComptables = ref<SuggestionBanque[]>([]);
const chargementReferentiels = ref(false);
const referentielsCharges = ref(false);
const compteComptableTrouve = ref<{ numero: string; libelle: string } | null>(null);

const extraireListeReponse = (payload: any): any[] => {
    if (Array.isArray(payload)) {
        return payload;
    }
    if (Array.isArray(payload?.data)) {
        return payload.data;
    }
    if (Array.isArray(payload?.comptes)) {
        return payload.comptes;
    }

    return [];
};

const chargerReferentielsComptables = async () => {
    if (chargementReferentiels.value || referentielsCharges.value) {
        return;
    }

    chargementReferentiels.value = true;

    const [journauxResult, comptesResult] = await Promise.allSettled([
        axiosInstance.get('/journal-comptables', { headers: { Accept: 'application/json' } }),
        axiosInstance.get('/comptes-standards', { headers: { Accept: 'application/json' } }),
    ]);

    if (journauxResult.status === 'fulfilled') {
        journauxComptables.value = extraireListeReponse(journauxResult.value.data)
            .map((j: any) => ({
                value: String(j.code || '')
                    .trim()
                    .toUpperCase(),
                label: String(j.libelle || 'Journal comptable'),
            }))
            .filter((s) => s.value);
    }

    if (comptesResult.status === 'fulfilled') {
        comptesComptables.value = extraireListeReponse(comptesResult.value.data)
            .map((c: any) => ({
                value: String(c.numero || '').trim(),
                label: String(c.libelle || c.intitule || 'Compte comptable'),
            }))
            .filter((s) => s.value.startsWith('5'));
    }

    referentielsCharges.value = journauxResult.status === 'fulfilled' || comptesResult.status === 'fulfilled';
    chargementReferentiels.value = false;
};

const suggestionsCodeJournal = computed<SuggestionBanque[]>(() => {
    const existantes = (banques.value || [])
        .map((b: any) => ({
            value: String(b.code_journal || '')
                .trim()
                .toUpperCase(),
            label: String(b.libelle || 'Journal existant'),
        }))
        .filter((s) => s.value);

    return fusionnerSuggestions([...journauxComptables.value, ...journauxBanquePresets], existantes);
});

const suggestionsCompte = computed<SuggestionBanque[]>(() => {
    const existantes = (banques.value || [])
        .map((b: any) => ({
            value: String(b.compte || '').trim(),
            label: String(b.libelle || 'Compte existant'),
        }))
        .filter((s) => s.value);

    return fusionnerSuggestions([...comptesComptables.value, ...comptesBanquePresets], existantes);
});

const champSuggestionActif = ref<'journal' | 'compte' | ''>('');

const filtrerSuggestions = (suggestions: SuggestionBanque[], recherche: string): SuggestionBanque[] => {
    const q = recherche.trim().toLowerCase();
    if (!q) {
        return suggestions.slice(0, 8);
    }

    const correspondances = suggestions.filter((s) => s.value.toLowerCase().includes(q) || s.label.toLowerCase().includes(q));
    if (correspondances.length) {
        return correspondances.slice(0, 8);
    }

    const prefixe = q.slice(0, 3);
    const proches = suggestions.filter((s) => s.value.toLowerCase().startsWith(prefixe));

    return (proches.length ? proches : suggestions).slice(0, 8);
};

const suggestionsJournalAffichees = computed<SuggestionBanque[]>(() => filtrerSuggestions(suggestionsCodeJournal.value, formBanque.code_journal));

const suggestionsCompteAffichees = computed<SuggestionBanque[]>(() => filtrerSuggestions(suggestionsCompte.value, formBanque.compte));

const libelleCompteSelectionne = computed(() => {
    const valeur = String(formBanque.compte || '').trim();
    if (!valeur) {
        return '';
    }

    const exact = suggestionsCompte.value.find((s) => s.value === valeur);
    if (exact) {
        return exact.label;
    }

    const trouve = compteComptableTrouve.value;
    if (trouve && (trouve.numero === valeur || trouve.numero.startsWith(valeur))) {
        return trouve.libelle;
    }

    return suggestionsCompte.value.find((s) => s.value.startsWith(valeur))?.label || '';
});

const libelleJournalSelectionne = computed(() => {
    const valeur = String(formBanque.code_journal || '')
        .trim()
        .toUpperCase();
    if (!valeur) {
        return '';
    }

    return suggestionsCodeJournal.value.find((s) => s.value.toUpperCase() === valeur)?.label || '';
});

const libelleClasseBanque = computed(() => {
    const classe = classeBanqueCalculee.value;

    return classe ? libellesClassesComptables[classe] || '' : '';
});

const ribApercu = computed(() => {
    const parties = [
        String(formBanque.code_banque_rib || '').trim(),
        String(formBanque.code_guichet || '').trim(),
        String(formBanque.numero_compte_bancaire || '').trim(),
        String(formBanque.cle_rib || '').trim(),
    ].filter(Boolean);

    return parties.join(' ');
});

const choisirSuggestion = (champ: 'journal' | 'compte', suggestion: SuggestionBanque) => {
    if (champ === 'journal') {
        formBanque.code_journal = suggestion.value.toUpperCase();
    } else {
        formBanque.compte = suggestion.value;
        compteComptableTrouve.value = { numero: suggestion.value, libelle: suggestion.label };
    }
    champSuggestionActif.value = '';
};

const ouvrirSuggestions = (champ: 'journal' | 'compte') => {
    champSuggestionActif.value = champ;
    chargerReferentielsComptables();
};

let compteLookupTimer: number | undefined;

const rechercherCompteComptable = (valeur: string) => {
    window.clearTimeout(compteLookupTimer);
    compteComptableTrouve.value = null;

    const numero = valeur.trim();
    if (numero.length < 3) {
        return;
    }

    compteLookupTimer = window.setTimeout(async () => {
        try {
            const response = await axiosInstance.get('/comptes-comptables/lookup', {
                params: { numero },
                headers: { Accept: 'application/json' },
            });

            const compte = response.data?.compte;
            if (compte?.numero) {
                compteComptableTrouve.value = {
                    numero: String(compte.numero),
                    libelle: String(compte.libelle || 'Compte comptable'),
                };
            }

            const suggestions = Array.isArray(response.data?.suggestions) ? response.data.suggestions : [];
            if (suggestions.length) {
                comptesComptables.value = fusionnerSuggestions(
                    comptesComptables.value,
                    suggestions
                        .map((c: any) => ({
                            value: String(c.numero || '').trim(),
                            label: String(c.libelle || 'Compte comptable'),
                        }))
                        .filter((s) => s.value),
                );
            }
        } catch {
            // le référentiel local reste disponible en cas d'échec
        }
    }, 250);
};

const onSaisieCompte = () => {
    champSuggestionActif.value = 'compte';
    rechercherCompteComptable(formBanque.compte);
};

const fermerSuggestionsDiffere = () => {
    window.setTimeout(() => {
        champSuggestionActif.value = '';
    }, 120);
};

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
            agence_uuid: caisse.agence_uuid ?? null,
            caissier_ids: Array.isArray(caisse.caissier_ids)
                ? caisse.caissier_ids.map((id: any) => Number(id))
                : caisse.caissier_id
                  ? [Number(caisse.caissier_id)]
                  : [],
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
            agence_uuid: null,
            caissier_ids: [],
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
};

const configurerSecurite = (caisse: any) => {
    afficherNotification('🔐 Configuration sécurité en développement...', 'info');
    // TODO: Implémenter la configuration de sécurité
};

const supprimerCaisse = (caisse: any) => {
    caisseASupprimer.value = caisse;
    modalConfirmationOuvert.value = true;
};

const confirmerSuppression = async () => {
    if (!caisseASupprimer.value) return;
    const cible: any = caisseASupprimer.value;
    const estBanque = cible.__type === 'banque';

    if (estBanque) {
        modalConfirmationOuvert.value = false;
        caisseASupprimer.value = null;
        await supprimerBanqueConfirmee();
        return;
    }

    try {
        await axiosInstance.delete(`/caisses/${cible.id}`);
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
    banqueASupprimer.value = null;
};

const ouvrirModalPiece = () => {};

const editerPiece = (piece: any) => {};

const ajusterQuantite = (piece: any) => {};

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

const chargerCaissiers = async (_agenceId: string | null = null) => {
    try {
        const response = await axiosInstance.get('/caisses/caissiers');
        caissiers.value = Array.isArray(response.data) ? response.data : [];
    } catch (error) {
        console.error('Erreur lors du chargement des caissiers:', error);
        caissiers.value = [];
    }
};

const toggleCaissierCaisse = (caissierId: number) => {
    const ids = new Set((formCaisse.caissier_ids || []).map((id: any) => Number(id)));
    if (ids.has(caissierId)) {
        ids.delete(caissierId);
    } else {
        ids.add(caissierId);
    }
    formCaisse.caissier_ids = Array.from(ids);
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

// Charger les caissiers (toutes agences) pour l'attribution multi-agences.
watch(
    () => formCaisse.agence_id,
    async () => {
        await chargerCaissiers();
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
const resetFormBanque = () => {
    formBanque.id = null;
    formBanque.code = '';
    formBanque.libelle = '';
    formBanque.nom_affichage = '';
    formBanque.code_journal = '';
    formBanque.compte = '';
    formBanque.classe = '';
    formBanque.adresse = '';
    formBanque.ville = '';
    formBanque.telephone = '';
    formBanque.email = '';
    formBanque.swift_code = '';
    formBanque.iban_prefix = '';
    formBanque.pays = 'Cameroun';
    formBanque.devise = 'FCFA';
    formBanque.gestionnaire = '';
    formBanque.actif = true;
    formBanque.notes = '';
    formBanque.creer_compte_defaut = false;
    champSuggestionActif.value = '';
    erreursBanque.value = [];
};

const chargerBanques = async () => {
    chargementBanques.value = true;
    try {
        const response = await axiosInstance.get('/banques', {
            params: { per_page: 100 },
            headers: { Accept: 'application/json' },
        });
        const payload = response.data;
        const items = Array.isArray(payload) ? payload : (payload?.data ?? []);
        banques.value = items.map((b: any) => ({
            ...b,
            nombre_comptes:
                b.nombre_comptes ??
                b.comptes_count ??
                b.comptes_bancaires_count ??
                (Array.isArray(b.comptes_bancaires) ? b.comptes_bancaires.length : 0),
            actif: b.actif !== false && b.actif !== 0,
        }));
    } catch (error) {
        console.error('Erreur chargement banques:', error);
        afficherNotification('Erreur lors du chargement des banques', 'error');
    } finally {
        chargementBanques.value = false;
    }
};

const ouvrirModalBanque = (banque: any = null) => {
    erreursBanque.value = [];
    if (banque) {
        modeEditionBanque.value = true;
        formBanque.id = banque.id;
        formBanque.code = banque.code || '';
        formBanque.libelle = banque.libelle || '';
        formBanque.nom_affichage = banque.nom_affichage || '';
        formBanque.code_journal = banque.code_journal || '';
        formBanque.compte = banque.compte || '';
        formBanque.classe = banque.classe || '';
        formBanque.adresse = banque.adresse || '';
        formBanque.ville = banque.ville || '';
        formBanque.telephone = banque.telephone || '';
        formBanque.email = banque.email || '';
        formBanque.swift_code = banque.swift_code || '';
        formBanque.iban_prefix = banque.iban_prefix || '';
        formBanque.pays = banque.pays || 'Cameroun';
        formBanque.devise = banque.devise || 'FCFA';
        formBanque.gestionnaire = banque.gestionnaire || '';
        formBanque.actif = banque.actif !== false && banque.actif !== 0;
        formBanque.notes = banque.notes || '';
        formBanque.creer_compte_defaut = false;
    } else {
        modeEditionBanque.value = false;
        resetFormBanque();
    }
    modalBanqueOuvert.value = true;
    chargerReferentielsComptables();
};

const fermerModalBanque = () => {
    modalBanqueOuvert.value = false;
    modeEditionBanque.value = false;
    resetFormBanque();
};

const sauvegarderBanque = async () => {
    erreursBanque.value = [];
    enregistrementBanque.value = true;
    try {
        const payload: any = {
            code: String(formBanque.code || '')
                .trim()
                .toUpperCase(),
            libelle: String(formBanque.libelle || '').trim(),
            code_journal: String(formBanque.code_journal || '')
                .trim()
                .toUpperCase(),
            compte: String(formBanque.compte || '').trim(),
            classe: String(classeBanqueCalculee.value || formBanque.classe || '').trim(),
            adresse: String(formBanque.adresse || '').trim() || null,
            telephone: String(formBanque.telephone || '').trim() || null,
            email: String(formBanque.email || '').trim() || null,
            swift_code:
                String(formBanque.swift_code || '')
                    .trim()
                    .toUpperCase() || null,
            iban_prefix:
                String(formBanque.iban_prefix || '')
                    .trim()
                    .toUpperCase() || null,
            code_banque_rib: String(formBanque.code_banque_rib || '').trim() || null,
            code_guichet: String(formBanque.code_guichet || '').trim() || null,
            numero_compte_bancaire: String(formBanque.numero_compte_bancaire || '').trim() || null,
            cle_rib: String(formBanque.cle_rib || '').trim() || null,
            domiciliation: String(formBanque.domiciliation || '').trim() || null,
            pays: formBanque.pays,
            devise: formBanque.devise,
            actif: !!formBanque.actif,
            notes: String(formBanque.notes || '').trim() || null,
            creer_compte_defaut: !!formBanque.creer_compte_defaut,
        };

        if (modeEditionBanque.value && formBanque.id) {
            await axiosInstance.put(`/banques/${formBanque.id}`, payload, { headers: { Accept: 'application/json' } });
            afficherNotification('Banque mise à jour avec succès', 'success');
        } else {
            await axiosInstance.post('/banques', payload, { headers: { Accept: 'application/json' } });
            afficherNotification('Banque créée avec succès', 'success');
        }
        fermerModalBanque();
        await chargerBanques();
    } catch (error: any) {
        console.error('Erreur sauvegarde banque:', error);
        const data = error?.response?.data;
        if (data?.errors && typeof data.errors === 'object') {
            erreursBanque.value = Object.values(data.errors)
                .flat()
                .map((v: any) => String(v));
        } else if (data?.message) {
            erreursBanque.value = [String(data.message)];
        } else {
            erreursBanque.value = ["Une erreur est survenue lors de l'enregistrement."];
        }
        const resume = erreursBanque.value[0] || "Impossible d'enregistrer la banque";
        afficherNotification(resume, 'error');
    } finally {
        enregistrementBanque.value = false;
    }
};

const confirmerSuppressionBanque = (banque: any) => {
    banqueASupprimer.value = banque;
    caisseASupprimer.value = { ...banque, __type: 'banque', nom: banque.libelle || banque.code };
    modalConfirmationOuvert.value = true;
};

const supprimerBanqueConfirmee = async () => {
    if (!banqueASupprimer.value) return;
    try {
        await axiosInstance.delete(`/banques/${banqueASupprimer.value.id}`, { headers: { Accept: 'application/json' } });
        afficherNotification('Banque supprimée avec succès', 'success');
        banqueASupprimer.value = null;
        await chargerBanques();
    } catch (error: any) {
        const message = error?.response?.data?.message || 'Erreur lors de la suppression de la banque';
        afficherNotification(message, 'error');
    }
};

const toggleStatutBanque = async (banque: any) => {
    try {
        const response = await axiosInstance.patch(`/banques/${banque.id}/toggle-status`, {}, { headers: { Accept: 'application/json' } });
        const actif = response?.data?.actif ?? !banque.actif;
        banque.actif = !!actif;
        afficherNotification(actif ? 'Banque activée' : 'Banque désactivée', 'success');
    } catch (error) {
        console.error('Erreur toggle statut banque:', error);
        afficherNotification('Erreur lors du changement de statut', 'error');
    }
};

const reinitialiserFiltresBanques = () => {
    filtresBanques.search = '';
    filtresBanques.pays = '';
    filtresBanques.devise = '';
    filtresBanques.statut = '';
};

watch(ongletActif, (tab) => {
    if (tab === 'banques' && banques.value.length === 0 && !chargementBanques.value) {
        chargerBanques();
    }
});

onMounted(async () => {
    if (ongletActif.value === 'banques') {
        chargerBanques();
    }
    await chargerDonnees();
});
</script>

<style scoped>
@reference '../../../css/app.css';

.input {
    @apply w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 focus:outline-none;
}

.input:disabled,
.input[readonly] {
    @apply cursor-default;
}

.input.uppercase {
    text-transform: uppercase;
}

.suggestions-panel {
    @apply absolute top-full right-0 left-0 z-30 mt-2 max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl ring-1 ring-slate-900/5;
}

.suggestion-item {
    @apply flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left transition hover:bg-blue-50 focus:bg-blue-50 focus:outline-none;
}

.suggestion-item > span:first-child {
    @apply shrink-0;
}

/* Animation du modal */
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.25s ease;
}

.modal-enter-active .modal-panel,
.modal-leave-active .modal-panel {
    transition:
        transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
        opacity 0.25s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from .modal-panel,
.modal-leave-to .modal-panel {
    transform: translateY(14px) scale(0.98);
    opacity: 0;
}

.modal-enter-to .modal-panel,
.modal-leave-from .modal-panel {
    transform: translateY(0) scale(1);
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
