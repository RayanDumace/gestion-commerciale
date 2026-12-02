<template>
    <aside class="fixed inset-0 z-[65] flex items-center justify-end bg-slate-950/40 p-2 backdrop-blur-sm sm:p-4" @click.self="$emit('close')">
        <div class="flex h-full max-h-[calc(100vh-1rem)] w-full max-w-3xl flex-col overflow-hidden rounded-3xl bg-slate-50 shadow-2xl ring-1 ring-slate-900/10">
            <header class="relative overflow-hidden bg-gradient-to-r from-slate-950 via-emerald-950 to-teal-950 px-5 py-5 text-white">
                <div class="pointer-events-none absolute -top-20 right-16 h-48 w-48 rounded-full bg-emerald-400/20 blur-3xl"></div>
                <div class="relative flex items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-emerald-200 ring-1 ring-white/15 backdrop-blur">
                            <ListTodo class="h-6 w-6" />
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-lg bg-white/10 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-200 ring-1 ring-white/10">
                                    {{ tache.code }}
                                </span>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide" :class="statutBadgeClass(tache.statut)">
                                    {{ libelleStatut(tache.statut) }}
                                </span>
                            </div>
                            <h2 class="mt-2 text-lg font-black tracking-tight text-white">{{ tache.libelle }}</h2>
                            <div class="mt-1 flex flex-wrap items-center gap-3 text-[11px] font-semibold text-emerald-100/70">
                                <span class="inline-flex items-center gap-1">
                                    <Flag class="h-3 w-3" />
                                    Priorité {{ tache.priorite }}
                                </span>
                                <span v-if="tache.date_debut_prevue || tache.date_fin_prevue" class="inline-flex items-center gap-1">
                                    <CalendarDays class="h-3 w-3" />
                                    {{ formatDate(tache.date_debut_prevue) }} → {{ formatDate(tache.date_fin_prevue) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl bg-white/10 p-2 text-white/70 ring-1 ring-white/10 transition hover:bg-white/20 hover:text-white"
                        aria-label="Fermer"
                        @click="$emit('close')"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </header>

            <div class="flex-1 space-y-4 overflow-y-auto p-4 sm:p-5">
                <section v-if="peutAgir" class="rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-teal-50/60 p-4 shadow-sm">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                            <Play class="h-4 w-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-emerald-950">Actions d’exécution</h3>
                            <p class="text-[11px] font-semibold text-emerald-700">Faites avancer la tâche dans son cycle de vie.</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-if="tache.statut === 'a_faire'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-black text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-700 disabled:opacity-50"
                            :disabled="enCours"
                            @click="executer('demarrer')"
                        >
                            <Play class="h-3.5 w-3.5" />
                            Démarrer la tâche (BS)
                        </button>
                        <button
                            v-if="tache.statut === 'en_cours'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-white px-3.5 py-2 text-xs font-black text-amber-700 transition hover:bg-amber-50 disabled:opacity-50"
                            :disabled="enCours"
                            @click="executer('en_attente_cloture')"
                        >
                            <PauseCircle class="h-3.5 w-3.5" />
                            Passer en attente de clôture
                        </button>
                        <button
                            v-if="tache.statut === 'en_cours' || tache.statut === 'en_attente_cloture'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-black text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-sky-700 disabled:opacity-50"
                            :disabled="enCours"
                            @click="formRapport.ouvert = !formRapport.ouvert"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            Clôturer la tâche
                        </button>
                        <button
                            v-if="tache.statut === 'en_attente_cloture'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-3.5 py-2 text-xs font-black text-emerald-700 transition hover:bg-emerald-50 disabled:opacity-50"
                            :disabled="enCours"
                            @click="executer('en_cours')"
                        >
                            <RotateCcw class="h-3.5 w-3.5" />
                            Reprendre
                        </button>
                    </div>

                    <div v-if="formRapport.ouvert" class="mt-4 space-y-3 rounded-2xl border border-sky-200 bg-white p-3.5">
                        <div class="flex items-center gap-2 text-sky-800">
                            <ClipboardCheck class="h-4 w-4" />
                            <p class="text-xs font-black">Rapport de clôture</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="rapport-travaux">
                                Travaux réalisés <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                id="rapport-travaux"
                                v-model="formRapport.travaux_realises"
                                rows="3"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                placeholder="Décrivez les travaux réalisés (10 caractères minimum)"
                            ></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="rapport-observations">
                                Observations
                            </label>
                            <textarea
                                id="rapport-observations"
                                v-model="formRapport.observations"
                                rows="2"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            ></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" class="rounded-xl px-3 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-100 hover:text-slate-700" @click="formRapport.ouvert = false">
                                Annuler
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-black text-white shadow-sm transition hover:bg-sky-700 disabled:opacity-50"
                                :disabled="enCours"
                                @click="cloturer"
                            >
                                <Save class="h-3.5 w-3.5" />
                                Enregistrer et clôturer
                            </button>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                            <Pencil class="h-4 w-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Informations</h3>
                            <p class="text-[11px] font-semibold text-slate-400">Libellé, priorités et échéances de la tâche.</p>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase sm:col-span-2">
                            Libellé
                            <input
                                v-model="formInfo.libelle"
                                type="text"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                        </label>
                        <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase sm:col-span-2">
                            Description
                            <textarea
                                v-model="formInfo.description"
                                rows="2"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            ></textarea>
                        </label>
                        <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase">
                            Début prévu
                            <input
                                v-model="formInfo.date_debut_prevue"
                                type="datetime-local"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                        </label>
                        <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase">
                            Fin prévue
                            <input
                                v-model="formInfo.date_fin_prevue"
                                type="datetime-local"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                        </label>
                        <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase">
                            Durée estimée (minutes)
                            <input
                                v-model.number="formInfo.duree_estimee_minutes"
                                type="number"
                                min="0"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                        </label>
                        <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase">
                            Priorité
                            <select
                                v-model="formInfo.priorite"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            >
                                <option value="faible">Faible</option>
                                <option value="normale">Normale</option>
                                <option value="haute">Haute</option>
                                <option value="urgente">Urgente</option>
                            </select>
                        </label>
                    </div>

                    <div class="mt-3 flex justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-black text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 disabled:opacity-50"
                            :disabled="enCours"
                            @click="enregistrerInformations"
                        >
                            <Save class="h-3.5 w-3.5" />
                            Enregistrer
                        </button>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                            <Users class="h-4 w-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Affectation</h3>
                            <p class="text-[11px] font-semibold text-slate-400">Un responsable et plusieurs exécutants.</p>
                        </div>
                    </div>

                    <div class="mt-3 grid max-h-52 gap-2 overflow-y-auto rounded-2xl border border-slate-100 bg-slate-50/70 p-2.5 sm:grid-cols-2">
                        <label
                            v-for="utilisateur in utilisateurs"
                            :key="String(utilisateur.id ?? utilisateur.uuid)"
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-2.5 py-2 text-xs font-semibold transition"
                            :class="
                                formAffectation.utilisateurs.includes(Number(utilisateur.id))
                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-800'
                                    : 'border-transparent bg-white text-slate-600 hover:border-slate-200'
                            "
                        >
                            <input
                                v-model="formAffectation.utilisateurs"
                                type="checkbox"
                                :value="Number(utilisateur.id)"
                                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-200 text-[9px] font-black text-slate-600">
                                {{ initiales(String(utilisateur.name ?? utilisateur.nom ?? '?')) }}
                            </span>
                            <span class="truncate">{{ utilisateur.name ?? utilisateur.nom ?? 'Utilisateur' }}</span>
                        </label>
                        <p v-if="utilisateurs.length === 0" class="col-span-full px-2 py-3 text-center text-[11px] font-semibold text-slate-400">
                            Aucun utilisateur disponible.
                        </p>
                    </div>

                    <label class="mt-3 block text-[10px] font-black tracking-wider text-slate-500 uppercase">
                        Responsable
                        <select
                            v-model="formAffectation.responsable_id"
                            class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            <option value="0">Premier utilisateur sélectionné</option>
                            <option v-for="utilisateur in utilisateursSelectionnes" :key="String(utilisateur.id)" :value="Number(utilisateur.id)">
                                {{ utilisateur.name ?? utilisateur.nom }}
                            </option>
                        </select>
                    </label>

                    <div class="mt-3 flex justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-black text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 disabled:opacity-50"
                            :disabled="enCours"
                            @click="enregistrerAffectation"
                        >
                            <UserCheck class="h-3.5 w-3.5" />
                            Enregistrer l’affectation
                        </button>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                                <Package class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Articles nécessaires</h3>
                                <p class="text-[11px] font-semibold text-slate-400">Un bon de sortie est généré au démarrage.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-xl border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-100"
                            @click="ajouterLigneArticle"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            Ligne
                        </button>
                    </div>

                    <div class="mt-3 space-y-2.5">
                        <div v-for="(ligne, index) in formArticles" :key="index" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
                            <div class="grid gap-2 sm:grid-cols-[1fr_120px]">
                                <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase">
                                    Article
                                    <select
                                        v-model="ligne.article_id"
                                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                    >
                                        <option :value="0">Choisir un article</option>
                                        <option v-for="article in articles" :key="String(article.id ?? article.uuid)" :value="Number(article.id)">
                                            {{ article.nom ?? article.libelle ?? article.code }}
                                        </option>
                                    </select>
                                </label>
                                <label class="text-[10px] font-black tracking-wider text-slate-500 uppercase">
                                    Quantité
                                    <input
                                        v-model.number="ligne.quantite_prevue"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                    />
                                </label>
                            </div>

                            <label class="mt-2 flex cursor-pointer items-start gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-[11px] font-semibold text-slate-600">
                                <input
                                    v-model="ligne.retourner_en_fin"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                <span>L’article après sortie en stock retourne à la fin de la tâche</span>
                            </label>

                            <div class="mt-2 grid gap-2 sm:grid-cols-[1fr_auto]">
                                <input
                                    v-model="ligne.notes"
                                    type="text"
                                    placeholder="Notes (facultatif)"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                />
                                <button type="button" class="inline-flex items-center justify-center gap-1 rounded-xl px-2.5 py-1.5 text-[11px] font-bold text-rose-600 transition hover:bg-rose-50" @click="formArticles.splice(index, 1)">
                                    <Trash2 class="h-3.5 w-3.5" />
                                    Retirer
                                </button>
                            </div>

                            <div class="mt-2 flex items-center justify-between text-[10px] font-semibold text-slate-400">
                                <span v-if="ligne.quantite_consommee !== undefined">Consommé : {{ ligne.quantite_consommee }}</span>
                                <span v-else>Affectation en attente</span>
                                <span v-if="ligne.retourner_en_fin" class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">Retour en fin de tâche</span>
                            </div>
                        </div>
                        <p v-if="formArticles.length === 0" class="rounded-2xl border border-dashed border-slate-300 px-3 py-6 text-center text-[11px] font-semibold text-slate-400">
                            Aucun article attribué à cette tâche.
                        </p>
                    </div>

                    <div class="mt-3 flex justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-black text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 disabled:opacity-50"
                            :disabled="enCours || formArticles.length === 0"
                            @click="enregistrerArticles"
                        >
                            <PackageCheck class="h-3.5 w-3.5" />
                            Enregistrer les articles
                        </button>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                            <FileText class="h-4 w-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Bons de stock liés</h3>
                            <p class="text-[11px] font-semibold text-slate-400">Traçabilité des sorties et retours de stock.</p>
                        </div>
                    </div>

                    <div v-if="documents" class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                            <p class="mb-2 inline-flex items-center gap-1.5 text-[10px] font-black tracking-wider text-slate-500 uppercase">
                                <ArrowUpFromLine class="h-3.5 w-3.5" />
                                Bon(s) de sortie
                            </p>
                            <div v-for="sortie in documents.bon_sortie ?? []" :key="String(sortie.uuid ?? sortie.id)" class="mt-1 rounded-lg bg-white px-2.5 py-2 ring-1 ring-slate-100">
                                <p class="font-mono text-[11px] font-bold text-slate-800">{{ sortie.numero }}</p>
                                <p class="text-[10px] font-semibold text-slate-400">{{ sortie.statut }} · {{ sortie.date_sortie }}</p>
                            </div>
                            <p v-if="(documents.bon_sortie ?? []).length === 0" class="text-[11px] font-semibold text-slate-400">Aucun BS généré.</p>
                        </div>
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                            <p class="mb-2 inline-flex items-center gap-1.5 text-[10px] font-black tracking-wider text-slate-500 uppercase">
                                <ArrowDownToLine class="h-3.5 w-3.5" />
                                Bon(s) d’entrée / retour
                            </p>
                            <div v-for="entree in documents.bons_entree ?? []" :key="String(entree.uuid ?? entree.id)" class="mt-1 rounded-lg bg-white px-2.5 py-2 ring-1 ring-slate-100">
                                <p class="font-mono text-[11px] font-bold text-slate-800">{{ entree.numero }}</p>
                                <p class="text-[10px] font-semibold text-slate-400">{{ entree.statut }} · {{ entree.date_entree }}</p>
                            </div>
                            <p v-if="(documents.bons_entree ?? []).length === 0" class="text-[11px] font-semibold text-slate-400">Aucun BE généré.</p>
                        </div>
                    </div>
                    <p v-else class="mt-3 text-[11px] font-semibold text-slate-400">Chargement des documents…</p>
                </section>

                <section v-if="tache.rapport" class="rounded-2xl border border-sky-200 bg-gradient-to-r from-sky-50 to-indigo-50/50 p-4 shadow-sm">
                    <div class="flex items-center gap-2 text-sky-900">
                        <ClipboardCheck class="h-4 w-4" />
                        <h3 class="text-sm font-black">Rapport de clôture — {{ tache.rapport.code }}</h3>
                    </div>
                    <p class="mt-1 text-[11px] font-semibold text-sky-700">Clôturé le {{ tache.rapport.date_cloture }}</p>
                </section>
            </div>

            <footer class="flex items-center justify-between gap-3 border-t border-slate-200 bg-white px-5 py-3">
                <p class="text-[11px] font-semibold text-slate-400">Les modifications sont enregistrées section par section.</p>
                <button
                    type="button"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-black text-white transition hover:bg-slate-800"
                    @click="$emit('close')"
                >
                    Fermer
                </button>
            </footer>
        </div>

        <ConfirmModal
            v-if="confirmation"
            :title="confirmation.title"
            :message="confirmation.message"
            :confirm-label="confirmation.confirmLabel"
            :danger="confirmation.danger"
            @cancel="confirmation = null"
            @confirm="confirmerAction"
        />
    </aside>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import ConfirmModal from './ConfirmModal.vue';
import { useProjets } from '@/composables/useProjets';
import type { ArticleTache, TacheProjetData } from '@/types/projets';
import {
    ArrowDownToLine,
    ArrowUpFromLine,
    CalendarDays,
    CheckCircle2,
    ClipboardCheck,
    FileText,
    Flag,
    ListTodo,
    Package,
    PackageCheck,
    PauseCircle,
    Pencil,
    Play,
    Plus,
    RotateCcw,
    Save,
    Trash2,
    UserCheck,
    Users,
    X,
} from 'lucide-vue-next';

const props = defineProps<{
    tache: TacheProjetData;
    projetUuid: string;
    utilisateurs: Array<Record<string, unknown>>;
    articles: Array<Record<string, unknown>>;
}>();

const emit = defineEmits<{
    close: [];
    updated: [];
}>();

function toDatetimeLocal(value?: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        const match = value.match(/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2}))?/);
        if (!match) {
            return '';
        }

        return `${match[1]}T${match[2] ?? '00:00'}`;
    }

    const pad = (n: number) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function formatDate(value?: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return value;
    }

    const pad = (n: number) => String(n).padStart(2, '0');
    const base = `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`;
    const hasTime = value.includes('T') || value.includes(' ');
    const hours = date.getHours();
    const minutes = date.getMinutes();

    return !hasTime || (hours === 0 && minutes === 0) ? base : `${base} ${pad(hours)}:${pad(minutes)}`;
}
function toDatetimeLocalValue(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function ajouterMinutes(dateLocal: string, minutes: number): string {
    if (!dateLocal) {
        return '';
    }

    const date = new Date(dateLocal);
    if (Number.isNaN(date.getTime())) {
        return '';
    }

    date.setMinutes(date.getMinutes() + minutes);
    return toDatetimeLocalValue(date);
}

function diffMinutes(debut: string, fin: string): number | null {
    if (!debut || !fin) {
        return null;
    }

    const d1 = new Date(debut);
    const d2 = new Date(fin);
    if (Number.isNaN(d1.getTime()) || Number.isNaN(d2.getTime())) {
        return null;
    }

    return Math.round((d2.getTime() - d1.getTime()) / 60000);
}

const api = useProjets();
const enCours = ref(false);
const confirmation = ref<{ title: string; message: string; confirmLabel?: string; danger?: boolean; run: () => Promise<void> } | null>(null);
const documents = ref<{ bon_sortie?: Array<Record<string, unknown>>; bons_entree?: Array<Record<string, unknown>> } | null>(null);
const formInfo = reactive({
    libelle: props.tache.libelle,
    description: props.tache.description ?? '',
    date_debut_prevue: toDatetimeLocal(props.tache.date_debut_prevue),
    date_fin_prevue: toDatetimeLocal(props.tache.date_fin_prevue),
    duree_estimee_minutes: props.tache.duree_estimee_minutes ?? 0,
    priorite: props.tache.priorite ?? 'normale',
});
const formAffectation = reactive({
    utilisateurs: [] as number[],
    responsable_id: 0,
});
const formArticles = reactive<Array<Record<string, unknown>>>([]);
const formRapport = reactive({ ouvert: false, travaux_realises: '', observations: '' });
let recalculAuto = false;

watch([() => formInfo.date_debut_prevue, () => formInfo.duree_estimee_minutes], ([debut, duree]) => {
    if (recalculAuto) {
        return;
    }

    if (!debut || duree === null || duree === undefined || Number.isNaN(Number(duree))) {
        return;
    }

    const fin = ajouterMinutes(debut, Math.max(0, Number(duree) || 0));
    if (!fin) {
        return;
    }

    recalculAuto = true;
    formInfo.date_fin_prevue = fin;
    recalculAuto = false;
});

watch(() => formInfo.date_fin_prevue, (fin) => {
    if (recalculAuto) {
        return;
    }

    const minutes = diffMinutes(formInfo.date_debut_prevue, fin);
    if (minutes === null || minutes < 0) {
        return;
    }

    recalculAuto = true;
    formInfo.duree_estimee_minutes = minutes;
    recalculAuto = false;
});

const peutAgir = computed(() => props.tache.statut !== 'terminee' && props.tache.statut !== 'annulee');

const utilisateursSelectionnes = computed(() =>
    props.utilisateurs.filter((utilisateur) => formAffectation.utilisateurs.includes(Number(utilisateur.id)))
);

function libelleStatut(statut: string): string {
    return {
        a_faire: 'À faire',
        en_cours: 'En cours',
        en_attente_cloture: 'À clôturer',
        terminee: 'Terminée',
        annulee: 'Annulée',
    }[statut] ?? statut;
}

function statutBadgeClass(statut: string): string {
    return {
        a_faire: 'bg-white/10 text-white',
        en_cours: 'bg-emerald-400/20 text-emerald-100',
        en_attente_cloture: 'bg-amber-400/20 text-amber-100',
        terminee: 'bg-sky-400/20 text-sky-100',
        annulee: 'bg-rose-400/20 text-rose-100',
    }[statut] ?? 'bg-white/10 text-white';
}

function initiales(nom: string): string {
    if (!nom) {
        return '?';
    }

    return nom
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((partie) => partie.charAt(0).toUpperCase())
        .join('');
}

interface ApiError {
    response?: { data?: { message?: string; errors?: Record<string, string[]> } };
}

function messageErreur(error: unknown): string {
    const donnees = (error as ApiError)?.response?.data;
    if (donnees?.errors) {
        return Object.values(donnees.errors).flat().join(' ');
    }

    return donnees?.message ?? 'Une erreur est survenue.';
}

function notifierSucces(message: string): void {
    window.$toast?.success(message);
}

function notifierErreur(error: unknown): void {
    window.$toast?.error(messageErreur(error));
}

async function chargerDocuments(): Promise<void> {
    try {
        documents.value = await api.getDocuments(props.tache.uuid) as typeof documents.value;
    } catch {
        documents.value = { bon_sortie: [], bons_entree: [] };
    }
}

watch(
    () => props.tache,
    (tache) => {
        formInfo.libelle = tache.libelle;
        formInfo.description = tache.description ?? '';
        formInfo.date_debut_prevue = toDatetimeLocal(tache.date_debut_prevue);
        formInfo.date_fin_prevue = toDatetimeLocal(tache.date_fin_prevue);
        formInfo.duree_estimee_minutes = tache.duree_estimee_minutes ?? 0;
        formInfo.priorite = tache.priorite ?? 'normale';

        formAffectation.utilisateurs = (tache.utilisateurs ?? [])
            .filter((utilisateur) => utilisateur.role !== 'responsable')
            .map((utilisateur) => {
                const correspondant = props.utilisateurs.find((candidat) => String(candidat.uuid) === utilisateur.uuid || String(candidat.id) === utilisateur.uuid);
                return correspondant ? Number(correspondant.id) : 0;
            })
            .filter((identifiant) => identifiant > 0);
        const responsable = (tache.utilisateurs ?? []).find((utilisateur) => utilisateur.role === 'responsable');
        const responsableCorrespondant = responsable
            ? props.utilisateurs.find((candidat) => String(candidat.uuid) === responsable.uuid || String(candidat.id) === responsable.uuid)
            : undefined;
        formAffectation.responsable_id = responsableCorrespondant ? Number(responsableCorrespondant.id) : 0;

        formArticles.splice(
            0,
            formArticles.length,
            ...(tache.articles ?? []).map((article: ArticleTache) => ({
                article_id: article.article_id ?? article.article?.id ?? 0,
                quantite_prevue: article.quantite_prevue,
                retourner_en_fin: Boolean(article.retourner_en_fin),
                notes: article.notes ?? '',
                quantite_consommee: article.quantite_consommee,
            }))
        );

        void chargerDocuments();
    },
    { immediate: true, deep: false }
);

function ajouterLigneArticle(): void {
    formArticles.push({ article_id: 0, quantite_prevue: 1, retourner_en_fin: false, notes: '' });
}

async function enregistrerInformations(): Promise<void> {
    enCours.value = true;
    try {
        const response = await api.updateTache(props.tache.uuid, {
            libelle: formInfo.libelle,
            description: formInfo.description || null,
            date_debut_prevue: formInfo.date_debut_prevue || null,
            date_fin_prevue: formInfo.date_fin_prevue || null,
            duree_estimee_minutes: Number(formInfo.duree_estimee_minutes) || 0,
            priorite: formInfo.priorite,
        });
        notifierSucces(response.message ?? 'Tâche mise à jour.');
        emit('updated');
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

async function enregistrerAffectation(): Promise<void> {
    if (formAffectation.utilisateurs.length === 0) {
        window.$toast?.warning('Sélectionnez au moins un utilisateur.');
        return;
    }

    enCours.value = true;
    try {
        const response = await api.affecterTache(props.tache.uuid, {
            utilisateurs: formAffectation.utilisateurs,
            responsable_id: formAffectation.responsable_id || formAffectation.utilisateurs[0],
        });
        notifierSucces(response.message ?? 'Affectation enregistrée.');
        emit('updated');
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

async function enregistrerArticles(): Promise<void> {
    const lignesValides = formArticles.filter((ligne) => Number(ligne.article_id) > 0 && Number(ligne.quantite_prevue) >= 0);
    if (lignesValides.length === 0) {
        window.$toast?.warning('Ajoutez au moins un article valide.');
        return;
    }

    enCours.value = true;
    try {
        const response = await api.attribuerArticles(
            props.tache.uuid,
            lignesValides.map((ligne) => ({
                article_id: Number(ligne.article_id),
                quantite_prevue: Number(ligne.quantite_prevue),
                retourner_en_fin: Boolean(ligne.retourner_en_fin),
                notes: String(ligne.notes ?? '') || null,
            }))
        );
        notifierSucces(response.message ?? 'Articles attribués.');
        emit('updated');
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

async function executer(action: string): Promise<void> {
    const lancer = async () => {
        enCours.value = true;
        try {
            const response =
                action === 'demarrer'
                    ? await api.demarrerTache(props.tache.uuid)
                    : await api.changerStatutTache(props.tache.uuid, action);
            notifierSucces(response.message ?? 'Statut mis à jour.');
            emit('updated');
        } catch (error) {
            notifierErreur(error);
        } finally {
            enCours.value = false;
        }
    };

    if (action === 'demarrer') {
        confirmation.value = {
            title: 'Démarrer la tâche',
            message: `Confirmez le démarrage de « ${props.tache.libelle} ».`,
            confirmLabel: 'Démarrer',
            run: lancer,
        };
        return;
    }

    await lancer();
}

async function confirmerAction(): Promise<void> {
    const action = confirmation.value;
    if (!action) {
        return;
    }

    confirmation.value = null;
    await action.run();
}

async function cloturer(): Promise<void> {
    if (formRapport.travaux_realises.trim().length < 10) {
        window.$toast?.warning('Décrivez les travaux réalisés en au moins 10 caractères.');
        return;
    }

    enCours.value = true;
    try {
        const response = await api.cloturerTache(props.tache.uuid, {
            travaux_realises: formRapport.travaux_realises.trim(),
            observations: formRapport.observations.trim() || null,
        });
        notifierSucces(response.message ?? 'Tâche clôturée.');
        formRapport.ouvert = false;
        emit('updated');
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}
</script>
