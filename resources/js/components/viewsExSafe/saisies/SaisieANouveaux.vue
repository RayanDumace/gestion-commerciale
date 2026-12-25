<template>
  <div class="p-4 sm:p-6 bg-slate-50 min-h-full" @click="openMenuId=null">
    <div class="max-w-7xl mx-auto space-y-4">
      <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div>
            <p class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">Comptabilité · Saisie</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Saisie à-nouveaux / ouverture</h1>
            <p class="text-sm text-slate-500 mt-1">Saisie libre par journal (mode classique) : saisissez vos lignes puis enregistrez.</p>
          </div>
          <button class="btn-primary inline-flex items-center gap-2 self-start" @click="openNew"><span class="text-lg leading-none">+</span> Nouvelle saisie</button>
        </div>
      </div>

      <div v-if="msg" class="rounded-xl px-4 py-3 text-sm flex items-start justify-between gap-3" :class="err ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'">
        <span>{{ msg }}</span><button class="text-xs underline" @click="msg=''">Fermer</button>
      </div>

      <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 space-y-4">
          <div class="flex items-center justify-between gap-3"><h2 class="font-semibold text-slate-900">Liste des saisies</h2><button class="btn-sm" @click="charger">Actualiser</button></div>

          <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
              <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total débit</div>
              <div class="mt-2 text-xl font-bold text-slate-900">{{ fmt(totalDebitListe) }}</div>
              <div class="mt-1 text-xs text-slate-400">Selon les filtres</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
              <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total crédit</div>
              <div class="mt-2 text-xl font-bold text-slate-900">{{ fmt(totalCreditListe) }}</div>
              <div class="mt-1 text-xs text-slate-400">Selon les filtres</div>
            </div>
            <div class="rounded-2xl border p-4 shadow-sm" :class="listeEquilibree ? 'border-emerald-200 bg-emerald-50/60' : 'border-amber-200 bg-amber-50/60'">
              <div class="text-[11px] font-semibold uppercase tracking-wide" :class="listeEquilibree ? 'text-emerald-700' : 'text-amber-700'">Écart</div>
              <div class="mt-2 text-xl font-bold" :class="listeEquilibree ? 'text-emerald-800' : 'text-amber-800'">{{ fmt(Math.abs(totalDebitListe-totalCreditListe)) }}</div>
              <div class="mt-1 text-xs" :class="listeEquilibree ? 'text-emerald-700' : 'text-amber-700'">{{ listeEquilibree ? 'Équilibré' : 'Non équilibré' }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
              <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Écritures</div>
              <div class="mt-2 text-xl font-bold text-slate-900">{{ filtered.length }}</div>
              <div class="mt-1 text-xs text-slate-400">Lignes affichées</div>
            </div>
          </div>

          <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-2">
            <input v-model="filters.q" class="inp" placeholder="Rechercher (n° pièce, libellé...)" />
            <select v-model="filters.journal" class="inp"><option value="">Tous les journaux</option><option v-for="j in journaux" :key="j.uuid||j.id" :value="j.uuid">{{ j.code }} — {{ j.libelle }}</option></select>
            <select v-model="filters.mois" class="inp"><option value="">Mois (exercice en cours)</option><option v-for="m in moisExercice" :key="m.value" :value="m.value">{{ m.label }}</option></select>
            <input v-model="filters.compte_general" class="inp font-mono" placeholder="N° compte général" />
            <input v-model="filters.compte_tier" class="inp font-mono" placeholder="N° compte tiers" />
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Journal</th><th class="p-3 text-left">N° pièce</th><th class="p-3 text-left">Libellé</th><th class="p-3 text-right">Débit</th><th class="p-3 text-right">Crédit</th><th class="p-3 text-right">Actions</th></tr></thead>
            <tbody>
              <tr v-for="e in filtered" :key="e.uuid||e.id" class="border-t border-slate-100 hover:bg-slate-50/60">
                <td class="p-3 whitespace-nowrap">{{ d(e.date_ecriture) }}</td>
                <td class="p-3">{{ journalLabel(e) }}</td>
                <td class="p-3 font-mono text-xs">{{ e.numero_piece || e.piece || '-' }}</td>
                <td class="p-3">
                  <div class="font-medium text-slate-800">{{ e.libelle || '-' }}</div>
                  <div class="mt-1 flex flex-wrap gap-1.5">
                    <span v-if="ligneCount(e) > 1" class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">{{ ligneCount(e) }} lignes</span>
                    <span v-if="hasEmptyLine(e)" class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] text-amber-700">Ligne vide/incomplète</span>
                  </div>
                </td>
                <td class="p-3 text-right">{{ fmt(e.total_debit ?? sumLignes(e,'debit')) }}</td>
                <td class="p-3 text-right">{{ fmt(e.total_credit ?? sumLignes(e,'credit')) }}</td>
                <td class="p-3 text-right">
                  <button class="h-8 w-8 rounded-lg border border-slate-200 hover:bg-slate-50" @click.stop="toggleMenu(e,$event)">⋯</button>
                  <div v-if="openMenuId===rowId(e)" class="fixed z-[9999] w-40 rounded-xl border border-slate-200 bg-white shadow-lg py-1 text-left" :style="{top: menuPos.top+'px', left: menuPos.left+'px'}">
                    <button class="w-full px-3 py-2 hover:bg-slate-50 text-sm" @click="voirDetail(e)">Détail</button>
                    <button class="w-full px-3 py-2 hover:bg-slate-50 text-sm" @click="modifierEcriture(e)">Modifier</button>
                    <button class="w-full px-3 py-2 hover:bg-rose-50 text-sm text-rose-600" @click="demanderSuppression(e)">Supprimer</button>
                  </div>
                </td>
              </tr>
              <tr v-if="!loading && !filtered.length"><td colspan="7" class="p-8 text-center text-slate-400">Aucune saisie trouvée.</td></tr>
              <tr v-if="loading"><td colspan="7" class="p-8 text-center text-slate-400">Chargement...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- MODAL -->
    <div v-if="modal" class="fixed inset-0 z-[120] flex items-center justify-center p-3 sm:p-5 bg-slate-950/45 backdrop-blur-[2px]" >
      <div class="w-full max-w-[98vw] 2xl:max-w-[1700px] bg-white rounded-3xl shadow-2xl ring-1 ring-slate-200/80 overflow-hidden max-h-[95vh] flex flex-col">
        <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-r from-emerald-50/70 via-white to-white">
          <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
              <div class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-emerald-800 uppercase mb-2">Comptabilité · Saisie</div>
              <h3 class="text-2xl font-bold text-slate-900 mt-0.5">Nouvelle saisie — Saisie à-nouveaux / ouverture</h3>
              <p class="text-sm text-slate-500 mt-1">Choisissez la date, puis saisissez chaque ligne (journal, pièce, comptes collectif/tiers, libellé, débit/crédit). Ajoutez autant de lignes que nécessaire.</p>
            </div>
            <div class="flex items-end gap-3">
              <label class="text-sm min-w-[180px]">
                <span class="lbl">Date *</span>
                <input v-model="form.date_ecriture" type="date" class="inp" />
              </label>
              <button class="h-10 w-10 inline-flex items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800 mb-0.5" @click="modal=false">✕</button>
            </div>
          </div>
        </div>

        <div class="p-5 overflow-y-auto space-y-4 bg-slate-50/40">
          <div class="grid sm:grid-cols-3 gap-3">
            <div class="rounded-xl bg-white border border-slate-200 p-3 shadow-sm">
              <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total débit</div>
              <div class="mt-1 text-lg font-bold text-slate-900">{{ fmt(formDebit) }}</div>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-3 shadow-sm">
              <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total crédit</div>
              <div class="mt-1 text-lg font-bold text-slate-900">{{ fmt(formCredit) }}</div>
            </div>
            <div class="rounded-xl border p-3 shadow-sm" :class="equilibre ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200'">
              <div class="text-[11px] font-semibold uppercase tracking-wide" :class="equilibre ? 'text-emerald-700' : 'text-amber-700'">État</div>
              <div class="mt-1 text-lg font-bold" :class="equilibre ? 'text-emerald-800' : 'text-amber-800'">{{ equilibre ? 'Équilibré' : 'Écart: ' + fmt(Math.abs(formDebit-formCredit)) }}</div>
            </div>
          </div>

          <div class="rounded-2xl border border-slate-200 overflow-hidden bg-white shadow-sm">
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
              <div>
                <div class="font-semibold text-slate-900">Lignes de saisie</div>
                <div class="text-xs text-slate-500 mt-0.5">Chaque ligne contient ses informations de saisie. Les propositions de comptes s’affichent à la saisie.</div>
              </div>
              <button class="btn-sm" @click="addLigne">+ Ajouter une ligne</button>
            </div>

            <div class="overflow-x-auto">
              <table class="min-w-[1320px] w-full text-sm">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                  <tr>
                    <th class="p-3 text-left font-semibold">Journal</th>
                    <th class="p-3 text-left font-semibold">N° pièce</th>
                    <th class="p-3 text-left font-semibold">Référence</th>
                    <th class="p-3 text-left font-semibold">Compte collectif / général</th>
                    <th class="p-3 text-left font-semibold">Compte tiers</th>
                    <th class="p-3 text-left font-semibold">Libellé</th>
                    <th class="p-3 text-right font-semibold">Débit</th>
                    <th class="p-3 text-right font-semibold">Crédit</th>
                    <th class="p-3"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(l,i) in form.lignes" :key="i" class="border-t border-slate-100 align-top hover:bg-emerald-50/20 transition-colors">
                    <td class="p-2.5 min-w-[200px]">
                      <select v-model="l.journal_uuid" class="inp" @change="syncJournalLine(l)">
                        <option value="">Journal</option>
                        <option v-for="j in journaux" :key="j.uuid||j.id" :value="j.uuid">{{ j.code }} — {{ j.libelle }}</option>
                      </select>
                    </td>
                    <td class="p-2.5 min-w-[130px]"><input v-model="l.numero_piece" class="inp" placeholder="N° pièce" /></td>
                    <td class="p-2.5 min-w-[130px]"><input v-model="l.reference" class="inp" placeholder="Référence" /></td>

                    <td class="p-2.5 min-w-[180px] w-[180px]">
                      <input v-model="l.compte_numero" class="inp font-mono" placeholder="N° compte ou libellé" @input="setSugPos(l,'general',$event); searchCompte(l,'general')" @focus="setSugPos(l,'general',$event); searchCompte(l,'general')" @blur="blurCompte(l,'general')" />
                      <div v-if="l._sgOpen && l._sg?.length" class="fixed z-[9999] max-h-56 overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg" :style="{left:(l._sgPos?.left||0)+'px', top:(l._sgPos?.top||0)+'px', width:(l._sgPos?.width||220)+'px'}">
                        <button type="button" v-for="s in l._sg" :key="'g'+i+s.numero" class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-50 last:border-b-0" @mousedown.prevent="pickCompte(l,'general',s)">
                          <div class="font-mono text-xs font-semibold text-slate-800">{{ s.numero }}</div>
                          <div class="text-xs text-slate-500 truncate">{{ s.libelle }}</div>
                        </button>
                      </div>
                      <div class="text-[11px] text-emerald-700 mt-1 px-1 min-h-[16px] truncate">{{ l.compte_libelle || '' }}</div>
                    </td>

                    <td class="p-2.5 min-w-[180px] w-[180px]">
                      <input v-model="l.compte_tier_numero" class="inp font-mono" placeholder="N° compte tiers / libellé" @input="setSugPos(l,'tier',$event); searchCompte(l,'tier')" @focus="setSugPos(l,'tier',$event); searchCompte(l,'tier')" @blur="blurCompte(l,'tier')" />
                      <div v-if="l._stOpen && l._st?.length" class="fixed z-[9999] max-h-56 overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg" :style="{left:(l._stPos?.left||0)+'px', top:(l._stPos?.top||0)+'px', width:(l._stPos?.width||220)+'px'}">
                        <button type="button" v-for="s in l._st" :key="'t'+i+s.numero" class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-50 last:border-b-0" @mousedown.prevent="pickCompte(l,'tier',s)">
                          <div class="font-mono text-xs font-semibold text-slate-800">{{ s.numero }}</div>
                          <div class="text-xs text-slate-500 truncate">{{ s.libelle }}</div>
                        </button>
                      </div>
                      <div class="text-[11px] text-emerald-700 mt-1 px-1 min-h-[16px] truncate">{{ l.compte_tier_libelle || '' }}</div>
                    </td>

                    <td class="p-2.5 min-w-[220px]"><input v-model="l.libelle" class="inp" placeholder="Libellé" /></td>
                    <td class="p-2.5 min-w-[140px]"><input v-model.number="l.debit" type="number" min="0" step="0.01" class="inp text-right font-medium" @input="onDebit(i)" /></td>
                    <td class="p-2.5 min-w-[140px]"><input v-model.number="l.credit" type="number" min="0" step="0.01" class="inp text-right font-medium" @input="onCredit(i)" /></td>
                    <td class="p-2.5 w-16 text-right"><button class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 disabled:opacity-30" @click="removeLigne(i)" :disabled="form.lignes.length<=1" title="Supprimer">✕</button></td>
                  </tr>
                </tbody>
                <tfoot class="bg-slate-50 border-t border-slate-200">
                  <tr>
                    <td colspan="6" class="p-4 font-semibold text-slate-700">Totaux</td>
                    <td class="p-4 text-right font-bold text-base" :class="equilibre?'text-emerald-700':'text-rose-700'">{{ fmt(formDebit) }}</td>
                    <td class="p-4 text-right font-bold text-base" :class="equilibre?'text-emerald-700':'text-rose-700'">{{ fmt(formCredit) }}</td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl px-4 py-3" :class="equilibre ? 'bg-emerald-50 border border-emerald-200' : 'bg-amber-50 border border-amber-200'">
            <div class="text-sm font-medium" :class="equilibre ? 'text-emerald-700' : 'text-amber-700'">{{ equilibre ? 'Écriture équilibrée.' : `Écart : ${fmt(Math.abs(formDebit - formCredit))} (enregistrement possible).` }}</div>
            <div class="text-xs text-slate-500">Vous pouvez ajouter plusieurs lignes avant d’enregistrer.</div>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-between gap-3 bg-white">
          <div class="flex gap-2">
            <button class="btn" @click="addLigne">+ Ajouter une ligne</button>
          </div>
          <div class="flex gap-2">
            <button class="btn" @click="modal=false">Annuler</button>
            <button class="btn-primary min-w-[180px]" :disabled="saving" @click="enregistrer">{{ saving ? 'Enregistrement...' : "Enregistrer" }}</button>
          </div>
        </div>
      </div>
    </div>

    <!-- CONFIRMATION MODAL -->
    <div v-if="confirmModal" class="fixed inset-0 z-[130] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]" >
      <div class="w-full max-w-md bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-rose-100 bg-rose-50">
          <h3 class="text-lg font-semibold text-rose-900">{{ confirmTitle }}</h3>
        </div>
        <div class="p-5 text-sm text-slate-700">{{ confirmMessage }}</div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2">
          <button class="btn" :disabled="confirmLoading" @click="confirmModal=false">Annuler</button>
          <button class="btn-primary min-w-[130px] !from-rose-600 !to-rose-700" :disabled="confirmLoading" @click="executerConfirmation">
            {{ confirmLoading ? 'Suppression...' : 'Supprimer' }}
          </button>
        </div>
      </div>
    </div>

    <!-- DETAIL -->
    <div v-if="detailModal" class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]" >
      <div class="w-full max-w-5xl bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold text-slate-900">Détail de l’écriture</h3>
            <p class="text-sm text-slate-500">{{ detailRow?.numero_piece || detailRow?.piece || detailRow?.numero || '—' }} · {{ d(detailRow?.date_ecriture) }}</p>
          </div>
          <button class="h-9 w-9 rounded-xl border border-slate-200" @click="detailModal=false">✕</button>
        </div>
        <div class="p-5 overflow-y-auto space-y-4">
          <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-slate-500 text-xs">Date</div><div class="font-medium text-slate-900">{{ d(detailRow?.date_ecriture) }}</div></div>
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-slate-500 text-xs">Journal</div><div class="font-medium text-slate-900">{{ journalLabel(detailRow || {}) }}</div></div>
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-slate-500 text-xs">N° pièce</div><div class="font-medium text-slate-900">{{ detailRow?.numero_piece || detailRow?.piece || '—' }}</div></div>
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-slate-500 text-xs">Référence</div><div class="font-medium text-slate-900">{{ detailRow?.reference || '—' }}</div></div>
          </div>
          <div class="grid sm:grid-cols-3 gap-3">
            <div class="rounded-lg bg-slate-50 p-3">
              <div class="text-slate-500 text-xs">Total débit</div>
              <div class="mt-1 font-bold text-slate-900">{{ fmt((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.debit||0),0)) }}</div>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
              <div class="text-slate-500 text-xs">Total crédit</div>
              <div class="mt-1 font-bold text-slate-900">{{ fmt((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.credit||0),0)) }}</div>
            </div>
            <div class="rounded-lg p-3" :class="Math.abs((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.debit||0),0) - (detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.credit||0),0)) < 0.01 ? 'bg-emerald-50' : 'bg-amber-50'">
              <div class="text-xs" :class="Math.abs((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.debit||0),0) - (detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.credit||0),0)) < 0.01 ? 'text-emerald-700' : 'text-amber-700'">État</div>
              <div class="mt-1 font-bold" :class="Math.abs((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.debit||0),0) - (detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.credit||0),0)) < 0.01 ? 'text-emerald-800' : 'text-amber-800'">
                {{ Math.abs((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.debit||0),0) - (detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.credit||0),0)) < 0.01 ? 'Équilibré' : 'Écart: ' + fmt(Math.abs((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.debit||0),0) - (detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.credit||0),0))) }}
              </div>
            </div>
          </div>

          <div class="text-sm rounded-lg bg-slate-50 p-3"><span class="text-slate-500 text-xs block">Libellé</span><span class="font-medium text-slate-900">{{ detailRow?.libelle || '—' }}</span></div>
          <div class="rounded-xl border border-slate-200 overflow-hidden">
            <table class="min-w-full text-sm">
              <thead class="bg-slate-50"><tr><th class="p-3 text-left">Compte</th><th class="p-3 text-left">Libellé compte</th><th class="p-3 text-left">Libellé ligne</th><th class="p-3 text-right">Débit</th><th class="p-3 text-right">Crédit</th></tr></thead>
              <tbody>
                <tr v-for="l in (detailRow?.lignes||[])" :key="l.id||l.uuid" class="border-t">
                  <td class="p-3 font-mono">{{ l.compte_numero || l.compte }}</td>
                  <td class="p-3 text-slate-700">{{ l.compte_libelle || l.compte?.intitule || '—' }}</td>
                  <td class="p-3">{{ l.libelle }}</td>
                  <td class="p-3 text-right">{{ fmt(l.debit) }}</td>
                  <td class="p-3 text-right">{{ fmt(l.credit) }}</td>
                </tr>
              </tbody>
              <tfoot class="bg-slate-50 border-t">
                <tr>
                  <td colspan="3" class="p-3 font-semibold">Totaux</td>
                  <td class="p-3 text-right font-semibold">{{ fmt((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.debit||0),0)) }}</td>
                  <td class="p-3 text-right font-semibold">{{ fmt((detailRow?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.credit||0),0)) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

const ecritures = ref<any[]>([]);
const journaux = ref<any[]>([]);
const loading = ref(false);
const saving = ref(false);
const msg = ref('');
const err = ref(false);
const modal = ref(false);
const openMenuId = ref<string|number|null>(null);
const menuPos = ref({top:0,left:0});
function toggleMenu(e:any, ev:MouseEvent){
  const id = rowId(e);
  if(openMenuId.value === id){ openMenuId.value = null; return; }
  const r = (ev.currentTarget as HTMLElement).getBoundingClientRect();
  menuPos.value = { top: r.bottom + 6, left: Math.max(8, r.right - 160) };
  openMenuId.value = id;
}
const detailModal = ref(false);
const detailRow = ref<any>(null);
const confirmModal = ref(false);
const confirmLoading = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmAction = ref<'supprimer'|null>(null);
const confirmTarget = ref<any>(null);
const editingId = ref<any>(null);
const moisExercice = ref<{value:string;label:string}[]>([]);
const longueurCompte = ref<number>(8);
const longueurCompteAux = ref<number>(8);
const TYPE='a_nouveaux';
const manualTypes = new Set(['journal','od','achat','vente','banque','caisse','a_nouveaux','paie','situation','immobilisation','saisie_manuelle']);
const filters = ref({ q:'', journal:'', mois:'', compte_general:'', compte_tier:'' });

function newLine(seed:any = {}) {
  return {
    journal_uuid: seed.journal_uuid || '',
    journal_code: seed.journal_code || '',
    journal_type: seed.journal_type || '',
    numero_piece: seed.numero_piece || '',
    reference: seed.reference || '',
    compte_numero: '',
    compte_libelle: '',
    compte_tier_numero: '',
    compte_tier_libelle: '',
    libelle: seed.libelle || '',
    debit: 0,
    credit: 0,
    _sg: [] as any[], _st: [] as any[], _sgOpen: false, _stOpen: false,
  };
}
function todayLocal(){ const d=new Date(); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`; }
const form = ref<any>({ date_ecriture: todayLocal(), lignes: [newLine(), newLine()] });

const filtered = computed(() => {
  const q = filters.value.q.trim().toLowerCase();
  const cg = filters.value.compte_general.trim();
  const ct = filters.value.compte_tier.trim();
  return ecritures.value.filter((e:any) => {
    const t = String(e.type_source || e.type_operation || '');
    if (t && t !== TYPE) return false;
    if (!t) { /* garder */ }
    if (filters.value.journal && (e.journal_uuid||'') !== filters.value.journal) return false;
    const d = String(e.date_ecriture||'').slice(0,10);
    if (filters.value.mois && d.slice(0,7) !== filters.value.mois) return false;
    if (q) {
      const hay = [e.numero_piece,e.libelle,e.reference,t].map((x:any)=>String(x||'').toLowerCase()).join(' ');
      if (!hay.includes(q)) return false;
    }
    const lignes = e.lignes || [];
    if (cg && !lignes.some((l:any)=> String(l.compte_numero||'').startsWith(cg))) return false;
    if (ct && !lignes.some((l:any)=> String(l.compte_numero||'').startsWith(ct))) return false;
    return true;
  });
});

const formDebit = computed(() => form.value.lignes.reduce((s:number,l:any)=>s + Number(l.debit||0), 0));
const formCredit = computed(() => form.value.lignes.reduce((s:number,l:any)=>s + Number(l.credit||0), 0));
const equilibre = computed(() => Math.abs(formDebit.value - formCredit.value) < 0.01 && formDebit.value > 0);
const totalDebitListe = computed(() => filtered.value.reduce((s:number,e:any)=> s + Number(e.total_debit ?? sumLignes(e,'debit')), 0));
const totalCreditListe = computed(() => filtered.value.reduce((s:number,e:any)=> s + Number(e.total_credit ?? sumLignes(e,'credit')), 0));
const listeEquilibree = computed(() => Math.abs(totalDebitListe.value - totalCreditListe.value) < 0.01);
const journalTypes = computed(() => Array.from(new Set(journaux.value.map((j:any)=>j.type).filter(Boolean))));
function journauxForType(type:string){ if(!type) return journaux.value; const list=journaux.value.filter((j:any)=>j.type===type); return list.length?list:journaux.value; }
function onTypeJournalLine(l:any){
  const list = journauxForType(l.journal_type);
  if (l.journal_uuid && !list.some((j:any)=>j.uuid===l.journal_uuid)) { l.journal_uuid=''; l.journal_code=''; }
}

const fmt = (v:any) => new Intl.NumberFormat('fr-FR',{minimumFractionDigits:0,maximumFractionDigits:2}).format(Number(v||0));
function toDateInput(v:any){
  if(!v) return '';
  const s = String(v);
  if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
  const dt = new Date(s);
  if (isNaN(dt.getTime())) return s.slice(0,10);
  return `${dt.getFullYear()}-${String(dt.getMonth()+1).padStart(2,'0')}-${String(dt.getDate()).padStart(2,'0')}`;
}
const d = (v:any) => v ? toDateInput(v) : '-';
const rowId = (e:any) => e.uuid || e.id;
function closeMenu(){ openMenuId.value = null; }
const sumLignes = (e:any, side:'debit'|'credit') => (e.lignes||[]).reduce((s:number,l:any)=>s + Number(l[side]||0), 0);
function journalLabel(e:any){ const j=journaux.value.find((x:any)=>x.uuid===e.journal_uuid); return j?j.code:(e.journal_uuid?String(e.journal_uuid).slice(0,8):'-'); }
function ligneCount(e:any){ return (e.lignes||[]).length; }
function hasEmptyLine(e:any){ return (e.lignes||[]).some((l:any)=> !String(l.compte_numero||l.compte||'').trim() || (Number(l.debit||0)===0 && Number(l.credit||0)===0)); }
function notify(message:string,isErr=false){ msg.value=message; err.value=isErr; }

function syncJournalLine(l:any){
  const j=journaux.value.find((x:any)=>x.uuid===l.journal_uuid);
  l.journal_code = j?.code || '';
  l.journal_type = j?.type || '';
}

function addLigne() {
  const last = form.value.lignes[form.value.lignes.length-1] || {};
  form.value.lignes.push(newLine({ journal_uuid:last.journal_uuid, journal_code:last.journal_code, journal_type:last.journal_type, numero_piece:last.numero_piece, reference:last.reference, libelle:last.libelle }));
}
function removeLigne(i:number){ if(form.value.lignes.length>1) form.value.lignes.splice(i,1); }
function onDebit(i:number){ if(Number(form.value.lignes[i].debit)>0) form.value.lignes[i].credit=0; }
function onCredit(i:number){ if(Number(form.value.lignes[i].credit)>0) form.value.lignes[i].debit=0; }

let lookupTimer:any = null;
async function searchCompte(l:any, kind:'general'|'tier') {
  const term = kind === 'general' ? String(l.compte_numero||'').trim() : String(l.compte_tier_numero||'').trim();
  if (lookupTimer) clearTimeout(lookupTimer);
  if (!term) { if(kind==='general'){l._sg=[];l._sgOpen=false;} else {l._st=[];l._stOpen=false;} return; }
  lookupTimer = setTimeout(async () => {
    try {
      const { data } = await axiosInstance.get('/comptes-comptables/lookup', { params: { numero: term, q: term, type: kind === 'tier' ? 'tier' : undefined } });
      const sugg = data?.suggestions || (data?.compte ? [data.compte] : []);
      if (kind==='general') { l._sg = sugg; l._sgOpen = sugg.length>0; if(data?.found && data?.compte?.numero===term){ l.compte_libelle=data.compte.libelle; } }
      else { l._st = sugg; l._stOpen = sugg.length>0; if(data?.found && data?.compte?.numero===term){ l.compte_tier_libelle=data.compte.libelle; } }
    } catch { /* ignore */ }
  }, 200);
}
function pickCompte(l:any, kind:'general'|'tier', sg:any){
  if(kind==='general'){ l.compte_numero=padCompte(sg.numero,'general'); l.compte_libelle=sg.libelle||''; l._sgOpen=false; }
  else { l.compte_tier_numero=padCompte(sg.numero,'tier'); l.compte_tier_libelle=sg.libelle||''; l._stOpen=false; }
}
function setSugPos(l:any, kind:'general'|'tier', ev:any){
  const r = ev?.target?.getBoundingClientRect?.();
  if(!r) return;
  const pos = { left: r.left, top: r.bottom + 4, width: Math.max(r.width, 260) };
  if(kind==='general') l._sgPos = pos; else l._stPos = pos;
}
function padCompte(v:any, kind:'general'|'tier'='general'){
  const s = String(v||'').trim();
  if(!s) return s;
  if(!/^\d+$/.test(s)) return s;
  const len = Number((kind==='tier' ? longueurCompteAux.value : longueurCompte.value) || 0);
  if(len > 0 && s.length < len) return s.padEnd(len,'0');
  return s;
}
function blurCompte(l:any, kind:'general'|'tier'){
  if(kind==='general'){ l.compte_numero = padCompte(l.compte_numero,'general'); searchCompte(l,'general'); }
  else { l.compte_tier_numero = padCompte(l.compte_tier_numero,'tier'); searchCompte(l,'tier'); }
  hideSuggestionsLater(l, kind);
}
function hideSuggestionsLater(l:any, kind:'general'|'tier') {
  setTimeout(() => { if(kind==='general') l._sgOpen=false; else l._stOpen=false; }, 150);
}

const PREFERRED_JOURNAL_TYPES:any = ['a_nouveaux','operations_diverses'];
function preselectDefaultJournal(){
  const j = journaux.value.find((x:any)=>PREFERRED_JOURNAL_TYPES.includes(String(x.type||'')));
  return j || null;
}
function openNew(){
  editingId.value = null;
  const j = preselectDefaultJournal();
  const seed:any = { journal_uuid:j?.uuid||'', journal_code:j?.code||'', journal_type:j?.type||'', numero_piece:'', reference:'', libelle:'' };
  form.value.date_ecriture = new Date().toISOString().slice(0,10);
  form.value = { date_ecriture: new Date().toISOString().slice(0,10), lignes: [newLine({...seed, type_saisie:'a_nouveaux'}), newLine({...seed, type_saisie:'a_nouveaux'})] };
  modal.value = true;
}

function buildMoisExercice(debut?: string, fin?: string) {
  const out: {value:string;label:string}[] = [];
  if (!debut || !fin) return out;
  const start = new Date(debut + 'T00:00:00');
  const end = new Date(fin + 'T00:00:00');
  const cur = new Date(start.getFullYear(), start.getMonth(), 1);
  const last = new Date(end.getFullYear(), end.getMonth(), 1);
  const fmtM = new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' });
  while (cur <= last) {
    const v = `${cur.getFullYear()}-${String(cur.getMonth()+1).padStart(2,'0')}`;
    out.push({ value: v, label: fmtM.format(cur) });
    cur.setMonth(cur.getMonth()+1);
  }
  return out;
}

async function charger(){
  loading.value = true;
  try {
    const [ej, jj, ep, ex] = await Promise.all([
      axiosInstance.get('/ecritures-comptables'),
      axiosInstance.get('/journal-comptables').catch(()=>({data:{data:[]}})),
      axiosInstance.get('/parametres-comptables').catch(()=>({data:{data:{}}})),
      axiosInstance.get('/comptabilite/parametrage/exercices').catch(()=>({data:{data:[]}})),
    ]);
    const pd:any = ep?.data?.data || {};
    longueurCompte.value = Number(pd.longueur_compte_general || pd.longueurCompteGeneral || 8) || 8;
    longueurCompteAux.value = Number(pd.longueur_compte_auxiliaire || pd.longueurCompteAuxiliaire || longueurCompte.value) || longueurCompte.value;
    let debut = pd.exercice_debut;
    let fin = pd.exercice_fin;
    if (!debut || !fin) {
      const exs:any[] = ex?.data?.data || [];
      const courant = exs.find((e:any)=>e.statut==='ouvert') || exs[0];
      debut = debut || courant?.date_debut;
      fin = fin || courant?.date_fin;
    }
    if (!debut || !fin) { const y = new Date().getFullYear(); debut = `${y}-01-01`; fin = `${y}-12-31`; }
    const nextMois = buildMoisExercice(String(debut).slice(0,10), String(fin).slice(0,10));
    moisExercice.value = nextMois;
    if (filters.value.mois && !nextMois.some((m:any)=>m.value===filters.value.mois)) filters.value.mois = '';

    const ed:any = ej.data; ecritures.value = Array.isArray(ed) ? ed : (ed?.data?.ecritures || ed?.data || ed?.ecritures || []);
    const jd:any = jj.data; journaux.value = Array.isArray(jd) ? jd : (jd?.data || []);
  } catch(e:any){ notify(e?.response?.data?.message || 'Impossible de charger les saisies.', true); }
  finally { loading.value = false; }
}

async function enregistrer(){
  if (!form.value.date_ecriture) { notify('La date est obligatoire.', true); return; }
  const lignesUtiles = form.value.lignes.filter((l:any) => {
    const hasCompte = !!(String(l.compte_numero||'').trim() || String(l.compte_tier_numero||'').trim());
    const hasMontant = Number(l.debit||0) > 0 || Number(l.credit||0) > 0;
    const hasLib = String(l.libelle||'').trim() !== '';
    return hasCompte || hasMontant || hasLib;
  });
  if (!lignesUtiles.length) { notify('Ajoutez au moins une ligne.', true); return; }
  for (const l of lignesUtiles) {
    if (!l.journal_uuid) { notify('Chaque ligne doit avoir un journal.', true); return; }
  }
  saving.value = true;
  try {
    const groups = new Map<string, any[]>();
    for (const l of lignesUtiles) {
      l.compte_numero = padCompte(l.compte_numero,'general');
      l.compte_tier_numero = padCompte(l.compte_tier_numero,'tier');
      syncJournalLine(l);
      const key = [form.value.date_ecriture, l.journal_uuid, l.numero_piece||'', l.reference||''].join('|');
      if(!groups.has(key)) groups.set(key, []);
      groups.get(key)!.push(l);
    }
    const entries = Array.from(groups.values());
    if (editingId.value && entries.length === 1) {
      const lignes = entries[0];
      const first = lignes[0];
      await axiosInstance.put(`/ecritures-comptables/${editingId.value}`, {
        date_ecriture: form.value.date_ecriture,
        journal_uuid: first.journal_uuid,
        journal_code: first.journal_code,
        numero_piece: first.numero_piece || null,
        reference: first.reference || null,
        libelle: first.libelle || 'Saisie',
        type_saisie: 'a_nouveaux',
        lignes: lignes.map((l:any)=> ({ compte_numero: l.compte_tier_numero || l.compte_numero, libelle: l.libelle, debit: Number(l.debit||0), credit: Number(l.credit||0) })),
      });
      notify('Écriture modifiée.');
    } else {
      for (const lignes of entries) {
        const first = lignes[0];
        await axiosInstance.post('/ecritures-comptables', {
          date_ecriture: form.value.date_ecriture,
          journal_uuid: first.journal_uuid,
          journal_code: first.journal_code,
          numero_piece: first.numero_piece || null,
          reference: first.reference || null,
          libelle: first.libelle || 'Saisie',
          type_saisie: 'a_nouveaux',
          lignes: lignes.map((l:any)=> ({ compte_numero: l.compte_tier_numero || l.compte_numero, libelle: l.libelle, debit: Number(l.debit||0), credit: Number(l.credit||0) })),
        });
      }
      notify('Saisie(s) enregistrée(s).');
    }
    modal.value = false;
    editingId.value = null;
    await charger();
  } catch(e:any){ notify(e?.response?.data?.message || "Erreur lors de l'enregistrement.", true); }
  finally { saving.value = false; }
}


async function voirDetail(e:any){
  closeMenu();
  try { const { data } = await axiosInstance.get(`/ecritures-comptables/${rowId(e)}`); detailRow.value = data?.data || data; detailModal.value = true; }
  catch (err:any) { notify(err?.response?.data?.message || 'Impossible de charger le détail.', true); }
}
async function modifierEcriture(e:any){
  closeMenu();
  try {
    const { data } = await axiosInstance.get(`/ecritures-comptables/${rowId(e)}`);
    const row = data?.data || data;
    editingId.value = rowId(row);
    const lignes = (row.lignes || []).map((l:any)=> ({ ...newLine({ journal_uuid: row.journal_uuid, numero_piece: row.numero_piece || row.piece || '', reference: row.reference || '', libelle: l.libelle }), compte_numero: l.compte_numero || '', compte_libelle: l.compte?.intitule || l.compte_libelle || '', compte_tier_numero:'', compte_tier_libelle:'', libelle: l.libelle || '', debit: Number(l.debit||0), credit: Number(l.credit||0) }));
    form.value = { date_ecriture: toDateInput(row.date_ecriture), lignes: lignes.length?lignes:[newLine()] };
    for(const l of form.value.lignes){ if(!l.journal_uuid) l.journal_uuid = row.journal_uuid || ''; syncJournalLine(l); }
    modal.value = true;
  } catch (err:any) { notify(err?.response?.data?.message || "Impossible de charger l'écriture.", true); }
}
function demanderSuppression(e:any){
  closeMenu();
  confirmTarget.value = e;
  confirmAction.value = 'supprimer';
  confirmTitle.value = "Supprimer l'écriture";
  confirmMessage.value = "Confirmez la suppression de cette écriture. Cette action est irréversible.";
  confirmModal.value = true;
}
async function executerConfirmation(){
  const e = confirmTarget.value;
  if (!e || confirmAction.value !== 'supprimer') return;
  confirmLoading.value = true;
  try {
    await axiosInstance.delete(`/ecritures-comptables/${rowId(e)}`);
    notify('Écriture supprimée.');
    confirmModal.value = false;
    confirmTarget.value = null;
    confirmAction.value = null;
    await charger();
  } catch(err:any){
    notify(err?.response?.data?.message || 'Suppression impossible.', true);
  } finally {
    confirmLoading.value = false;
  }
}

onMounted(charger);
</script>

<style scoped>
.inp { width:100%; border-radius:0.85rem; border:1px solid #dbe3ee; padding:0.7rem 0.9rem; font-size:0.875rem; background:white; transition:all .15s ease; }
.inp:focus { outline:none; border-color:#34d399; box-shadow:0 0 0 4px rgba(16,185,129,.10); }
.inp:disabled { background:#f8fafc; color:#64748b; }
.btn { border-radius:0.85rem; border:1px solid #e2e8f0; padding:0.65rem 0.95rem; font-size:0.875rem; font-weight:600; background:white; color:#334155; }
.btn:hover { background:#f8fafc; }
.btn-sm { border-radius:0.85rem; border:1px solid #d1fae5; padding:0.5rem 0.85rem; font-size:0.8125rem; font-weight:600; background:#ecfdf5; color:#047857; }
.btn-primary { border-radius:0.85rem; background:linear-gradient(135deg,#059669,#0f766e); color:white; padding:0.7rem 1.1rem; font-size:0.875rem; font-weight:700; box-shadow:0 8px 20px -10px rgba(5,150,105,.7); }
.btn-primary:hover { filter:brightness(0.98); }
.btn-primary:disabled { opacity:.6; cursor:not-allowed; }
</style>
