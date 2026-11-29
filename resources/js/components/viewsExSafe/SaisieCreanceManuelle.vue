<template>
    <div class="min-h-screen bg-[#f5f7fb] text-slate-900">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <!-- Header -->
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex items-start gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/20"
                    >
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M9 14l2 2 4-5m5 1a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold tracking-[0.2em] text-indigo-600 uppercase">Créances</p>
                        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Nouvelle créance manuelle</h1>
                        <p class="mt-1 max-w-2xl text-sm text-slate-500">
                            Enregistrez une créance client, définissez l'échéance et suivez son statut depuis un seul endroit.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="retourListe"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Retour aux créances
                </button>
            </div>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <!-- Form -->
                <div class="min-w-0">
                    <form @submit.prevent="enregistrerCreance" class="space-y-6">
                        <!-- Client & contexte -->
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.8"
                                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                            />
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-sm font-semibold text-slate-900">Client & contexte</h2>
                                        <p class="text-xs text-slate-500">Identifiez le client et les acteurs liés à la créance.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                                <div class="relative sm:col-span-2 lg:col-span-1">
                                    <label class="field-label">Client <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                                />
                                            </svg>
                                        </span>
                                        <input
                                            v-model="rechercheClient"
                                            @input="rechercherClients"
                                            @focus="
                                                showClientSuggestions = true;
                                                rechercherClients();
                                            "
                                            @blur="masquerSuggestionsClient"
                                            type="text"
                                            :required="!form.client_id"
                                            class="field-input pl-9"
                                            placeholder="Rechercher par nom ou code..."
                                        />
                                    </div>
                                    <div
                                        v-if="showClientSuggestions && clientSuggestions.length > 0"
                                        class="absolute z-30 mt-2 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl shadow-slate-200/50"
                                    >
                                        <button
                                            type="button"
                                            v-for="client in clientSuggestions"
                                            :key="client.id"
                                            @click="selectionnerClient(client)"
                                            class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left transition hover:bg-indigo-50"
                                        >
                                            <div>
                                                <div class="text-sm font-medium text-slate-900">{{ client.nom }}</div>
                                                <div class="text-xs text-slate-500">{{ client.code }}</div>
                                            </div>
                                            <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    </div>
                                    <p v-if="errors.client_id" class="field-error">{{ errors.client_id }}</p>
                                </div>

                                <div>
                                    <label class="field-label">Agence</label>
                                    <select v-model="form.agence_id" class="field-input">
                                        <option value="">Sélectionner une agence</option>
                                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="field-label">Vendeur <span class="text-rose-500">*</span></label>
                                    <select v-model="form.vendeur_id" @change="onVendeurChange" required class="field-input">
                                        <option value="">Sélectionner un vendeur</option>
                                        <option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">
                                            {{ vendeur.nom }} {{ vendeur.prenom }}
                                        </option>
                                    </select>
                                    <p v-if="errors.vendeur_id" class="field-error">{{ errors.vendeur_id }}</p>
                                </div>

                                <div>
                                    <label class="field-label">Mode de paiement <span class="text-rose-500">*</span></label>
                                    <select v-model="form.mode_paiement_id" required class="field-input">
                                        <option value="">Sélectionner un mode</option>
                                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">{{ mode.libelle }}</option>
                                    </select>
                                    <p v-if="errors.mode_paiement_id" class="field-error">{{ errors.mode_paiement_id }}</p>
                                </div>

                                <div class="sm:col-span-2 lg:col-span-1">
                                    <label class="field-label">Commercial</label>
                                    <select v-model="form.commercial_id" class="field-input">
                                        <option value="">Sélectionner un commercial</option>
                                        <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                                            {{ commercial.nom }} {{ commercial.prenom }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <!-- Facture -->
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.8"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                            />
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-sm font-semibold text-slate-900">Informations facture</h2>
                                        <p class="text-xs text-slate-500">Références et dates de la créance.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                                <div>
                                    <label class="field-label">Numéro de facture externe</label>
                                    <input v-model="form.numero_facture" type="text" placeholder="Ex: FAC-2024-001" class="field-input" />
                                </div>
                                <div>
                                    <label class="field-label">Code facture existant</label>
                                    <input v-model="form.code_facture" type="text" placeholder="Laisser vide pour créer" class="field-input" />
                                    <p class="mt-1.5 text-xs text-slate-400">Si vide, une facture sera créée automatiquement.</p>
                                </div>
                                <div>
                                    <label class="field-label">Date de facture <span class="text-rose-500">*</span></label>
                                    <input v-model="form.date_facture" type="date" required class="field-input" />
                                    <p v-if="errors.date_facture" class="field-error">{{ errors.date_facture }}</p>
                                </div>
                                <div>
                                    <label class="field-label">Date d'échéance <span class="text-rose-500">*</span></label>
                                    <input v-model="form.date_echeance" type="date" required class="field-input" />
                                    <p v-if="errors.date_echeance" class="field-error">{{ errors.date_echeance }}</p>
                                </div>
                            </div>
                        </section>

                        <!-- Montants -->
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.8"
                                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                            />
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-sm font-semibold text-slate-900">Montants</h2>
                                        <p class="text-xs text-slate-500">Définissez le montant initial, l'acompte et le reste dû.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-5 sm:p-6">
                                <div class="grid gap-5 sm:grid-cols-3">
                                    <div>
                                        <label class="field-label">Montant initial <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <input
                                                v-model.number="form.montant_initial"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                required
                                                @input="calculerMontantRestant"
                                                class="field-input pr-14"
                                            />
                                            <span
                                                class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400"
                                                >FCFA</span
                                            >
                                        </div>
                                        <p v-if="errors.montant_initial" class="field-error">{{ errors.montant_initial }}</p>
                                    </div>
                                    <div>
                                        <label class="field-label">Acompte initial</label>
                                        <div class="relative">
                                            <input
                                                v-model.number="form.acompte_initial"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                @input="calculerMontantRestant"
                                                class="field-input pr-14"
                                            />
                                            <span
                                                class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400"
                                                >FCFA</span
                                            >
                                        </div>
                                    </div>
                                    <div>
                                        <label class="field-label">Montant restant <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <input
                                                v-model.number="form.montant_restant"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                required
                                                readonly
                                                class="field-input bg-slate-50 pr-14 text-slate-700"
                                            />
                                            <span
                                                class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400"
                                                >FCFA</span
                                            >
                                        </div>
                                        <p v-if="errors.montant_restant" class="field-error">{{ errors.montant_restant }}</p>
                                    </div>
                                </div>

                                <div v-if="(form.acompte_initial || 0) > 0" class="mt-5 rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                                    <label class="field-label text-amber-900">Caisse pour l'acompte <span class="text-rose-500">*</span></label>
                                    <select
                                        v-model="form.caisse_id"
                                        class="field-input mt-1 border-amber-200 bg-white focus:border-amber-400 focus:ring-amber-400/20"
                                    >
                                        <option value="">Sélectionner la caisse d'encaissement</option>
                                        <option v-for="c in caisses" :key="c.id" :value="c.id">
                                            {{ c.nom_caisse || c.nom }} ({{ c.agence || 'N/A' }})
                                        </option>
                                    </select>
                                    <p class="mt-1.5 text-xs text-amber-700">
                                        L'acompte sera enregistré en caisse et apparaîtra dans les mouvements.
                                    </p>
                                    <p v-if="errors.caisse_id" class="field-error">{{ errors.caisse_id }}</p>
                                </div>

                                <div class="mt-5 rounded-xl bg-slate-50 p-4">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-medium text-slate-600">Progression du paiement</span>
                                        <span class="font-semibold text-indigo-600">{{ trimDecimalZeros(pourcentagePaye.toFixed(2)) }}%</span>
                                    </div>
                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">
                                        <div
                                            class="h-full rounded-full bg-indigo-600 transition-all duration-300"
                                            :style="{ width: Math.min(100, Math.max(0, pourcentagePaye)) + '%' }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Statut -->
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.8"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                            />
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-sm font-semibold text-slate-900">Statut & commentaires</h2>
                                        <p class="text-xs text-slate-500">Suivi interne de la créance.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                                <div>
                                    <label class="field-label">Statut de suivi</label>
                                    <select v-model="form.statut_suivi" class="field-input">
                                        <option value="actif">Actif</option>
                                        <option value="en_retard">En retard</option>
                                        <option value="recouvrement">Recouvrement</option>
                                        <option value="solde">Soldé</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="field-label">Date dernier paiement</label>
                                    <input v-model="form.date_dernier_paiement" type="date" class="field-input" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="field-label">Commentaires</label>
                                    <textarea
                                        v-model="form.commentaires_suivi"
                                        rows="3"
                                        placeholder="Ajoutez un contexte utile pour le suivi..."
                                        class="field-input resize-y"
                                    ></textarea>
                                </div>
                            </div>
                        </section>

                        <!-- Actions -->
                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                @click="retourListe"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                :disabled="enregistrementEnCours"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg v-if="enregistrementEnCours" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                {{ enregistrementEnCours ? 'Enregistrement...' : 'Enregistrer la créance' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Summary aside -->
                <aside class="xl:sticky xl:top-6 xl:self-start">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                        <p class="text-xs font-semibold tracking-[0.18em] text-slate-400 uppercase">Résumé</p>
                        <div class="mt-4 space-y-4">
                            <div>
                                <p class="text-xs text-slate-500">Client</p>
                                <p class="mt-0.5 text-sm font-medium text-slate-900">{{ libelleClient }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-xs text-slate-500">Montant initial</p>
                                    <p class="mt-0.5 text-sm font-semibold text-slate-900">
                                        {{ formatterMontant(form.montant_initial || 0) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Reste à payer</p>
                                    <p class="mt-0.5 text-sm font-semibold text-indigo-600">
                                        {{ formatterMontant(form.montant_restant || 0) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                    </p>
                                </div>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-4">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-500">Payé</span>
                                    <span class="font-semibold text-slate-700">{{ trimDecimalZeros(pourcentagePaye.toFixed(2)) }}%</span>
                                </div>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
                                    <div
                                        class="h-full rounded-full bg-indigo-600"
                                        :style="{ width: Math.min(100, Math.max(0, pourcentagePaye)) + '%' }"
                                    ></div>
                                </div>
                            </div>
                            <div class="border-t border-slate-100 pt-4">
                                <p class="text-xs text-slate-500">Échéance</p>
                                <p class="mt-0.5 text-sm font-medium text-slate-900">
                                    {{ form.date_echeance ? formatterDate(form.date_echeance) : 'Non définie' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Statut</p>
                                <span
                                    class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="statutCreanceClass(form.statut_suivi)"
                                    >{{ libelleStatut }}</span
                                >
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <!-- Liste -->
            <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Créances manuelles enregistrées</h2>
                        <p class="text-sm text-slate-500">Consultez et filtrez les créances déjà saisies.</p>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600"
                        >{{ paginationListe.total }} résultat(s)</span
                    >
                </div>

                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                        <input
                            v-model="afficherToutesCreances"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            @change="chargerListeCreances(1)"
                        />
                        Afficher toutes les créances
                    </label>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="relative">
                            <label class="field-label-sm">Nom client</label>
                            <input
                                v-model="filtresListe.nom_client"
                                type="text"
                                placeholder="Filtrer..."
                                class="field-input-sm"
                                @focus="showSuggestionsNomClient = true"
                                @input="appliquerFiltresDynamiqueDebounce()"
                                @blur="masquerSuggestionsNomClientFiltre()"
                            />
                            <div
                                v-if="showSuggestionsNomClient && suggestionsNomClientFiltre.length > 0"
                                class="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg"
                            >
                                <div
                                    v-for="client in suggestionsNomClientFiltre"
                                    :key="client.id"
                                    @mousedown.prevent="selectionnerNomClientFiltre(client)"
                                    class="cursor-pointer rounded-lg px-3 py-2 text-sm hover:bg-indigo-50"
                                >
                                    <span class="font-medium text-slate-900">{{ client.nom }}</span>
                                    <span class="ml-2 text-slate-400">{{ client.code }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="relative">
                            <label class="field-label-sm">Code facture</label>
                            <input
                                v-model="filtresListe.code_facture"
                                type="text"
                                placeholder="Filtrer..."
                                class="field-input-sm"
                                @focus="showSuggestionsCodeFacture = true"
                                @input="appliquerFiltresDynamiqueDebounce()"
                                @blur="masquerSuggestionsCodeFactureFiltre()"
                            />
                            <div
                                v-if="showSuggestionsCodeFacture && suggestionsCodeFactureFiltre.length > 0"
                                class="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg"
                            >
                                <div
                                    v-for="code in suggestionsCodeFactureFiltre"
                                    :key="code"
                                    @mousedown.prevent="selectionnerCodeFactureFiltre(code)"
                                    class="cursor-pointer rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-indigo-50"
                                >
                                    {{ code }}
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="field-label-sm">Statut</label>
                            <select v-model="filtresListe.statut" class="field-input-sm" @change="appliquerFiltresDynamique()">
                                <option value="">Tous</option>
                                <option value="actif">Actif</option>
                                <option value="en_retard">En retard</option>
                                <option value="recouvrement">Recouvrement</option>
                                <option value="solde">Soldé</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label-sm">Agence</label>
                            <select v-model="filtresListe.agence_id" class="field-input-sm" @change="appliquerFiltresDynamique()">
                                <option value="">Toutes</option>
                                <option v-for="a in agences" :key="a.id" :value="a.id">{{ a.libelle }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label-sm">Caisse</label>
                            <select v-model="filtresListe.caisse_id" class="field-input-sm" @change="appliquerFiltresDynamique()">
                                <option value="">Toutes</option>
                                <option v-for="c in caisses" :key="c.id" :value="c.id">{{ c.nom_caisse || c.nom }} ({{ c.agence || 'N/A' }})</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label-sm">Montant min</label>
                            <input
                                v-model.number="filtresListe.montant_min"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="0"
                                class="field-input-sm"
                                @input="appliquerFiltresDynamiqueDebounce()"
                            />
                        </div>
                        <div>
                            <label class="field-label-sm">Montant max</label>
                            <input
                                v-model.number="filtresListe.montant_max"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="∞"
                                class="field-input-sm"
                                @input="appliquerFiltresDynamiqueDebounce()"
                            />
                        </div>
                        <div>
                            <label class="field-label-sm">Création du</label>
                            <input
                                v-model="filtresListe.date_creation_debut"
                                type="date"
                                class="field-input-sm"
                                @change="appliquerFiltresDynamique()"
                            />
                        </div>
                        <div>
                            <label class="field-label-sm">Création au</label>
                            <input
                                v-model="filtresListe.date_creation_fin"
                                type="date"
                                class="field-input-sm"
                                @change="appliquerFiltresDynamique()"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="chargerListeCreances(1)"
                            :disabled="loadingListe"
                            class="inline-flex items-center rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-slate-800 disabled:opacity-50"
                        >
                            {{ loadingListe ? 'Chargement...' : 'Rafraîchir' }}
                        </button>
                        <button
                            type="button"
                            @click="reinitialiserFiltresListe"
                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Réinitialiser
                        </button>
                        <span v-if="libellePeriodeAffichee" class="text-xs text-slate-500">{{ libellePeriodeAffichee }}</span>
                    </div>
                </div>

                <div class="overflow-x-auto border-t border-slate-100">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 sm:px-6">Client</th>
                                <th class="hidden px-4 py-3 lg:table-cell">Facture</th>
                                <th class="hidden px-4 py-3 text-right sm:table-cell">Initial</th>
                                <th class="px-4 py-3 text-right">Restant</th>
                                <th class="hidden px-4 py-3 md:table-cell">Échéance</th>
                                <th class="px-4 py-3">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="c in creancesListe" :key="c.id" class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3 sm:px-6">
                                    <div class="font-medium text-slate-900">{{ c.client?.nom ?? '—' }}</div>
                                    <div class="text-xs text-slate-400">
                                        {{ c.client?.code ?? '' }}
                                        <span class="lg:hidden" v-if="c.facture?.code_facture">· {{ c.facture.code_facture }}</span>
                                    </div>
                                </td>
                                <td class="hidden px-4 py-3 text-slate-600 lg:table-cell">{{ c.facture?.code_facture ?? '—' }}</td>
                                <td class="hidden px-4 py-3 text-right text-slate-600 sm:table-cell">
                                    {{ formatterMontant(Number(c.montant_initial)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ formatterMontant(Number(c.montant_restant)) }}</td>
                                <td class="hidden px-4 py-3 text-slate-600 md:table-cell">{{ formatterDateShort(c.facture?.date_echeance) }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                        :class="statutCreanceClass(c.statut_suivi)"
                                        >{{ libelleStatutCreance(c.statut_suivi) }}</span
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="loadingListe && creancesListe.length === 0" class="space-y-3 p-5 sm:p-6">
                    <Skeleton v-for="n in 5" :key="n" class="h-11 w-full rounded-lg" />
                </div>
                <div v-else-if="!loadingListe && creancesListe.length === 0" class="px-6 py-14 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M9 17v-2m3 2v-4m3 4v-6M5 20h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v11a2 2 0 002 2z"
                            />
                        </svg>
                    </div>
                    <h3 class="mt-3 text-sm font-medium text-slate-900">Aucune créance trouvée</h3>
                    <p class="mt-1 text-sm text-slate-500">Ajustez vos filtres ou créez une nouvelle créance.</p>
                </div>

                <PaginationSimple :pagination="paginationListe" label="créance(s)" :disabled="loadingListe" @change="chargerListeCreances($event)" />
            </section>
        </div>

        <!-- Confirmation modal -->
        <Teleport to="body">
            <div
                v-if="showModalConfirmation"
                class="fixed inset-0 z-[9999] flex items-center justify-center p-4"
                @click.self="showModalConfirmation = false"
            >
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]"></div>
                <div class="relative w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Confirmer l'enregistrement</h3>
                            <p class="text-sm text-slate-500">Vérifiez les informations avant validation.</p>
                        </div>
                        <button @click="showModalConfirmation = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <div class="max-h-[65vh] space-y-4 overflow-y-auto p-6">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="rounded-xl bg-slate-50 p-4">
                                <p class="text-xs font-medium tracking-wider text-slate-400 uppercase">Client</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">{{ libelleClient }}</p>
                                <p class="mt-2 text-xs text-slate-500">
                                    Agence : <span class="text-slate-700">{{ libelleAgence }}</span>
                                </p>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-4">
                                <p class="text-xs font-medium tracking-wider text-slate-400 uppercase">Facture</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">{{ form.numero_facture || 'Non spécifié' }}</p>
                                <p class="mt-2 text-xs text-slate-500">
                                    Échéance : <span class="text-slate-700">{{ formatterDate(form.date_echeance) }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-4">
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <p class="text-xs text-slate-500">Montant initial</p>
                                    <p class="text-base font-semibold text-slate-900">
                                        {{ formatterMontant(form.montant_initial) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Acompte</p>
                                    <p class="text-base font-semibold text-slate-900">
                                        {{ formatterMontant(form.acompte_initial) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Reste</p>
                                    <p class="text-base font-semibold text-indigo-600">
                                        {{ formatterMontant(form.montant_restant) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="text-sm text-slate-600">
                            <p><span class="text-slate-400">Vendeur :</span> {{ libelleVendeur }}</p>
                            <p><span class="text-slate-400">Commercial :</span> {{ libelleCommercial }}</p>
                            <p><span class="text-slate-400">Mode de paiement :</span> {{ libelleModePaiement }}</p>
                            <p><span class="text-slate-400">Statut :</span> {{ libelleStatut }}</p>
                            <p v-if="form.commentaires_suivi" class="mt-2 rounded-lg bg-slate-50 p-3 text-slate-700">{{ form.commentaires_suivi }}</p>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end">
                        <button
                            @click="showModalConfirmation = false"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Annuler
                        </button>
                        <button
                            @click="confirmerEnregistrement"
                            :disabled="enregistrementEnCours"
                            class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
                        >
                            {{ enregistrementEnCours ? 'Enregistrement...' : 'Confirmer et enregistrer' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import PaginationSimple from '@/components/ui/PaginationSimple.vue';
import { Skeleton } from '@/components/ui/skeleton';
import axiosInstance from '@/lib/axios';
import { trimDecimalZeros } from '@/lib/numberDisplay';
import { router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

// État réactif
const form = ref({
    client_id: '',
    client_uuid: null,
    agence_id: '',
    agence_uuid: null,
    vendeur_id: '',
    vendeur_uuid: null,
    commercial_id: '',
    commercial_uuid: null,
    mode_paiement_id: '',
    mode_paiement_uuid: null,
    numero_facture: '',
    code_facture: '',
    date_facture: new Date().toISOString().split('T')[0],
    date_echeance: '',
    montant_initial: 0,
    acompte_initial: 0,
    montant_restant: 0,
    statut_suivi: 'actif',
    date_dernier_paiement: '',
    commentaires_suivi: '',
    caisse_id: '',
    caisse_uuid: null,
});

const clients = ref<any[]>([]);
const agences = ref<any[]>([]);
const vendeurs = ref<any[]>([]);
const commerciaux = ref<any[]>([]);
const modesPaiement = ref<any[]>([]);
const errors = ref<any>({});
const enregistrementEnCours = ref(false);
const rechercheClient = ref('');
const clientSuggestions = ref<any[]>([]);
const showClientSuggestions = ref(false);
const clientSelectionne = ref<any>(null);
const showModalConfirmation = ref(false);

// Liste des créances manuelles
const creancesListe = ref<any[]>([]);
const paginationListe = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: null as number | null,
    to: null as number | null,
});
const filtresListe = ref({
    nom_client: '',
    code_facture: '',
    statut: '',
    agence_id: '',
    agence_uuid: null,
    caisse_id: '',
    caisse_uuid: null,
    montant_min: '' as number | '',
    montant_max: '' as number | '',
    date_creation_debut: '',
    date_creation_fin: '',
});
const caisses = ref<any[]>([]);
const afficherToutesCreances = ref(false);
const loadingListe = ref(false);
const periodeAffichee = ref<{ debut: string | null; fin: string | null }>({ debut: null, fin: null });
const showSuggestionsNomClient = ref(false);
const showSuggestionsCodeFacture = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;
const DEBOUNCE_MS = 400;

// Suggestions dynamiques pour les filtres (propositions)
const suggestionsNomClientFiltre = computed(() => {
    const terme = (filtresListe.value.nom_client || '').trim().toLowerCase();
    if (!terme) return clients.value.slice(0, 15);
    return clients.value
        .filter((c: any) => (c.nom && c.nom.toLowerCase().includes(terme)) || (c.code && c.code.toLowerCase().includes(terme)))
        .slice(0, 15);
});

const suggestionsCodeFactureFiltre = computed(() => {
    const terme = (filtresListe.value.code_facture || '').trim().toLowerCase();
    const codes = new Set<string>();
    creancesListe.value.forEach((c: any) => {
        const code = c.facture?.code_facture;
        if (code && typeof code === 'string') codes.add(code);
    });
    const list = Array.from(codes).sort();
    if (!terme) return list.slice(0, 15);
    return list.filter((code) => code.toLowerCase().includes(terme)).slice(0, 15);
});

function selectionnerNomClientFiltre(client: any) {
    filtresListe.value.nom_client = client.nom || '';
    showSuggestionsNomClient.value = false;
    appliquerFiltresDynamique();
}

function selectionnerCodeFactureFiltre(code: string) {
    filtresListe.value.code_facture = code;
    showSuggestionsCodeFacture.value = false;
    appliquerFiltresDynamique();
}

function masquerSuggestionsNomClientFiltre() {
    setTimeout(() => {
        showSuggestionsNomClient.value = false;
    }, 200);
}

function masquerSuggestionsCodeFactureFiltre() {
    setTimeout(() => {
        showSuggestionsCodeFacture.value = false;
    }, 200);
}

function appliquerFiltresDynamique() {
    chargerListeCreances(1);
}

function appliquerFiltresDynamiqueDebounce() {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        debounceTimer = null;
        chargerListeCreances(1);
    }, DEBOUNCE_MS);
}

// Calculs
const calculerMontantRestant = () => {
    const montantInitial = form.value.montant_initial || 0;
    const acompte = form.value.acompte_initial || 0;
    form.value.montant_restant = Math.max(0, montantInitial - acompte);
};

// Chargement des données
const chargerClients = async () => {
    try {
        const response = await axiosInstance.get('/clients');
        if (Array.isArray(response.data)) {
            clients.value = response.data;
        } else if (response.data?.data) {
            clients.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des clients:', error);
    }
};

const chargerAgences = async () => {
    try {
        const response = await axiosInstance.get('/api/agences');
        if (Array.isArray(response.data)) {
            agences.value = response.data;
        } else if (response.data?.data) {
            agences.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
    }
};

const chargerVendeurs = async () => {
    try {
        const response = await axiosInstance.get('/vendeurs', { params: { all: true } });
        if (Array.isArray(response.data)) {
            vendeurs.value = response.data;
        } else if (response.data?.data) {
            vendeurs.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des vendeurs:', error);
    }
};

const chargerCommerciaux = async () => {
    try {
        const response = await axiosInstance.get('/commerciaux', { params: { all: true } });
        if (Array.isArray(response.data)) {
            commerciaux.value = response.data;
        } else if (response.data?.data) {
            commerciaux.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des commerciaux:', error);
    }
};

const chargerModesPaiement = async () => {
    try {
        const response = await axiosInstance.get('/mode-paiements');
        if (Array.isArray(response.data)) {
            modesPaiement.value = response.data;
        } else if (response.data?.data) {
            modesPaiement.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des modes de paiement:', error);
    }
};

const chargerCaisses = async () => {
    try {
        const response = await axiosInstance.get('/api/caisses/actives');
        if (Array.isArray(response.data)) {
            caisses.value = response.data;
        } else if (response.data?.data) {
            caisses.value = response.data.data;
        } else {
            caisses.value = [];
        }
    } catch (error) {
        console.error('Erreur lors du chargement des caisses:', error);
        caisses.value = [];
    }
};

const rechercherClients = () => {
    const terme = rechercheClient.value;

    // Si le champ est vidé, réinitialiser la sélection
    if (!terme || terme.length === 0) {
        // Vérifier si le texte correspond encore au client sélectionné
        if (clientSelectionne.value) {
            const texteAttendu = clientSelectionne.value.nom
                ? `${clientSelectionne.value.code} - ${clientSelectionne.value.nom}`
                : clientSelectionne.value.code;
            if (rechercheClient.value !== texteAttendu) {
                // L'utilisateur a modifié le texte, réinitialiser la sélection
                form.value.client_id = '';
                clientSelectionne.value = null;
            }
        }
        clientSuggestions.value = clients.value.slice(0, 20);
        return;
    }

    // Filtrer dès le 1er caractère
    clientSuggestions.value = clients.value
        .filter(
            (client: any) =>
                (client.nom && client.nom.toLowerCase().includes(terme.toLowerCase())) ||
                (client.code && client.code.toLowerCase().includes(terme.toLowerCase())),
        )
        .slice(0, 20);

    // Si le texte ne correspond plus au client sélectionné, réinitialiser
    if (clientSelectionne.value) {
        const texteAttendu = clientSelectionne.value.nom
            ? `${clientSelectionne.value.code} - ${clientSelectionne.value.nom}`
            : clientSelectionne.value.code;
        if (terme !== texteAttendu && !texteAttendu.toLowerCase().includes(terme.toLowerCase())) {
            form.value.client_id = '';
            clientSelectionne.value = null;
        }
    }
};

const selectionnerClient = (client: any) => {
    clientSelectionne.value = client;
    form.value.client_id = client.id;
    rechercheClient.value = client.nom ? `${client.code} - ${client.nom}` : client.code;
    showClientSuggestions.value = false;

    // Calculer automatiquement la date d'échéance si le client a un délai
    if (client.delai_echeance && form.value.date_facture) {
        const dateFacture = new Date(form.value.date_facture);
        dateFacture.setDate(dateFacture.getDate() + client.delai_echeance);
        form.value.date_echeance = dateFacture.toISOString().split('T')[0];
    }
};

const masquerSuggestionsClient = () => {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
};

const onVendeurChange = () => {
    // Point d'extension : logique métier spécifique vendeur si nécessaire.
};

// Computed pour les libellés
const libelleClient = computed(() => {
    if (clientSelectionne.value) {
        return clientSelectionne.value.nom ? `${clientSelectionne.value.code} - ${clientSelectionne.value.nom}` : clientSelectionne.value.code;
    }
    return 'Non sélectionné';
});

const libelleAgence = computed(() => {
    if (form.value.agence_id) {
        const agence = agences.value.find((a: any) => a.id === form.value.agence_id);
        return agence ? agence.libelle : 'Non spécifiée';
    }
    return 'Non spécifiée';
});

const libelleVendeur = computed(() => {
    if (form.value.vendeur_id) {
        const vendeur = vendeurs.value.find((v: any) => v.id === form.value.vendeur_id);
        return vendeur ? `${vendeur.nom} ${vendeur.prenom || ''}`.trim() : 'Non sélectionné';
    }
    return 'Non sélectionné';
});

const libelleCommercial = computed(() => {
    if (form.value.commercial_id) {
        const commercial = commerciaux.value.find((c: any) => c.id === form.value.commercial_id);
        return commercial ? `${commercial.nom} ${commercial.prenom || ''}`.trim() : 'Non sélectionné';
    }
    return 'Non sélectionné';
});

const libelleModePaiement = computed(() => {
    if (form.value.mode_paiement_id) {
        const mode = modesPaiement.value.find((m: any) => m.id === form.value.mode_paiement_id);
        return mode ? mode.libelle : 'Non sélectionné';
    }
    return 'Non sélectionné';
});

const libelleStatut = computed(() => {
    const statuts: Record<string, string> = {
        actif: 'Actif',
        en_retard: 'En retard',
        recouvrement: 'Recouvrement',
        solde: 'Soldé',
    };
    return statuts[form.value.statut_suivi] || form.value.statut_suivi;
});

const pourcentagePaye = computed(() => {
    if (form.value.montant_initial > 0) {
        return ((form.value.montant_initial - form.value.montant_restant) / form.value.montant_initial) * 100;
    }
    return 0;
});

// Fonctions utilitaires
const formatterDate = (date: string) => {
    if (!date) return 'Non spécifiée';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { year: 'numeric', month: 'long', day: 'numeric' });
};

const formatterMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR').format(montant);
};

const formatterDateShort = (date: string | null | undefined) => {
    if (!date) return '—';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

const libellePeriodeAffichee = computed(() => {
    if (periodeAffichee.value.debut && periodeAffichee.value.fin) {
        return `Période affichée : ${formatterDateShort(periodeAffichee.value.debut)} au ${formatterDateShort(periodeAffichee.value.fin)}`;
    }
    if (!afficherToutesCreances.value) {
        return 'Période : mois courant';
    }
    return '';
});

function libelleStatutCreance(statut: string): string {
    const lib: Record<string, string> = {
        actif: 'Actif',
        en_retard: 'En retard',
        recouvrement: 'Recouvrement',
        solde: 'Soldé',
    };
    return lib[statut] ?? statut;
}

function statutCreanceClass(statut: string): string {
    const classes: Record<string, string> = {
        actif: 'bg-green-100 text-green-800',
        en_retard: 'bg-yellow-100 text-yellow-800',
        recouvrement: 'bg-red-100 text-red-800',
        solde: 'bg-gray-100 text-gray-800',
    };
    return classes[statut] ?? 'bg-gray-100 text-gray-800';
}

const chargerListeCreances = async (page: number = 1) => {
    loadingListe.value = true;
    try {
        const params: Record<string, string | number> = {
            page,
            per_page: 10,
            inclure_soldees: 1,
        };
        // Quand la case n'est pas cochée : mois courant côté serveur (paramètre mois_courant)
        if (!afficherToutesCreances.value) {
            params.mois_courant = 1;
        } else {
            if (filtresListe.value.date_creation_debut) params.date_creation_debut = filtresListe.value.date_creation_debut;
            if (filtresListe.value.date_creation_fin) params.date_creation_fin = filtresListe.value.date_creation_fin;
        }
        if (filtresListe.value.nom_client?.trim()) params.nom_client = filtresListe.value.nom_client.trim();
        if (filtresListe.value.code_facture?.trim()) params.code_facture = filtresListe.value.code_facture.trim();
        if (filtresListe.value.statut) params.statut = filtresListe.value.statut;
        if (filtresListe.value.agence_id) params.agence_id = filtresListe.value.agence_id;
        if (filtresListe.value.caisse_id) params.caisse_id = filtresListe.value.caisse_id;
        if (filtresListe.value.montant_min !== '' && filtresListe.value.montant_min != null)
            params.montant_min = Number(filtresListe.value.montant_min);
        if (filtresListe.value.montant_max !== '' && filtresListe.value.montant_max != null)
            params.montant_max = Number(filtresListe.value.montant_max);

        const response = await axiosInstance.get('/api/suivi-creances', { params });
        if (response.data.success) {
            creancesListe.value = response.data.data ?? [];
            const p = response.data.pagination ?? {};
            paginationListe.value = {
                current_page: p.current_page ?? 1,
                last_page: p.last_page ?? 1,
                per_page: p.per_page ?? 10,
                total: p.total ?? 0,
                from: p.from ?? ((p.current_page ?? 1) - 1) * (p.per_page ?? 10) + (creancesListe.value.length ? 1 : 0),
                to: p.to ?? ((p.current_page ?? 1) - 1) * (p.per_page ?? 10) + creancesListe.value.length,
            };
            if (response.data.periode_debut != null || response.data.periode_fin != null) {
                periodeAffichee.value = {
                    debut: response.data.periode_debut ?? null,
                    fin: response.data.periode_fin ?? null,
                };
            } else {
                periodeAffichee.value = { debut: null, fin: null };
            }
        }
    } catch (err) {
        console.error('Erreur chargement liste créances:', err);
        creancesListe.value = [];
        periodeAffichee.value = { debut: null, fin: null };
    } finally {
        loadingListe.value = false;
    }
};

const reinitialiserFiltresListe = () => {
    filtresListe.value = {
        nom_client: '',
        code_facture: '',
        statut: '',
        agence_id: '',
        agence_uuid: null,
        caisse_id: '',
        caisse_uuid: null,
        montant_min: '',
        montant_max: '',
        date_creation_debut: '',
        date_creation_fin: '',
    };
    afficherToutesCreances.value = false;
    periodeAffichee.value = { debut: null, fin: null };
    chargerListeCreances(1);
};

// Validation et affichage du modal
const enregistrerCreance = () => {
    errors.value = {};

    // Validation : vérifier que tous les champs requis sont remplis
    if (!form.value.client_id) {
        errors.value.client_id = 'Veuillez sélectionner un client';
        if (window.$toast) {
            window.$toast.error('Veuillez sélectionner un client');
        }
        return;
    }

    if (!form.value.vendeur_id) {
        errors.value.vendeur_id = 'Veuillez sélectionner un vendeur';
        if (window.$toast) {
            window.$toast.error('Veuillez sélectionner un vendeur');
        }
        return;
    }

    if (!form.value.mode_paiement_id) {
        errors.value.mode_paiement_id = 'Veuillez sélectionner un mode de paiement';
        if (window.$toast) {
            window.$toast.error('Veuillez sélectionner un mode de paiement');
        }
        return;
    }

    if ((form.value.acompte_initial || 0) > 0 && !form.value.caisse_id) {
        errors.value.caisse_id = "Veuillez sélectionner une caisse pour enregistrer l'acompte en mouvements de caisse";
        if (window.$toast) {
            window.$toast.error("Veuillez sélectionner une caisse pour l'acompte");
        }
        return;
    }

    // Afficher le modal de confirmation
    showModalConfirmation.value = true;
};

// Confirmation et enregistrement réel
const confirmerEnregistrement = async () => {
    enregistrementEnCours.value = true;
    showModalConfirmation.value = false;

    try {
        const payload = {
            ...form.value,
            agence_id: form.value.agence_id || null,
            agence_uuid: form.value.agence_uuid || null,
            commercial_id: form.value.commercial_id || null,
            commercial_uuid: form.value.commercial_uuid || null,
            code_facture: form.value.code_facture || null,
            numero_facture: form.value.numero_facture || null,
            date_dernier_paiement: form.value.date_dernier_paiement || null,
            commentaires_suivi: form.value.commentaires_suivi || null,
            caisse_id: (form.value.acompte_initial || 0) > 0 ? form.value.caisse_id || null : null,
            caisse_uuid: (form.value.acompte_initial || 0) > 0 ? form.value.caisse_uuid || null : null,
        };

        const response = await axiosInstance.post('/api/suivi-creances', payload);

        if (response.data.success) {
            if (window.$toast) {
                window.$toast.success('✅ Créance enregistrée avec succès ! Vous pouvez maintenant saisir une nouvelle créance.', 10000);
            }

            // Réinitialiser le formulaire pour permettre une nouvelle saisie
            form.value = {
                client_id: '',
                client_uuid: null,
                agence_id: '',
                agence_uuid: null,
                vendeur_id: '',
                vendeur_uuid: null,
                commercial_id: '',
                commercial_uuid: null,
                mode_paiement_id: '',
                mode_paiement_uuid: null,
                numero_facture: '',
                code_facture: '',
                date_facture: new Date().toISOString().split('T')[0],
                date_echeance: '',
                montant_initial: 0,
                acompte_initial: 0,
                montant_restant: 0,
                statut_suivi: 'actif',
                date_dernier_paiement: '',
                commentaires_suivi: '',
                caisse_id: '',
                caisse_uuid: null,
            };

            // Réinitialiser les autres états
            rechercheClient.value = '';
            clientSelectionne.value = null;
            errors.value = {};
            chargerListeCreances(1);
        } else {
            if (response.data.errors) {
                errors.value = response.data.errors;
            }
            if (window.$toast) {
                window.$toast.error(response.data.message || "Erreur lors de l'enregistrement");
            }
        }
    } catch (error: any) {
        console.error("Erreur lors de l'enregistrement:", error);

        const status = error.response?.status;
        if (error.response?.data?.errors) {
            errors.value = error.response.data.errors;
        }

        let message = error.response?.data?.message as string | undefined;

        if (!message) {
            if (status === 419) {
                message = 'Session expirée ou jeton CSRF invalide. Veuillez recharger la page puis réessayer.';
            } else if (status === 422) {
                message = 'Erreur de validation du formulaire. Vérifiez les champs obligatoires.';
            }
        }

        if (!message && error.response?.data?.errors) {
            const allErrors = Object.values(error.response.data.errors) as any[];
            const firstFieldErrors = Array.isArray(allErrors[0]) ? allErrors[0] : null;
            if (firstFieldErrors && firstFieldErrors.length > 0 && typeof firstFieldErrors[0] === 'string') {
                message = firstFieldErrors[0];
            }
        }

        if (window.$toast) {
            window.$toast.error(message || "Erreur lors de l'enregistrement de la créance");
        }
    } finally {
        enregistrementEnCours.value = false;
    }
};

const retourListe = () => {
    // Utiliser Inertia router pour naviguer vers la gestion des créances
    router.get('/gestion-creances');
};

onMounted(() => {
    chargerClients();
    chargerAgences();
    chargerVendeurs();
    chargerCommerciaux();
    chargerModesPaiement();
    chargerCaisses();
    chargerListeCreances();
});
</script>

<style scoped>
.field-label {
    display: block;
    margin-bottom: 0.375rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: rgb(51 65 85);
}
.field-label-sm {
    display: block;
    margin-bottom: 0.25rem;
    font-size: 0.75rem;
    font-weight: 500;
    color: rgb(100 116 139);
}
.field-input {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid rgb(226 232 240);
    background: rgb(255 255 255);
    padding: 0.625rem 0.875rem;
    font-size: 0.875rem;
    line-height: 1.25rem;
    color: rgb(15 23 42);
    transition:
        border-color 0.15s,
        box-shadow 0.15s,
        background-color 0.15s;
}
.field-input::placeholder {
    color: rgb(148 163 184);
}
.field-input:focus {
    outline: none;
    border-color: rgb(165 180 252);
    box-shadow: 0 0 0 4px rgb(99 102 241 / 0.12);
}
.field-input-sm {
    width: 100%;
    border-radius: 0.625rem;
    border: 1px solid rgb(226 232 240);
    background: rgb(255 255 255);
    padding: 0.5rem 0.75rem;
    font-size: 0.8125rem;
    color: rgb(15 23 42);
    transition:
        border-color 0.15s,
        box-shadow 0.15s;
}
.field-input-sm:focus {
    outline: none;
    border-color: rgb(165 180 252);
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.1);
}
.field-error {
    margin-top: 0.375rem;
    font-size: 0.75rem;
    color: rgb(225 29 72);
}
</style>
