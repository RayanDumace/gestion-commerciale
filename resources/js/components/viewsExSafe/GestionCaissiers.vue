<template>
    <div class="min-h-full bg-slate-50">
        <div class="mx-auto w-full max-w-[1600px] px-4 py-4 lg:px-6 lg:py-5">
            <header class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div
                    class="flex flex-col gap-4 bg-gradient-to-r from-slate-900 via-slate-900 to-indigo-900 p-5 text-white lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20 ring-inset">
                            <Users class="h-5 w-5" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold tracking-[0.2em] text-indigo-200 uppercase">Ressources · Caisse</p>
                            <h1 class="mt-0.5 truncate text-xl font-black tracking-tight lg:text-2xl">Gestion des caissiers</h1>
                            <p class="mt-1 text-xs leading-5 text-slate-300">Affectations, rôles et accès — pilotés depuis un seul écran.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" :class="boutonSecondaireClair" :disabled="chargementListe || chargementReferences" @click="actualiser">
                            <RefreshCw class="h-4 w-4" :class="chargementListe || chargementReferences ? 'animate-spin' : ''" />
                            Actualiser
                        </button>
                        <button type="button" :class="boutonPrimaireClair" @click="ouvrirFormulaire()">
                            <UserRoundPlus class="h-4 w-4" />
                            Ajouter un caissier
                        </button>
                    </div>
                </div>
                <div
                    class="flex flex-wrap items-center gap-x-5 gap-y-1.5 border-t border-slate-100 bg-slate-50/70 px-5 py-2.5 text-[11px] text-slate-500"
                >
                    <span
                        >Effectif : <b class="text-slate-800">{{ stats.total_caissiers }}</b></span
                    >
                    <span
                        >Actifs : <b class="text-emerald-600">{{ stats.caissiers_actifs }}</b></span
                    >
                    <span
                        >Suspendus : <b class="text-amber-600">{{ stats.caissiers_suspendus }}</b></span
                    >
                    <span
                        >Agences couvertes : <b class="text-indigo-600">{{ stats.caisses_associees }}</b></span
                    >
                </div>
            </header>

            <section class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article v-for="kpi in kpis" :key="kpi.label" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">{{ kpi.label }}</p>
                        <span :class="kpi.iconTone" class="flex h-7 w-7 items-center justify-center rounded-lg">
                            <component :is="kpi.icon" class="h-3.5 w-3.5" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black tracking-tight" :class="kpi.tone">{{ kpi.valeur }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ kpi.hint }}</p>
                </article>
            </section>

            <div class="mt-4 grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_300px]">
                <div class="min-w-0 space-y-4">
                    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="min-w-[220px] flex-1">
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Recherche</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        v-model="filtres.recherche"
                                        type="search"
                                        :class="[champClassBase, 'pl-9']"
                                        placeholder="Nom, prénom, matricule, email…"
                                    />
                                </div>
                            </div>
                            <div class="w-full sm:w-[150px]">
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Statut</label>
                                <select v-model="filtres.statut" :class="champClassBase">
                                    <option value="">Tous</option>
                                    <option value="actif">Actif</option>
                                    <option value="inactif">Inactif</option>
                                    <option value="suspendu">Suspendu</option>
                                </select>
                            </div>
                            <div class="w-full sm:w-[150px]">
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Rôle</label>
                                <select v-model="filtres.role" :class="champClassBase">
                                    <option value="">Tous</option>
                                    <option value="caissier">Caissier</option>
                                    <option value="superviseur">Superviseur</option>
                                    <option value="chef_caisse">Chef de caisse</option>
                                </select>
                            </div>
                            <div class="w-full sm:w-[190px]">
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Agence</label>
                                <select v-model="filtres.agence_uuid" :class="champClassBase">
                                    <option value="">Toutes les agences</option>
                                    <option v-for="agence in agences" :key="routeIdentifier(agence)" :value="routeIdentifier(agence)">
                                        {{ agence.libelle || agence.nom }}
                                    </option>
                                </select>
                            </div>
                            <button type="button" :class="boutonSecondaire" @click="reinitialiserFiltres">
                                <RotateCcw class="h-4 w-4" />
                                Réinitialiser
                            </button>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Effectif caissiers</h2>
                                <p class="text-[11px] text-slate-500">{{ pagination.total }} enregistrement(s) correspondant aux filtres</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">
                                Page {{ pagination.current_page }} / {{ pagination.last_page }}
                            </span>
                        </header>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[980px] text-left text-sm">
                                <thead class="bg-slate-50 text-[10px] font-bold tracking-wider text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3">Caissier</th>
                                        <th class="px-4 py-3">Contact</th>
                                        <th class="px-4 py-3">Agence</th>
                                        <th class="px-4 py-3">Rôle</th>
                                        <th class="px-4 py-3">Caisses rattachées</th>
                                        <th class="px-4 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template v-if="chargementListe">
                                        <tr v-for="index in 6" :key="`squelette-${index}`">
                                            <td v-for="colonne in 6" :key="colonne" class="px-4 py-4">
                                                <div
                                                    class="h-3 animate-pulse rounded bg-slate-100"
                                                    :class="colonne === 6 ? 'ml-auto w-16' : 'w-3/4'"
                                                ></div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template v-else>
                                        <tr
                                            v-for="caissier in caissiers"
                                            :key="caissier.id"
                                            class="transition"
                                            :class="classeLigneStatut(caissier.statut)"
                                        >
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-3">
                                                    <span
                                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-[11px] font-black text-indigo-700"
                                                    >
                                                        {{ initiales(caissier) }}
                                                    </span>
                                                    <div class="min-w-0">
                                                        <p class="truncate text-xs font-bold text-slate-900">{{ caissier.nom_complet }}</p>
                                                        <p class="truncate text-[11px] text-slate-400">
                                                            {{ caissier.matricule || 'Sans matricule' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="truncate text-xs text-slate-700">{{ caissier.email || '—' }}</p>
                                                <p class="truncate text-[11px] text-slate-400">{{ caissier.telephone || '—' }}</p>
                                            </td>
                                            <td class="px-4 py-3 text-xs text-slate-600">{{ caissier.agence }}</td>
                                            <td class="px-4 py-3">
                                                <span class="rounded-full px-2 py-1 text-[10px] font-bold" :class="classeRole(caissier.role)">
                                                    {{ libelleRole(caissier.role) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div v-if="caissier.caisses?.length" class="flex flex-wrap gap-1">
                                                    <span
                                                        v-for="caisse in caissier.caisses"
                                                        :key="caisse.uuid ?? caisse.id"
                                                        class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-[10px] font-semibold"
                                                        :class="
                                                            caisse.is_principale ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'
                                                        "
                                                        :title="caisse.is_principale ? 'Caisse principale' : 'Caisse rattachée'"
                                                    >
                                                        <CircleCheck v-if="caisse.is_principale" class="h-3 w-3 shrink-0" />
                                                        {{ caisse.nom_caisse || caisse.nom }}
                                                    </span>
                                                </div>
                                                <span v-else class="text-[11px] text-slate-400">Aucune caisse</span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <DropdownMenu>
                                                    <DropdownMenuTrigger as-child>
                                                        <button type="button" :class="boutonIcone" title="Actions" aria-label="Actions">
                                                            <MoreHorizontal class="h-3.5 w-3.5" />
                                                        </button>
                                                    </DropdownMenuTrigger>
                                                    <DropdownMenuContent align="end" class="w-56">
                                                        <DropdownMenuItem @select="voirDetails(caissier)">
                                                            <Eye class="h-3.5 w-3.5" />
                                                            Voir détails
                                                        </DropdownMenuItem>
                                                        <DropdownMenuItem @select="ouvrirFormulaire(caissier)">
                                                            <Pencil class="h-3.5 w-3.5" />
                                                            Modifier
                                                        </DropdownMenuItem>
                                                        <DropdownMenuItem @select="ouvrirMotDePasse(caissier)">
                                                            <KeyRound class="h-3.5 w-3.5" />
                                                            Réinitialiser le mot de passe
                                                        </DropdownMenuItem>
                                                        <DropdownMenuSeparator />
                                                        <DropdownMenuItem
                                                            :disabled="traitementId === caissier.id"
                                                            @select="suspendreCaissier(caissier)"
                                                        >
                                                            <CirclePlay v-if="caissier.statut === 'suspendu'" class="h-3.5 w-3.5" />
                                                            <CirclePause v-else class="h-3.5 w-3.5" />
                                                            {{ caissier.statut === 'suspendu' ? 'Réactiver' : 'Suspendre' }}
                                                        </DropdownMenuItem>
                                                        <DropdownMenuItem variant="destructive" @select="demanderSuppression(caissier)">
                                                            <Trash2 class="h-3.5 w-3.5" />
                                                            Supprimer
                                                        </DropdownMenuItem>
                                                    </DropdownMenuContent>
                                                </DropdownMenu>
                                            </td>
                                        </tr>
                                        <tr v-if="caissiers.length === 0">
                                            <td colspan="6" class="px-4 py-14 text-center">
                                                <Users class="mx-auto h-8 w-8 text-slate-300" />
                                                <p class="mt-2 text-sm font-semibold text-slate-600">Aucun caissier trouvé</p>
                                                <p class="mt-1 text-xs text-slate-400">Modifiez les filtres ou ajoutez un nouveau caissier.</p>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <PaginationSimple :pagination="pagination" label="caissier(s)" :disabled="chargementListe" @change="chargerCaissiers" />
                    </section>
                </div>

                <aside class="min-w-0 space-y-3 xl:sticky xl:top-4">
                    <SummaryPanel title="Répartition des équipes" subtitle="Effectif déclaré par rôle">
                        <SummaryRow label="Caissiers" :value="nombreCaissiersSimples" hint="Rôle opérationnel" tone="strong" />
                        <SummaryRow label="Superviseurs" :value="stats.superviseurs" tone="success" />
                        <SummaryRow label="Chefs de caisse" :value="stats.chefs_caisse" tone="warning" />
                        <SummaryRow label="Agences couvertes" :value="stats.caisses_associees" tone="muted" />
                    </SummaryPanel>

                    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <ShieldCheck class="h-4 w-4 text-indigo-600" />
                            Bon à savoir
                        </h2>
                        <ul class="mt-3 space-y-2.5 text-[11px] leading-4 text-slate-600">
                            <li class="flex gap-2">
                                <CircleCheck class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-500" />
                                <span>Seuls les caissiers actifs peuvent saisir des mouvements.</span>
                            </li>
                            <li class="flex gap-2">
                                <CircleCheck class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-500" />
                                <span>La limite journalière est contrôlée lors de la validation.</span>
                            </li>
                            <li class="flex gap-2">
                                <CircleCheck class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-500" />
                                <span>La réinitialisation du mot de passe met à jour le compte lié.</span>
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>

        <Transition name="fade">
            <div
                v-if="modalCaissierOuvert"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 backdrop-blur-sm"
                @click.self="fermerFormulaire"
            >
                <div class="flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <header class="flex items-start justify-between gap-4 bg-gradient-to-r from-indigo-600 to-indigo-700 px-5 py-4 text-white">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20 ring-inset">
                                <UserRoundPlus class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-base font-bold">
                                    {{ modeEdition ? 'Modifier le caissier' : 'Nouveau caissier' }}
                                </h2>
                                <p class="mt-0.5 text-[11px] text-indigo-100">
                                    {{
                                        modeEdition ? 'Mettre à jour les informations du caissier' : 'Renseignez les informations du nouveau caissier'
                                    }}
                                </p>
                                <p v-if="modeEdition && formModifie" class="mt-1 text-[10px] font-semibold text-amber-200">
                                    Modifications non enregistrées
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/10 hover:text-white"
                            aria-label="Fermer"
                            @click="fermerFormulaire"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <form class="min-h-0 flex-1 overflow-y-auto" @submit.prevent="sauvegarderCaissier">
                        <div class="space-y-4 p-5">
                            <FormSection title="Identité" description="Informations d'identification et matricule." step="1" tone="indigo">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                            >Nom <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            v-model="formCaissier.nom"
                                            type="text"
                                            required
                                            :class="classeChamp('nom')"
                                            placeholder="Ex. KOUASSI"
                                        />
                                        <p v-if="erreurChamp('nom')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('nom') }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                            >Prénom <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            v-model="formCaissier.prenom"
                                            type="text"
                                            required
                                            :class="classeChamp('prenom')"
                                            placeholder="Ex. Jean"
                                        />
                                        <p v-if="erreurChamp('prenom')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('prenom') }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Matricule</label>
                                        <input
                                            v-model="formCaissier.matricule"
                                            type="text"
                                            :class="classeChamp('matricule')"
                                            placeholder="Ex. CAIS-2026-001"
                                        />
                                        <p v-if="erreurChamp('matricule')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('matricule') }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                            >Date d'affectation <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            v-model="formCaissier.date_affectation"
                                            type="date"
                                            required
                                            :class="classeChamp('date_affectation')"
                                        />
                                        <p v-if="erreurChamp('date_affectation')" class="mt-1 text-[11px] text-rose-600">
                                            {{ erreurChamp('date_affectation') }}
                                        </p>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection title="Contact" description="Coordonnées professionnelles du caissier." step="2" tone="emerald">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Email</label>
                                        <div class="relative">
                                            <Mail class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                            <input
                                                v-model="formCaissier.email"
                                                type="email"
                                                :class="[classeChamp('email'), 'pl-9']"
                                                placeholder="nom@exemple.cm"
                                            />
                                        </div>
                                        <p v-if="erreurChamp('email')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('email') }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Téléphone</label>
                                        <div class="relative">
                                            <Phone class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                            <input
                                                v-model="formCaissier.telephone"
                                                type="tel"
                                                :class="[classeChamp('telephone'), 'pl-9']"
                                                placeholder="+237 6XX XXX XXX"
                                            />
                                        </div>
                                        <p v-if="erreurChamp('telephone')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('telephone') }}</p>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Affectation & permissions"
                                description="Agence, rôle, statut et plafond de validation."
                                step="3"
                                tone="amber"
                            >
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                            >Agence <span class="text-rose-500">*</span></label
                                        >
                                        <select v-model="formCaissier.agence_uuid" required :class="classeChamp('agence_uuid')">
                                            <option value="">Sélectionner une agence</option>
                                            <option v-for="agence in agences" :key="routeIdentifier(agence)" :value="routeIdentifier(agence)">
                                                {{ agence.libelle || agence.nom }}
                                            </option>
                                        </select>
                                        <p v-if="erreurChamp('agence_id')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('agence_id') }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                            >Rôle <span class="text-rose-500">*</span></label
                                        >
                                        <select v-model="formCaissier.role" required :class="classeChamp('role')">
                                            <option value="caissier">Caissier</option>
                                            <option value="superviseur">Superviseur</option>
                                            <option value="chef_caisse">Chef de caisse</option>
                                        </select>
                                        <p v-if="erreurChamp('role')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('role') }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                            >Statut <span class="text-rose-500">*</span></label
                                        >
                                        <select v-model="formCaissier.statut" required :class="classeChamp('statut')">
                                            <option value="actif">Actif</option>
                                            <option value="inactif">Inactif</option>
                                            <option value="suspendu">Suspendu</option>
                                        </select>
                                        <p v-if="erreurChamp('statut')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('statut') }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                            >Limite journalière</label
                                        >
                                        <div class="relative">
                                            <input
                                                v-model="formCaissier.limite_journaliere"
                                                type="number"
                                                min="0"
                                                step="1"
                                                :class="[classeChamp('limite_journaliere'), 'pr-16']"
                                                placeholder="0"
                                            />
                                            <span class="absolute top-1/2 right-3 -translate-y-1/2 text-[11px] font-bold text-slate-400">FCFA</span>
                                        </div>
                                        <p class="mt-1 text-[11px] text-slate-400">0 signifie aucune limite.</p>
                                        <p v-if="erreurChamp('limite_journaliere')" class="mt-1 text-[11px] text-rose-600">
                                            {{ erreurChamp('limite_journaliere') }}
                                        </p>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                            Caisses attribuées
                                        </label>
                                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                            <div v-if="caissesDisponibles.length === 0" class="text-[11px] text-slate-500">
                                                Aucune caisse active disponible.
                                            </div>
                                            <div v-else class="grid max-h-52 gap-2 overflow-y-auto pr-1 sm:grid-cols-2">
                                                <label
                                                    v-for="caisse in caissesDisponibles"
                                                    :key="caisse.id"
                                                    class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600"
                                                        :checked="formCaissier.caisse_ids.includes(caisse.identifiant)"
                                                        @change="toggleCaisseAttribuee(caisse.identifiant)"
                                                    />
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block truncate font-semibold text-slate-800">{{ caisse.nom }}</span>
                                                        <span class="block truncate text-[11px] text-slate-400">{{ caisse.agence }}</span>
                                                    </span>
                                                    <button
                                                        v-if="formCaissier.caisse_ids.includes(caisse.identifiant)"
                                                        type="button"
                                                        class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                                        :class="
                                                            formCaissier.caisse_principale_id === caisse.identifiant
                                                                ? 'bg-indigo-600 text-white'
                                                                : 'bg-slate-100 text-slate-600 hover:bg-indigo-50 hover:text-indigo-700'
                                                        "
                                                        @click.prevent="definirCaissePrincipale(caisse.identifiant)"
                                                    >
                                                        {{ formCaissier.caisse_principale_id === caisse.identifiant ? 'Principale' : 'Définir' }}
                                                    </button>
                                                </label>
                                            </div>
                                            <p class="mt-2 text-[11px] text-slate-400">
                                                Les caissiers/chefs de caisse ne verront que les caisses attribuées. La caisse principale est
                                                sélectionnée par défaut.
                                            </p>
                                            <p v-if="erreurChamp('caisse_ids')" class="mt-1 text-[11px] text-rose-600">
                                                {{ erreurChamp('caisse_ids') }}
                                            </p>
                                            <p v-if="erreurChamp('caisse_principale_id')" class="mt-1 text-[11px] text-rose-600">
                                                {{ erreurChamp('caisse_principale_id') }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection title="Notes" description="Informations complémentaires internes." step="4" tone="slate">
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Remarques</label>
                                <textarea
                                    v-model="formCaissier.notes"
                                    rows="3"
                                    :class="[classeChamp('notes'), 'resize-none']"
                                    placeholder="Ex. Formation prévue en septembre…"
                                ></textarea>
                                <p v-if="erreurChamp('notes')" class="mt-1 text-[11px] text-rose-600">{{ erreurChamp('notes') }}</p>
                            </FormSection>
                        </div>

                        <footer
                            class="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white/95 px-5 py-3 backdrop-blur"
                        >
                            <p class="text-[11px] text-slate-400"><span class="font-semibold text-rose-500">*</span> Champs obligatoires</p>
                            <div class="flex items-center gap-2">
                                <button type="button" :class="boutonSecondaire" @click="fermerFormulaire">Annuler</button>
                                <button type="submit" :class="boutonValidation" :disabled="sauvegarde">
                                    <LoaderCircle v-if="sauvegarde" class="h-4 w-4 animate-spin" />
                                    <CircleCheck v-else class="h-4 w-4" />
                                    {{ modeEdition ? 'Mettre à jour' : 'Créer le caissier' }}
                                </button>
                            </div>
                        </footer>
                    </form>
                </div>
            </div>
        </Transition>

        <Transition name="fade">
            <div
                v-if="modalDetailsOuvert && caissierDetails"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 backdrop-blur-sm"
                @click.self="fermerDetails"
            >
                <div class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <header class="flex items-start justify-between gap-4 bg-gradient-to-r from-slate-900 to-indigo-900 px-5 py-4 text-white">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20 ring-inset">
                                <Eye class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-base font-bold">Détails du caissier</h2>
                                <p class="mt-0.5 text-[11px] text-indigo-100">Fiche complète et affectation</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/10 hover:text-white"
                            aria-label="Fermer"
                            @click="fermerDetails"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                        <div class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-black text-indigo-700"
                            >
                                {{ initiales(caissierDetails) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-900">{{ caissierDetails.nom_complet }}</p>
                                <p class="truncate text-xs text-slate-500">{{ caissierDetails.matricule || 'Sans matricule' }}</p>
                            </div>
                        </div>

                        <SummaryPanel title="Informations" subtitle="Données enregistrées dans le système">
                            <SummaryRow label="Email" :value="caissierDetails.email || '—'" />
                            <SummaryRow label="Téléphone" :value="caissierDetails.telephone || '—'" />
                            <SummaryRow label="Agence" :value="caissierDetails.agence || '—'" />
                            <SummaryRow
                                label="Caisses attribuées"
                                :value="
                                    (caissierDetails.caisses || []).map((c: any) => c.nom + (c.is_principale ? ' (principale)' : '')).join(', ') ||
                                    'Aucune'
                                "
                            />
                            <SummaryRow label="Rôle" :value="libelleRole(caissierDetails.role)" />
                            <SummaryRow label="Statut" :value="libelleStatut(caissierDetails.statut)" />
                            <SummaryRow label="Limite journalière" :value="formatMontant(caissierDetails.limite_journaliere)" />
                            <SummaryRow label="Affectation" :value="formaterDateFr(caissierDetails.date_affectation)" />
                        </SummaryPanel>

                        <section v-if="caissierDetails.notes" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <h3 class="flex items-center gap-2 text-xs font-bold text-slate-800">
                                <FileText class="h-4 w-4 text-slate-400" />
                                Notes et remarques
                            </h3>
                            <p class="mt-2 text-xs leading-5 whitespace-pre-wrap text-slate-600">{{ caissierDetails.notes }}</p>
                        </section>
                    </div>

                    <footer class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-3">
                        <button type="button" :class="boutonSecondaire" @click="fermerDetails">Fermer</button>
                        <button type="button" :class="boutonPrimaire" @click="editerDepuisDetails">
                            <Pencil class="h-4 w-4" />
                            Modifier
                        </button>
                    </footer>
                </div>
            </div>
        </Transition>

        <Transition name="fade">
            <div
                v-if="modalConfirmationOuvert && caissierASupprimer"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-3 backdrop-blur-sm"
                @click.self="annulerSuppression"
            >
                <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <Trash2 class="h-5 w-5" />
                    </div>
                    <h2 class="mt-3 text-base font-bold text-slate-900">Supprimer ce caissier ?</h2>
                    <p class="mt-1 text-xs leading-5 text-slate-500">
                        Le compte utilisateur associé sera également supprimé. Cette action est irréversible.
                    </p>
                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-xs font-bold text-slate-900">{{ caissierASupprimer.nom_complet }}</p>
                        <p class="text-[11px] text-slate-500">{{ caissierASupprimer.email || 'Sans email' }} · {{ caissierASupprimer.agence }}</p>
                    </div>
                    <div class="mt-5 flex items-center justify-end gap-2">
                        <button type="button" :class="boutonSecondaire" @click="annulerSuppression">Annuler</button>
                        <button
                            type="button"
                            :class="[boutonPrimaire, 'bg-rose-600 hover:bg-rose-700 focus:ring-rose-200']"
                            :disabled="traitementId === caissierASupprimer.id"
                            @click="confirmerSuppression"
                        >
                            <LoaderCircle v-if="traitementId === caissierASupprimer.id" class="h-4 w-4 animate-spin" />
                            <Trash2 v-else class="h-4 w-4" />
                            Supprimer définitivement
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <PasswordResetModal
            :show="showPasswordModal"
            :user="currentUserForPassword"
            user-type="caissier"
            @close="showPasswordModal = false"
            @success="handlePasswordSuccess"
        />

        <Transition name="toast">
            <div
                v-if="notification.visible"
                class="fixed top-4 right-4 z-[70] flex max-w-md items-start gap-3 rounded-xl border bg-white px-4 py-3 shadow-xl"
                :class="notification.type === 'error' ? 'border-rose-200' : 'border-emerald-200'"
                role="status"
            >
                <CircleAlert v-if="notification.type === 'error'" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                <CircleCheck v-else class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <p class="flex-1 text-xs font-semibold text-slate-700">{{ notification.message }}</p>
                <button
                    type="button"
                    class="text-slate-400 transition hover:text-slate-700"
                    aria-label="Fermer la notification"
                    @click="notification.visible = false"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>
        </Transition>
    </div>
</template>

<script setup lang="ts">
import FormSection from '@/components/shared/FormSection.vue';
import PasswordResetModal from '@/components/shared/PasswordResetModal.vue';
import SummaryPanel from '@/components/shared/SummaryPanel.vue';
import SummaryRow from '@/components/shared/SummaryRow.vue';
import PaginationSimple from '@/components/ui/PaginationSimple.vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import axiosInstance from '@/lib/axios';
import { formatMontant } from '@/utils/formatCaisse';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import {
    Building2,
    CircleAlert,
    CircleCheck,
    CirclePause,
    CirclePlay,
    Eye,
    FileText,
    KeyRound,
    LoaderCircle,
    Mail,
    MoreHorizontal,
    Pencil,
    Phone,
    RefreshCw,
    RotateCcw,
    Search,
    ShieldCheck,
    Trash2,
    UserRoundCheck,
    UserRoundPlus,
    UserRoundX,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';

type Notification = { visible: boolean; message: string; type: 'success' | 'error' };

type Pagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

type Statistiques = {
    total_caissiers: number;
    caissiers_actifs: number;
    caissiers_suspendus: number;
    superviseurs: number;
    chefs_caisse: number;
    ordonnateurs: number;
    caisses_associees: number;
};

type Identifiant = string | number;

const UUID_REGEX = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

function estUuid(valeur: unknown): valeur is string {
    return typeof valeur === 'string' && UUID_REGEX.test(valeur);
}

type CaissierFormulaire = {
    id: Identifiant | null;
    nom: string;
    prenom: string;
    email: string;
    telephone: string;
    matricule: string;
    agence_id: Identifiant | '';
    agence_uuid: string | null;
    caisse_ids: Identifiant[];
    caisse_uuids: string[];
    caisse_principale_id: Identifiant | '';
    caisse_principale_uuid: string | null;
    statut: string;
    role: string;
    limite_journaliere: number | string;
    date_affectation: string;
    notes: string;
};

type ReponseListe = Pagination & {
    data: any[];
    statistiques?: Partial<Statistiques>;
};

const champClassBase =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';
const boutonPrimaire =
    'inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-200 disabled:cursor-not-allowed disabled:opacity-50';
const boutonPrimaireClair =
    'inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-bold text-indigo-700 shadow-sm transition hover:bg-indigo-50';
const boutonSecondaire =
    'inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-indigo-200 hover:text-indigo-700 disabled:cursor-not-allowed disabled:opacity-50';
const boutonSecondaireClair =
    'inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-white/20';
const boutonValidation =
    'inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-200 disabled:cursor-not-allowed disabled:opacity-50';
const boutonIcone =
    'inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 disabled:cursor-not-allowed disabled:opacity-40';

const caissiers = ref<any[]>([]);
const agences = ref<any[]>([]);
const caissesDisponibles = ref<any[]>([]);
const chargementListe = ref(false);
const chargementReferences = ref(false);
const sauvegarde = ref(false);
const traitementId = ref<number | null>(null);
const pageActuelle = ref(1);

const filtres = reactive({ recherche: '', statut: '', role: '', agence_id: '', agence_uuid: '' });

const pagination = reactive<Pagination>({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: null,
    to: null,
});

const stats = reactive<Statistiques>({
    total_caissiers: 0,
    caissiers_actifs: 0,
    caissiers_suspendus: 0,
    superviseurs: 0,
    chefs_caisse: 0,
    ordonnateurs: 0,
    caisses_associees: 0,
});

const notification = ref<Notification>({ visible: false, message: '', type: 'success' });
const erreurs = reactive<Record<string, string | string[]>>({});

const modalCaissierOuvert = ref(false);
const modeEdition = ref(false);
const formulaireInitial = ref('');
const modalDetailsOuvert = ref(false);
const caissierDetails = ref<any>(null);
const modalConfirmationOuvert = ref(false);
const caissierASupprimer = ref<any>(null);
const showPasswordModal = ref(false);
const currentUserForPassword = ref<any>(null);

const formCaissier = reactive<CaissierFormulaire>({
    id: null,
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    matricule: '',
    agence_id: '',
    agence_uuid: null,
    caisse_ids: [],
    caisse_uuids: [],
    caisse_principale_id: '',
    caisse_principale_uuid: null,
    statut: 'actif',
    role: 'caissier',
    limite_journaliere: 0,
    date_affectation: new Date().toISOString().slice(0, 10),
    notes: '',
});

const ROLES: Record<string, string> = {
    caissier: 'Caissier',
    superviseur: 'Superviseur',
    chef_caisse: 'Chef de caisse',
};

const STATUTS: Record<string, string> = {
    actif: 'Actif',
    inactif: 'Inactif',
    suspendu: 'Suspendu',
};

const ROLE_CLASSES: Record<string, string> = {
    caissier: 'bg-indigo-50 text-indigo-700',
    superviseur: 'bg-emerald-50 text-emerald-700',
    chef_caisse: 'bg-violet-50 text-violet-700',
};

const LIGNE_STATUT_CLASSES: Record<string, string> = {
    actif: 'hover:bg-slate-50/70',
    inactif: 'bg-slate-50/40 hover:bg-slate-50/70',
    suspendu: 'bg-amber-50/80 hover:bg-amber-50',
};

const kpis = computed(() => [
    {
        label: 'Effectif total',
        valeur: stats.total_caissiers,
        hint: 'Caissiers enregistrés',
        tone: 'text-slate-900',
        icon: Users,
        iconTone: 'bg-slate-100 text-slate-600',
    },
    {
        label: 'En service',
        valeur: stats.caissiers_actifs,
        hint: 'Statut actif',
        tone: 'text-emerald-700',
        icon: UserRoundCheck,
        iconTone: 'bg-emerald-50 text-emerald-600',
    },
    {
        label: 'Suspendus',
        valeur: stats.caissiers_suspendus,
        hint: 'Accès temporairement bloqué',
        tone: 'text-amber-700',
        icon: UserRoundX,
        iconTone: 'bg-amber-50 text-amber-600',
    },
    {
        label: 'Agences',
        valeur: stats.caisses_associees,
        hint: 'Agences avec au moins un caissier',
        tone: 'text-indigo-700',
        icon: Building2,
        iconTone: 'bg-indigo-50 text-indigo-600',
    },
]);

const nombreCaissiersSimples = computed(() => Math.max(0, stats.total_caissiers - stats.superviseurs - stats.chefs_caisse));

const formModifie = computed(() => JSON.stringify(formCaissier) !== formulaireInitial.value);

let temporisateurFiltres: ReturnType<typeof setTimeout> | null = null;
let temporisateurNotification: ReturnType<typeof setTimeout> | null = null;
let requeteListe: AbortController | null = null;

function libelleRole(role: string | null | undefined): string {
    return (role && ROLES[role]) || role || '—';
}

function libelleStatut(statut: string | null | undefined): string {
    return (statut && STATUTS[statut]) || statut || '—';
}

function classeRole(role: string | null | undefined): string {
    return (role && ROLE_CLASSES[role]) || 'bg-slate-100 text-slate-600';
}

function classeLigneStatut(statut: string | null | undefined): string {
    return (statut && LIGNE_STATUT_CLASSES[statut]) || 'hover:bg-slate-50/70';
}

function initiales(caissier: any): string {
    if (caissier?.initials) {
        return caissier.initials;
    }
    const parties = `${caissier?.nom ?? ''} ${caissier?.prenom ?? ''}`.trim().split(/\s+/);
    const valeur = parties
        .slice(0, 2)
        .map((partie: string) => partie.charAt(0).toUpperCase())
        .join('');

    return valeur || '??';
}

function formatDateForInput(valeur: string | null | undefined): string {
    if (!valeur) {
        return '';
    }
    if (/^\d{4}-\d{2}-\d{2}$/.test(valeur)) {
        return valeur;
    }
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(valeur)) {
        const [jour, mois, annee] = valeur.split('/');
        return `${annee}-${mois}-${jour}`;
    }
    const date = new Date(valeur);
    if (!Number.isNaN(date.getTime())) {
        return date.toISOString().slice(0, 10);
    }
    return '';
}

function formaterDateFr(valeur: string | null | undefined): string {
    const iso = formatDateForInput(valeur);
    if (!iso) {
        return '—';
    }
    const [annee, mois, jour] = iso.split('-');
    return `${jour}/${mois}/${annee}`;
}

function estRequeteAnnulee(erreur: any): boolean {
    return erreur?.name === 'CanceledError' || erreur?.code === 'ERR_CANCELED';
}

function notifier(message: string, type: Notification['type'] = 'success'): void {
    notification.value = { visible: true, message, type };
    if (temporisateurNotification) {
        clearTimeout(temporisateurNotification);
    }
    temporisateurNotification = setTimeout(() => {
        notification.value.visible = false;
    }, 3500);
}

async function chargerCaissiers(page = 1): Promise<void> {
    requeteListe?.abort();
    const controleur = new AbortController();
    requeteListe = controleur;
    pageActuelle.value = page;
    chargementListe.value = true;

    try {
        const { data } = await axiosInstance.get<ReponseListe>('/caissiers', {
            params: {
                page,
                per_page: 10,
                recherche: filtres.recherche,
                statut: filtres.statut,
                role: filtres.role,
                agence_uuid: filtres.agence_uuid || null,
            },
            signal: controleur.signal,
        });

        caissiers.value = Array.isArray(data?.data) ? data.data : [];
        pagination.current_page = Number(data?.current_page) || page;
        pagination.last_page = Math.max(Number(data?.last_page) || 1, 1);
        pagination.per_page = Number(data?.per_page) || 10;
        pagination.total = Number(data?.total) || 0;
        pagination.from = data?.from ?? null;
        pagination.to = data?.to ?? null;

        if (data?.statistiques) {
            Object.assign(stats, data.statistiques);
        }

        if (caissiers.value.length === 0 && page > 1 && page > pagination.last_page) {
            await chargerCaissiers(pagination.last_page);
        }
    } catch (erreur: any) {
        if (!estRequeteAnnulee(erreur)) {
            notifier(erreur?.response?.data?.message || 'Impossible de charger les caissiers.', 'error');
        }
    } finally {
        if (requeteListe === controleur) {
            chargementListe.value = false;
        }
    }
}

async function chargerAgences(): Promise<void> {
    chargementReferences.value = true;
    try {
        const { data } = await axiosInstance.get('/agences', { params: { all: 1 } });
        agences.value = Array.isArray(data) ? data : [];
    } catch {
        notifier('Impossible de charger les agences.', 'error');
    } finally {
        chargementReferences.value = false;
    }
}

async function chargerCaissesDisponibles(): Promise<void> {
    try {
        const { data } = await axiosInstance.get('/caisses', { params: { per_page: 200 } });
        const liste = Array.isArray(data) ? data : Array.isArray(data?.data) ? data.data : [];
        caissesDisponibles.value = liste.map((c: any) => ({
            id: c.id,
            uuid: c.uuid ?? null,
            identifiant: routeIdentifier(c),
            nom: c.nom ?? c.nom_caisse ?? `Caisse #${c.id}`,
            agence: c.agence ?? c.agence_nom ?? 'N/A',
            agence_id: c.agence_id,
            agence_uuid: c.agence_uuid ?? null,
            statut: c.statut,
        }));
    } catch {
        caissesDisponibles.value = [];
    }
}

function actualiser(): void {
    void Promise.all([chargerCaissiers(pageActuelle.value), chargerAgences(), chargerCaissesDisponibles()]);
}

function reinitialiserFiltres(): void {
    filtres.recherche = '';
    filtres.statut = '';
    filtres.role = '';
    filtres.agence_id = '';
    filtres.agence_uuid = '';
}

watch(
    filtres,
    () => {
        pageActuelle.value = 1;
        if (temporisateurFiltres) {
            clearTimeout(temporisateurFiltres);
        }
        temporisateurFiltres = setTimeout(() => {
            void chargerCaissiers(1);
        }, 300);
    },
    { deep: true },
);

function reinitialiserErreurs(): void {
    Object.keys(erreurs).forEach((cle) => delete erreurs[cle]);
}

function erreurChamp(champ: string): string {
    const valeur = erreurs[champ];
    if (Array.isArray(valeur)) {
        return valeur[0] ?? '';
    }
    return valeur ?? '';
}

function classeChamp(champ: string): string {
    return erreurChamp(champ) ? `${champClassBase} border-rose-300 focus:border-rose-400 focus:ring-rose-100` : champClassBase;
}

function toggleCaisseAttribuee(caisseId: Identifiant): void {
    const ids: Identifiant[] = [...formCaissier.caisse_ids];
    const index = ids.findIndex((id) => String(id) === String(caisseId));
    if (index >= 0) {
        ids.splice(index, 1);
    } else {
        ids.push(caisseId);
    }
    formCaissier.caisse_ids = ids;
    if (!formCaissier.caisse_ids.some((id) => String(id) === String(formCaissier.caisse_principale_id))) {
        formCaissier.caisse_principale_id = formCaissier.caisse_ids[0] ?? '';
    }
}

function definirCaissePrincipale(caisseId: Identifiant): void {
    if (formCaissier.caisse_ids.some((id) => String(id) === String(caisseId))) {
        formCaissier.caisse_principale_id = caisseId;
    }
}

function ouvrirFormulaire(caissier: any = null): void {
    reinitialiserErreurs();
    const caisseIds: Identifiant[] =
        Array.isArray(caissier?.caisse_uuids) && caissier.caisse_uuids.length > 0
            ? caissier.caisse_uuids
            : Array.isArray(caissier?.caisse_ids)
              ? caissier.caisse_ids
              : Array.isArray(caissier?.caisses)
                ? caissier.caisses.map((c: any) => routeIdentifier(c)).filter((id: any) => id !== null && id !== '')
                : [];
    const principale = caissier?.caisse_principale_uuid ?? caissier?.caisse_principale_id ?? caisseIds[0] ?? '';
    Object.assign(formCaissier, {
        id: routeIdentifier(caissier),
        nom: caissier?.nom ?? '',
        prenom: caissier?.prenom ?? '',
        email: caissier?.email ?? '',
        telephone: caissier?.telephone ?? '',
        matricule: caissier?.matricule ?? '',
        agence_id: caissier?.agence_id ?? '',
        agence_uuid: caissier?.agence_uuid ?? null,
        caisse_ids: caisseIds,
        caisse_uuids: caisseIds.filter(estUuid),
        caisse_principale_id: caisseIds.some((id) => String(id) === String(principale)) ? principale : (caisseIds[0] ?? ''),
        caisse_principale_uuid: estUuid(principale) ? principale : null,
        statut: caissier?.statut ?? 'actif',
        role: caissier?.role ?? 'caissier',
        limite_journaliere: caissier?.limite_journaliere ?? 0,
        date_affectation: formatDateForInput(caissier?.date_affectation) || new Date().toISOString().slice(0, 10),
        notes: caissier?.notes ?? '',
    });
    modeEdition.value = Boolean(caissier);
    formulaireInitial.value = JSON.stringify(formCaissier);
    modalCaissierOuvert.value = true;
}

function fermerFormulaire(): void {
    modalCaissierOuvert.value = false;
    modeEdition.value = false;
    reinitialiserErreurs();
}

async function sauvegarderCaissier(): Promise<void> {
    reinitialiserErreurs();
    sauvegarde.value = true;
    const estEdition = modeEdition.value;

    try {
        const caisseIdentifiants: Identifiant[] = Array.isArray(formCaissier.caisse_ids) ? formCaissier.caisse_ids : [];
        const caisseUuids = caisseIdentifiants.filter(estUuid);
        const caisseIds = caisseIdentifiants
            .filter((id) => !estUuid(id) && String(id).trim() !== '')
            .map((id) => (typeof id === 'number' ? id : Number(id)))
            .filter((id) => Number.isFinite(id));
        const principaleId: Identifiant | null = formCaissier.caisse_principale_id || caisseIdentifiants[0] || null;
        const principaleEstUuid = estUuid(principaleId);
        const chargeUtile = {
            ...formCaissier,
            limite_journaliere: formCaissier.limite_journaliere === '' ? 0 : Number(formCaissier.limite_journaliere),
            caisse_ids: caisseIds,
            caisse_uuids: caisseUuids,
            caisse_principale_id: !principaleEstUuid && principaleId !== null ? Number(principaleId) : null,
            caisse_principale_uuid: principaleEstUuid ? principaleId : null,
        };

        if (estEdition) {
            await axiosInstance.put(`/caissiers/${formCaissier.id}`, chargeUtile);
        } else {
            await axiosInstance.post('/caissiers', chargeUtile);
        }

        modalCaissierOuvert.value = false;
        modeEdition.value = false;
        notifier(estEdition ? 'Informations du caissier mises à jour.' : 'Caissier créé avec succès.');
        await chargerCaissiers(pageActuelle.value);
    } catch (erreur: any) {
        if (erreur?.response?.status === 422) {
            Object.assign(erreurs, erreur.response.data?.errors ?? {});
            notifier('Vérifiez les champs signalés.', 'error');
        } else {
            notifier(erreur?.response?.data?.message || 'Impossible d’enregistrer le caissier.', 'error');
        }
    } finally {
        sauvegarde.value = false;
    }
}

function voirDetails(caissier: any): void {
    caissierDetails.value = caissier;
    modalDetailsOuvert.value = true;
}

function fermerDetails(): void {
    modalDetailsOuvert.value = false;
    caissierDetails.value = null;
}

function editerDepuisDetails(): void {
    const caissier = caissierDetails.value;
    fermerDetails();
    if (caissier) {
        ouvrirFormulaire(caissier);
    }
}

async function suspendreCaissier(caissier: any): Promise<void> {
    traitementId.value = caissier.id;
    try {
        const { data } = await axiosInstance.put(`/caissiers/${routeIdentifier(caissier)}/suspendre`);
        notifier(data?.message || 'Statut du caissier mis à jour.');
        await chargerCaissiers(pageActuelle.value);
    } catch (erreur: any) {
        notifier(erreur?.response?.data?.message || 'Impossible de modifier le statut.', 'error');
    } finally {
        traitementId.value = null;
    }
}

function demanderSuppression(caissier: any): void {
    caissierASupprimer.value = caissier;
    modalConfirmationOuvert.value = true;
}

function annulerSuppression(): void {
    modalConfirmationOuvert.value = false;
    caissierASupprimer.value = null;
}

async function confirmerSuppression(): Promise<void> {
    const caissier = caissierASupprimer.value;
    if (!caissier) {
        return;
    }

    traitementId.value = caissier.id;
    try {
        await axiosInstance.delete(`/caissiers/${routeIdentifier(caissier)}`);
        annulerSuppression();
        notifier('Caissier supprimé avec succès.');
        await chargerCaissiers(pageActuelle.value);
    } catch (erreur: any) {
        notifier(erreur?.response?.data?.message || 'Impossible de supprimer le caissier.', 'error');
    } finally {
        traitementId.value = null;
    }
}

function ouvrirMotDePasse(caissier: any): void {
    currentUserForPassword.value = caissier;
    showPasswordModal.value = true;
}

function handlePasswordSuccess(donnees: any): void {
    showPasswordModal.value = false;
    notifier(`Mot de passe réinitialisé pour ${donnees?.user?.name || 'le caissier'}.`);
}

onMounted(() => {
    void Promise.all([chargerCaissiers(1), chargerAgences(), chargerCaissesDisponibles()]);
});

onUnmounted(() => {
    requeteListe?.abort();
    if (temporisateurFiltres) {
        clearTimeout(temporisateurFiltres);
    }
    if (temporisateurNotification) {
        clearTimeout(temporisateurNotification);
    }
});
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.18s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.toast-enter-active {
    transition:
        transform 0.25s ease,
        opacity 0.25s ease;
}

.toast-leave-active {
    transition:
        transform 0.18s ease,
        opacity 0.18s ease;
}

.toast-enter-from,
.toast-leave-to {
    transform: translateX(12px);
    opacity: 0;
}
</style>
