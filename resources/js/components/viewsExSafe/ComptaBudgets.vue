<template>
  <div class="p-4 sm:p-6 bg-slate-50 min-h-full" @click="openMenuId=null">
    <div class="max-w-[1600px] mx-auto space-y-5">
      <div class="bg-white rounded-2xl p-6 ring-1 ring-slate-200 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div>
            <p class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">Gestion financière · Budget</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Budget prévisionnel</h1>
            <p class="text-sm text-slate-500 mt-1">Construisez vos budgets (charges/produits) et répartissez les prévisions sur les 12 mois.</p>
          </div>
          <button class="btn-primary" @click="openBudgetModal">+ Nouveau budget</button>
        </div>
      </div>

      <div v-if="msg" class="rounded-xl px-4 py-3 text-sm flex items-start justify-between gap-3" :class="err ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'">
        <span>{{ msg }}</span><button class="text-xs underline" @click="msg=''">Fermer</button>
      </div>

      <div class="grid lg:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
          <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Budgets</div>
          <div class="mt-2 text-2xl font-bold text-slate-900">{{ items.length }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
          <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total prévu</div>
          <div class="mt-2 text-2xl font-bold text-slate-900">{{ fmt(totalPrevu) }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
          <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total réalisé</div>
          <div class="mt-2 text-2xl font-bold text-slate-900">{{ fmt(totalRealise) }}</div>
        </div>
      </div>

      <div class="grid xl:grid-cols-[320px_minmax(0,1fr)] gap-5">
        <!-- Budgets list -->
        <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">Budgets</h2>
            <button class="btn-sm" @click="charger">Actualiser</button>
          </div>
          <div class="divide-y divide-slate-100 max-h-[70vh] overflow-y-auto">
            <div v-for="b in items" :key="b.id||b.uuid" class="p-4 hover:bg-slate-50 transition cursor-pointer" :class="selected?.id===b.id ? 'bg-emerald-50/70' : ''" @click="selectBudget(b)">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-semibold text-slate-900">{{ b.code }}</div>
                  <div class="text-sm text-slate-500 truncate">{{ b.libelle }}</div>
                </div>
                <span class="text-[11px] rounded-full px-2 py-0.5 bg-slate-100 text-slate-600 shrink-0">{{ (b.lignes||[]).length }} ligne(s)</span>
              </div>
              <div class="mt-3 flex items-center gap-1.5" @click.stop>
                <button class="icon-btn" title="Détail" @click="openBudgetDetail(b)">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <button class="icon-btn" title="Modifier" @click="openBudgetModal(b)">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </button>
                <button class="icon-btn" title="Cloner" @click="askBudgetAction(b,'clone')">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                </button>
                <button class="icon-btn !text-rose-600 hover:!bg-rose-50 hover:!border-rose-200" title="Supprimer" @click="askBudgetAction(b,'delete')">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
              </div>
            </div>
            <div v-if="!items.length" class="p-6 text-sm text-slate-400 text-center">Aucun budget. Créez-en un.</div>
          </div>
        </section>

        <!-- Detail / lines -->
        <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden min-w-0">
          <div class="p-5 border-b border-slate-100 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
              <h2 class="font-semibold text-slate-900">{{ selected ? (selected.code + ' — ' + selected.libelle) : 'Lignes du budget' }}</h2>
              <p class="text-sm text-slate-500">{{ selected ? 'Ajoutez les éléments budgétaires et leur répartition mensuelle.' : 'Sélectionnez un budget pour gérer ses lignes.' }}</p>
            </div>
            <div class="flex gap-2 flex-wrap">
              <button class="btn" :disabled="!selected" @click="exportPdf">Exporter PDF</button>
              <button class="btn" :disabled="!selected" @click="calculerRealise">Calculer réalisé</button>
              <button class="btn-primary" :disabled="!selected" @click="openLigneModal()">+ Ajouter une ligne</button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
              <thead class="bg-slate-50 text-slate-600">
                <tr>
                  <th class="p-3 text-left">Compte</th>
                  <th class="p-3 text-left">Cpte général</th>
                  <th class="p-3 text-left">Intitulé</th>
                  <th class="p-3 text-left">Nature</th>
                  <th class="p-3 text-left">Prévision</th>
                  <th class="p-3 text-right">Total prévu</th>
                  <th class="p-3 text-right">Réalisé</th>
                  <th class="p-3 text-right">Écart</th>
                  <th class="p-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="l in (selected?.lignes||[])" :key="l.id||l.uuid" class="border-t border-slate-100 hover:bg-slate-50/60">
                  <td class="p-3 font-mono">{{ l.compte }}</td>
                  <td class="p-3 font-mono">{{ l.compte_general || '-' }}</td>
                  <td class="p-3">{{ l.intitule || '-' }}</td>
                  <td class="p-3">
                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium" :class="l.nature==='produit' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ l.nature || '-' }}</span>
                  </td>
                  <td class="p-3">{{ l.mode_prevision || '-' }}</td>
                  <td class="p-3 text-right font-medium">{{ fmt(l.montant_prevu) }}</td>
                  <td class="p-3 text-right">{{ fmt(l.montant_realise) }}</td>
                  <td class="p-3 text-right" :class="(Number(l.montant_realise||0)-Number(l.montant_prevu||0)) >= 0 ? 'text-emerald-700' : 'text-rose-700'">{{ fmt(Number(l.montant_realise||0)-Number(l.montant_prevu||0)) }}</td>
                  <td class="p-3 text-right">
                    <button class="h-8 w-8 rounded-lg border border-slate-200 hover:bg-slate-50" @click.stop="toggleMenu(l.id,$event)">⋯</button>
                    <div v-if="openMenuId===l.id" class="fixed z-[9999] w-40 rounded-xl border border-slate-200 bg-white shadow-lg py-1 text-left" :style="{top: menuPos.top+'px', left: menuPos.left+'px'}">
                      <button class="w-full px-3 py-2 hover:bg-slate-50 text-sm" @click="closeMenu(); openLigneModal(l)">Modifier</button>
                      <button class="w-full px-3 py-2 hover:bg-rose-50 text-sm text-rose-600" @click="askDeleteLigne(l)">Supprimer</button>
                    </div>
                  </td>
                </tr>
                <tr v-if="selected && !(selected.lignes||[]).length"><td colspan="9" class="p-8 text-center text-slate-400">Aucune ligne budgétaire pour ce budget.</td></tr>
                <tr v-if="!selected"><td colspan="9" class="p-8 text-center text-slate-400">Sélectionnez un budget.</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>

    <!-- MODAL BUDGET -->
    <div v-if="budgetModal" class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-r from-emerald-50/70 via-white to-white flex items-start justify-between">
          <div>
            <h3 class="text-lg font-bold text-slate-900">{{ form.id ? 'Modifier le budget' : 'Nouveau budget' }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ form.id ? 'Modifiez les informations du budget.' : 'Créez le budget, puis ajoutez ses lignes.' }}</p>
          </div>
          <button class="h-9 w-9 rounded-xl border border-slate-200" @click="budgetModal=false">✕</button>
        </div>
        <div class="p-5 space-y-4">
          <label class="text-sm block"><span class="lbl">Code *</span><input v-model="form.code" class="inp" placeholder="Ex: BUD-2026" /></label>
          <label class="text-sm block"><span class="lbl">Libellé *</span><input v-model="form.libelle" class="inp" placeholder="Ex: Budget exploitation 2026" /></label>
        </div>
        <div class="px-6 py-4 border-t border-slate-100 flex justify-end gap-2">
          <button class="btn" @click="budgetModal=false">Annuler</button>
          <button class="btn-primary" :disabled="saving" @click="saveBudget">{{ saving ? 'Enregistrement...' : (form.id ? 'Enregistrer' : 'Créer le budget') }}</button>
        </div>
      </div>
    </div>

    <!-- MODAL LIGNE -->
    <div v-if="ligneModal" class="fixed inset-0 z-[120] flex items-center justify-center p-3 sm:p-5 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-6xl bg-white rounded-3xl shadow-2xl ring-1 ring-slate-200 overflow-hidden max-h-[95vh] flex flex-col">
        <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-r from-emerald-50/70 via-white to-white flex items-start justify-between gap-4">
          <div>
            <p class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">Ligne budgétaire</p>
            <h3 class="text-xl font-bold text-slate-900 mt-1">{{ ligne.id ? 'Modifier la ligne budgétaire' : 'Ajouter une ligne au budget' }}</h3>
            <p class="text-sm text-slate-500 mt-1">Renseignez le compte, la nature, le mode de prévision et la répartition sur 12 mois.</p>
          </div>
          <button class="h-10 w-10 rounded-xl border border-slate-200" @click="ligneModal=false">✕</button>
        </div>

        <div class="p-5 overflow-y-auto space-y-5 bg-slate-50/40">
          <div class="grid md:grid-cols-2 xl:grid-cols-4 gap-4">
            <label class="text-sm relative">
              <span class="lbl">N° de compte *</span>
              <input v-model="ligne.compte" class="inp font-mono" placeholder="Ex: 6011" @input="searchCompteBudget('compte',$event)" @focus="searchCompteBudget('compte',$event)" @blur="blurCompteBudget('compte')" />
              <div v-if="sgCompteOpen && sgCompte.length" class="fixed z-[9999] max-h-56 overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg" :style="{left: sgComptePos.left+'px', top: sgComptePos.top+'px', width: sgComptePos.width+'px'}">
                <button type="button" v-for="sg in sgCompte" :key="sg.numero" class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-50 last:border-b-0" @mousedown.prevent="pickCompteBudget('compte',sg)">
                  <div class="font-mono text-xs font-semibold text-slate-800">{{ sg.numero }}</div>
                  <div class="text-xs text-slate-500 truncate">{{ sg.libelle }}</div>
                </button>
              </div>
              <div class="text-[11px] text-emerald-700 mt-1 px-1 min-h-[16px] truncate">{{ ligne.compte_libelle || '' }}</div>
            </label>
            <label class="text-sm relative">
              <span class="lbl">N° compte général</span>
              <input v-model="ligne.compte_general" class="inp font-mono" placeholder="Ex: 60" @input="searchCompteBudget('general',$event)" @focus="searchCompteBudget('general',$event)" @blur="blurCompteBudget('general')" />
              <div v-if="sgCompteGeneralOpen && sgCompteGeneral.length" class="fixed z-[9999] max-h-56 overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg" :style="{left: sgCompteGeneralPos.left+'px', top: sgCompteGeneralPos.top+'px', width: sgCompteGeneralPos.width+'px'}">
                <button type="button" v-for="sg in sgCompteGeneral" :key="sg.numero" class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-50 last:border-b-0" @mousedown.prevent="pickCompteBudget('general',sg)">
                  <div class="font-mono text-xs font-semibold text-slate-800">{{ sg.numero }}</div>
                  <div class="text-xs text-slate-500 truncate">{{ sg.libelle }}</div>
                </button>
              </div>
              <div class="text-[11px] text-emerald-700 mt-1 px-1 min-h-[16px] truncate">{{ ligne.compte_general_libelle || '' }}</div>
            </label>
            <label class="text-sm xl:col-span-2"><span class="lbl">Intitulé</span><input v-model="ligne.intitule" class="inp" placeholder="Libellé de la ligne budgétaire" /></label>
            <label class="text-sm"><span class="lbl">Nature</span>
              <select v-model="ligne.nature" class="inp">
                <option value="">Sélectionner</option>
                <option value="charge">Charge</option>
                <option value="produit">Produit</option>
              </select>
            </label>
            <label class="text-sm"><span class="lbl">Prévision en</span>
              <select v-model="ligne.mode_prevision" class="inp">
                <option value="montant">Montant</option>
                <option value="quantite">Quantité</option>
              </select>
            </label>
            <div class="text-sm xl:col-span-2 rounded-xl border border-slate-200 bg-white p-3">
              <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total annuel (auto)</div>
              <div class="mt-1 text-xl font-bold text-slate-900">{{ fmt(totalRepartition) }} <span class="text-sm font-medium text-slate-500">{{ ligne.mode_prevision === 'quantite' ? 'Qté' : 'FCFA' }}</span></div>
            </div>
          </div>

          <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
              <div>
                <h4 class="font-semibold text-slate-900">Répartition sur 12 mois</h4>
                <p class="text-xs text-slate-500 mt-0.5">Saisissez la prévision par mois ({{ ligne.mode_prevision==='quantite' ? 'quantité' : 'montant' }}). Le total annuel se calcule automatiquement.</p>
              </div>
              <div class="flex flex-wrap items-end gap-3">
                <label class="text-sm">
                  <span class="lbl">Montant/Qté annuel</span>
                  <input v-model.number="repartirTotal" type="number" min="0" step="0.01" class="inp w-44 text-right" placeholder="0" />
                </label>
                <button class="btn-sm h-[42px]" @click="openRepartir">Répartir également</button>
              </div>
            </div>
            <div class="p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3">
              <label v-for="m in mois" :key="m.key" class="block">
                <span class="mb-1.5 block text-xs font-semibold text-slate-600">{{ m.label }}</span>
                <input v-model.number="ligne.repartition_mensuelle[m.key]" type="number" min="0" step="0.01" class="inp text-right font-medium min-w-0" :placeholder="ligne.mode_prevision==='quantite' ? 'Qté' : 'Montant'" />
              </label>
            </div>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 flex justify-between gap-2 bg-white">
          <button class="btn" @click="ligneModal=false">Annuler</button>
          <div class="flex gap-2">
            <button v-if="!ligne.id" class="btn" :disabled="saving" @click="saveLigne(false)">{{ saving ? 'Enregistrement...' : 'Ajouter une autre ligne' }}</button>
            <button class="btn-primary min-w-[180px]" :disabled="saving" @click="saveLigne(true)">{{ saving ? 'Enregistrement...' : (ligne.id ? 'Enregistrer les modifications' : 'Enregistrer la ligne') }}</button>
          </div>
        </div>
      </div>
    </div>


    <!-- DETAIL BUDGET -->
    <div v-if="detailBudgetModal" class="fixed inset-0 z-[130] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-6 py-5 border-b border-slate-100 flex items-start justify-between gap-4 bg-gradient-to-r from-emerald-50/70 via-white to-white">
          <div>
            <p class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">Budget</p>
            <h3 class="text-xl font-bold text-slate-900 mt-1">{{ detailBudget?.code }} — {{ detailBudget?.libelle }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ (detailBudget?.lignes||[]).length }} ligne(s) budgétaire(s)</p>
          </div>
          <div class="flex items-center gap-2">
            <button class="btn" @click="selected=detailBudget; exportPdf()">Exporter PDF</button>
            <button class="h-9 w-9 rounded-xl border border-slate-200" @click="detailBudgetModal=false">✕</button>
          </div>
        </div>
        <div class="p-5 overflow-y-auto space-y-4">
          <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-500">Total prévu</div><div class="mt-1 font-bold text-slate-900">{{ fmt((detailBudget?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.montant_prevu||0),0)) }}</div></div>
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-500">Total réalisé</div><div class="mt-1 font-bold text-slate-900">{{ fmt((detailBudget?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.montant_realise||0),0)) }}</div></div>
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-500">Écart</div><div class="mt-1 font-bold" :class="(detailBudget?.lignes||[]).reduce((s:any,l:any)=>s+(Number(l.montant_realise||0)-Number(l.montant_prevu||0)),0) >= 0 ? 'text-emerald-700' : 'text-rose-700'">{{ fmt((detailBudget?.lignes||[]).reduce((s:any,l:any)=>s+(Number(l.montant_realise||0)-Number(l.montant_prevu||0)),0)) }}</div></div>
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-500">Taux de réalisation</div><div class="mt-1 font-bold text-slate-900">{{ (detailBudget?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.montant_prevu||0),0) ? (((detailBudget?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.montant_realise||0),0) / (detailBudget?.lignes||[]).reduce((s:any,l:any)=>s+Number(l.montant_prevu||0),0))*100).toFixed(1) + ' %' : '-' }}</div></div>
          </div>
          <div class="rounded-xl border border-slate-200 overflow-hidden">
            <table class="min-w-full text-sm">
              <thead class="bg-slate-50"><tr><th class="p-3 text-left">Compte</th><th class="p-3 text-left">Cpte général</th><th class="p-3 text-left">Intitulé</th><th class="p-3 text-left">Nature</th><th class="p-3 text-right">Prévu</th><th class="p-3 text-right">Réalisé</th><th class="p-3 text-right">Écart</th><th class="p-3 text-right">Taux réal.</th></tr></thead>
              <tbody>
                <tr v-for="l in (detailBudget?.lignes||[])" :key="l.id||l.uuid" class="border-t">
                  <td class="p-3 font-mono">{{ l.compte }}</td>
                  <td class="p-3 font-mono">{{ l.compte_general || '-' }}</td>
                  <td class="p-3">{{ l.intitule || '-' }}</td>
                  <td class="p-3">{{ l.nature || '-' }}</td>
                  <td class="p-3 text-right">{{ fmt(l.montant_prevu) }}</td>
                  <td class="p-3 text-right">{{ fmt(l.montant_realise) }}</td>
                  <td class="p-3 text-right" :class="(Number(l.montant_realise||0)-Number(l.montant_prevu||0)) >= 0 ? 'text-emerald-700' : 'text-rose-700'">{{ fmt(Number(l.montant_realise||0)-Number(l.montant_prevu||0)) }}</td>
                  <td class="p-3 text-right">{{ Number(l.montant_prevu||0) ? ((Number(l.montant_realise||0)/Number(l.montant_prevu||0))*100).toFixed(1) + ' %' : '-' }}</td>
                </tr>
                <tr v-if="!(detailBudget?.lignes||[]).length"><td colspan="8" class="p-6 text-center text-slate-400">Aucune ligne.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- CONFIRM BUDGET ACTION -->
    <div v-if="confirmBudgetModal" class="fixed inset-0 z-[130] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-md bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b" :class="confirmBudgetAction==='delete' ? 'bg-rose-50 border-rose-100' : 'bg-emerald-50 border-emerald-100'">
          <h3 class="text-lg font-semibold" :class="confirmBudgetAction==='delete' ? 'text-rose-900' : 'text-emerald-900'">
            {{ confirmBudgetAction==='delete' ? 'Supprimer le budget' : 'Cloner le budget' }}
          </h3>
        </div>
        <div class="p-5 text-sm text-slate-700">
          <template v-if="confirmBudgetAction==='delete'">Confirmez la suppression du budget <span class="font-semibold">{{ confirmBudgetTarget?.code }}</span> et de ses lignes.</template>
          <template v-else>Cloner le budget <span class="font-semibold">{{ confirmBudgetTarget?.code }}</span> avec toutes ses lignes ?</template>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2">
          <button class="btn" :disabled="confirmBudgetLoading" @click="confirmBudgetModal=false">Annuler</button>
          <button class="btn-primary min-w-[130px]" :class="confirmBudgetAction==='delete' ? '!from-rose-600 !to-rose-700' : ''" :disabled="confirmBudgetLoading" @click="runBudgetAction">
            {{ confirmBudgetLoading ? 'Traitement...' : (confirmBudgetAction==='delete' ? 'Supprimer' : 'Cloner') }}
          </button>
        </div>
      </div>
    </div>
    <!-- CONFIRM LINE DELETE -->
    <div v-if="confirmLineModal" class="fixed inset-0 z-[130] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-md bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-rose-100 bg-rose-50"><h3 class="text-lg font-semibold text-rose-900">Supprimer la ligne</h3></div>
        <div class="p-5 text-sm text-slate-700">Confirmez la suppression de la ligne <span class="font-semibold">{{ confirmLineTarget?.compte }}</span> — {{ confirmLineTarget?.intitule || 'sans intitulé' }}.</div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2">
          <button class="btn" :disabled="confirmLineLoading" @click="confirmLineModal=false">Annuler</button>
          <button class="btn-primary !from-rose-600 !to-rose-700 min-w-[130px]" :disabled="confirmLineLoading" @click="deleteLigne">{{ confirmLineLoading ? 'Suppression...' : 'Supprimer' }}</button>
        </div>
      </div>
    </div>

    <!-- MODAL REPARTITION -->
    <div v-if="repartirModal" class="fixed inset-0 z-[130] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-md bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 bg-emerald-50">
          <h3 class="text-lg font-semibold text-emerald-900">Répartir également</h3>
          <p class="text-sm text-emerald-800/80 mt-1">Le montant/quantité sera réparti sur 12 mois.</p>
        </div>
        <div class="p-5 space-y-3">
          <label class="text-sm block">
            <span class="lbl">Montant / quantité annuel(le)</span>
            <input v-model.number="repartirTotal" type="number" min="0" step="0.01" class="inp text-right" placeholder="Ex: 60000000" />
          </label>
          <div class="text-xs text-slate-500">Montant par mois (approx.) : <span class="font-semibold text-slate-700">{{ fmt(Number(repartirTotal||0)/12) }}</span></div>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2">
          <button class="btn" @click="repartirModal=false">Annuler</button>
          <button class="btn-primary" @click="appliquerRepartition">Appliquer</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

const items = ref<any[]>([]);
const selected = ref<any>(null);
const msg = ref('');
const err = ref(false);
const saving = ref(false);
const budgetModal = ref(false);
const ligneModal = ref(false);
const repartirModal = ref(false);
const repartirTotal = ref<number>(0);
const openMenuId = ref<number|null>(null);
const menuPos = ref({top:0,left:0});
function toggleMenu(id:number, ev:MouseEvent){ if(openMenuId.value===id){openMenuId.value=null;return;} const r=(ev.currentTarget as HTMLElement).getBoundingClientRect(); menuPos.value={top:r.bottom+6,left:Math.max(8,r.right-160)}; openMenuId.value=id; }
function closeMenu(){ openMenuId.value=null; }
const detailBudget = ref<any>(null);
const detailBudgetModal = ref(false);
const confirmBudgetModal = ref(false);
const confirmBudgetAction = ref<'delete'|'clone'|null>(null);
const confirmBudgetTarget = ref<any>(null);
const confirmBudgetLoading = ref(false);
const confirmLineModal = ref(false);
const confirmLineTarget = ref<any>(null);
const confirmLineLoading = ref(false);
function openBudgetDetail(b:any){ closeMenu(); detailBudget.value=b; detailBudgetModal.value=true; }
function askBudgetAction(b:any, action:'delete'|'clone'){ closeMenu(); confirmBudgetTarget.value=b; confirmBudgetAction.value=action; confirmBudgetModal.value=true; }
async function runBudgetAction(){
  const b=confirmBudgetTarget.value; if(!b||!confirmBudgetAction.value) return;
  confirmBudgetLoading.value=true;
  try{
    if(confirmBudgetAction.value==='delete'){
      await axiosInstance.delete(`/comptabilite/dimensions/budgets/${b.id}`);
      msg.value='Budget supprimé.'; err.value=false;
      if(selected.value?.id===b.id) selected.value=null;
    } else {
      // clone
      const {data} = await axiosInstance.post('/comptabilite/dimensions/budgets', { code: b.code + '-COPIE', libelle: b.libelle + ' (copie)' });
      const newBudget = data?.data || data;
      const id = newBudget?.id;
      if(id && (b.lignes||[]).length){
        for(const l of (b.lignes||[])){
          await axiosInstance.post(`/comptabilite/dimensions/budgets/${id}/lignes`, {
            compte:l.compte, compte_general:l.compte_general, intitule:l.intitule, nature:l.nature, mode_prevision:l.mode_prevision,
            repartition_mensuelle:l.repartition_mensuelle, montant_prevu:l.montant_prevu
          });
        }
      }
      msg.value='Budget cloné.'; err.value=false;
    }
    confirmBudgetModal.value=false; confirmBudgetTarget.value=null; confirmBudgetAction.value=null;
    await charger();
  } catch(e:any){ err.value=true; msg.value=e?.response?.data?.message || 'Action impossible.'; }
  finally { confirmBudgetLoading.value=false; }
}
const longueurCompte = ref<number>(8);
const sgCompte = ref<any[]>([]); const sgCompteOpen = ref(false); const sgComptePos = ref({left:0,top:0,width:260});
const sgCompteGeneral = ref<any[]>([]); const sgCompteGeneralOpen = ref(false); const sgCompteGeneralPos = ref({left:0,top:0,width:260});
let sgTimer:any = null;
const form = ref<any>({ id:null, code: '', libelle: '' });

const mois = [
  { key:'jan', label:'Jan' }, { key:'fev', label:'Fév' }, { key:'mar', label:'Mar' }, { key:'avr', label:'Avr' },
  { key:'mai', label:'Mai' }, { key:'jun', label:'Juin' }, { key:'jul', label:'Juil' }, { key:'aou', label:'Août' },
  { key:'sep', label:'Sep' }, { key:'oct', label:'Oct' }, { key:'nov', label:'Nov' }, { key:'dec', label:'Déc' },
];
function emptyLigne(){
  return {
    compte:'', compte_libelle:'', compte_general:'', compte_general_libelle:'', intitule:'', nature:'charge', mode_prevision:'montant',
    repartition_mensuelle: { jan:0,fev:0,mar:0,avr:0,mai:0,jun:0,jul:0,aou:0,sep:0,oct:0,nov:0,dec:0 },
  };
}
const ligne = ref<any>(emptyLigne());

const fmt = (v:any) => new Intl.NumberFormat('fr-FR').format(Number(v||0));
const totalRepartition = computed(() => mois.reduce((s,m)=> s + Number(ligne.value.repartition_mensuelle?.[m.key] || 0), 0));
const totalPrevu = computed(() => items.value.flatMap((b:any)=>b.lignes||[]).reduce((s:number,l:any)=>s+Number(l.montant_prevu||0),0));
const totalRealise = computed(() => items.value.flatMap((b:any)=>b.lignes||[]).reduce((s:number,l:any)=>s+Number(l.montant_realise||0),0));

async function charger(){
  const [{ data }, pr] = await Promise.all([
    axiosInstance.get('/comptabilite/dimensions/budgets'),
    axiosInstance.get('/parametres-comptables').catch(()=>({data:{data:{}}})),
  ]);
  const pd:any = pr?.data?.data || {};
  longueurCompte.value = Number(pd.longueur_compte_general || 8) || 8;
  items.value = data.data || [];
  if (selected.value) {
    selected.value = items.value.find((b:any)=>b.id===selected.value.id) || items.value[0] || null;
  } else {
    selected.value = items.value[0] || null;
  }
}
function selectBudget(b:any){ selected.value = b; }
function setPos(kind:'compte'|'general', ev:any){
  const r=ev?.target?.getBoundingClientRect?.(); if(!r) return;
  const pos={left:r.left, top:r.bottom+4, width:Math.max(r.width,280)};
  if(kind==='compte') sgComptePos.value=pos; else sgCompteGeneralPos.value=pos;
}
async function searchCompteBudget(kind:'compte'|'general', ev?:any){
  if(ev) setPos(kind,ev);
  const term = String(kind==='compte' ? ligne.value.compte : ligne.value.compte_general || '').trim();
  if(sgTimer) clearTimeout(sgTimer);
  if(!term){ if(kind==='compte'){sgCompte.value=[];sgCompteOpen.value=false;} else {sgCompteGeneral.value=[];sgCompteGeneralOpen.value=false;} return; }
  sgTimer = setTimeout(async () => {
    try{
      const {data} = await axiosInstance.get('/comptes-comptables/lookup', { params:{ numero: term, q: term } });
      const list = data?.suggestions || (data?.compte ? [data.compte] : []);
      if(kind==='compte'){ sgCompte.value=list; sgCompteOpen.value=list.length>0; if(data?.found && data?.compte?.numero===term) ligne.value.compte_libelle=data.compte.libelle; }
      else { sgCompteGeneral.value=list; sgCompteGeneralOpen.value=list.length>0; if(data?.found && data?.compte?.numero===term) ligne.value.compte_general_libelle=data.compte.libelle; }
    } catch {}
  }, 200);
}
function pickCompteBudget(kind:'compte'|'general', sg:any){
  if(kind==='compte'){ ligne.value.compte=padCompte(sg.numero); ligne.value.compte_libelle=sg.libelle||''; sgCompteOpen.value=false; }
  else { ligne.value.compte_general=sg.numero; ligne.value.compte_general_libelle=sg.libelle||''; sgCompteGeneralOpen.value=false; }
}
function padCompte(v:any){ const s=String(v||'').trim(); if(!s||!/^\d+$/.test(s)) return s; const len=Number(longueurCompte.value||0); return (len>0 && s.length<len) ? s.padEnd(len,'0') : s; }
function blurCompteBudget(kind:'compte'|'general'){ if(kind==='compte'){ ligne.value.compte = padCompte(ligne.value.compte); searchCompteBudget('compte'); } else { searchCompteBudget('general'); } hideSugLater(kind); }
function hideSugLater(kind:'compte'|'general'){ setTimeout(()=>{ if(kind==='compte') sgCompteOpen.value=false; else sgCompteGeneralOpen.value=false; }, 150); }
function openBudgetModal(b:any=null){ form.value = b ? { id:b.id, code:b.code, libelle:b.libelle } : { id:null, code:'', libelle:'' }; budgetModal.value = true; }
async function resolveCompteLabel(numero:string){
  const term = String(numero||'').trim(); if(!term) return '';
  try{ const {data}=await axiosInstance.get('/comptes-comptables/lookup',{params:{numero:term,q:term}}); return data?.compte?.libelle || ''; } catch { return ''; }
}
async function openLigneModal(l:any=null){
  if(!selected.value) return;
  if(l){
    ligne.value = { ...emptyLigne(), ...l, repartition_mensuelle: { ...emptyLigne().repartition_mensuelle, ...(l.repartition_mensuelle||{}) } };
    if(ligne.value.compte && !ligne.value.compte_libelle) ligne.value.compte_libelle = await resolveCompteLabel(ligne.value.compte);
    if(ligne.value.compte_general && !ligne.value.compte_general_libelle) ligne.value.compte_general_libelle = await resolveCompteLabel(ligne.value.compte_general);
  } else {
    ligne.value = emptyLigne();
  }
  repartirTotal.value = 0;
  ligneModal.value = true;
}

function openRepartir(){
  repartirTotal.value = Number(totalRepartition.value || 0);
  repartirModal.value = true;
}
function appliquerRepartition(){
  const total = Number(repartirTotal.value || 0);
  if (!total) return;
  const base = Math.floor((total / 12) * 100) / 100;
  let reste = +(total - (base * 12)).toFixed(2);
  for (const m of mois) {
    let v = base;
    if (reste > 0) { v = +(v + 0.01).toFixed(2); reste = +(reste - 0.01).toFixed(2); }
    ligne.value.repartition_mensuelle[m.key] = v;
  }
  repartirModal.value = false;
}

async function saveBudget(){
  msg.value=''; err.value=false;
  if(!String(form.value.code||'').trim() || !String(form.value.libelle||'').trim()){ err.value=true; msg.value='Code et libellé sont obligatoires.'; return; }
  saving.value = true;
  try {
    if(form.value.id){
      await axiosInstance.put(`/comptabilite/dimensions/budgets/${form.value.id}`, form.value);
      msg.value = 'Budget modifié.';
    } else {
      await axiosInstance.post('/comptabilite/dimensions/budgets', form.value);
      msg.value = 'Budget créé.';
    }
    budgetModal.value = false;
    await charger();
  } catch(e:any){
    err.value=true; const d=e?.response?.data; msg.value=d?.message || (d?.errors ? Object.values(d.errors).flat().join(' ') : 'Erreur lors de l\'enregistrement.');
  } finally { saving.value=false; }
}

async function deleteBudget(b:any){ askBudgetAction(b,'delete'); }

async function saveLigne(closeAfter=true){
  msg.value=''; err.value=false;
  if(!selected.value){ err.value=true; msg.value='Sélectionnez un budget.'; return; }
  ligne.value.compte = padCompte(ligne.value.compte);
  if(!String(ligne.value.compte||'').trim()){ err.value=true; msg.value='Le numéro de compte est obligatoire.'; return; }
  saving.value = true;
  try {
    const payload = { ...ligne.value, montant_prevu: totalRepartition.value };
    if(ligne.value.id){
      await axiosInstance.put(`/comptabilite/dimensions/budgets/${selected.value.id}/lignes/${ligne.value.id}`, payload);
      msg.value = 'Ligne budgétaire modifiée.';
      ligneModal.value = false;
      await charger();
    } else {
      await axiosInstance.post(`/comptabilite/dimensions/budgets/${selected.value.id}/lignes`, payload);
      msg.value = 'Ligne budgétaire ajoutée.';
      await charger();
      if (closeAfter) {
        ligneModal.value = false;
      } else {
        const keepNature = ligne.value.nature;
        const keepMode = ligne.value.mode_prevision;
        ligne.value = emptyLigne();
        ligne.value.nature = keepNature;
        ligne.value.mode_prevision = keepMode;
        repartirTotal.value = 0;
      }
    }
  } catch(e:any){
    err.value=true; const d=e?.response?.data; msg.value=d?.message || (d?.errors ? Object.values(d.errors).flat().join(' ') : 'Erreur lors de l\'enregistrement.');
  } finally { saving.value=false; }
}

function askDeleteLigne(l:any){ closeMenu(); confirmLineTarget.value=l; confirmLineModal.value=true; }
async function deleteLigne(){
  if(!selected.value || !confirmLineTarget.value) return;
  confirmLineLoading.value=true;
  try { await axiosInstance.delete(`/comptabilite/dimensions/budgets/${selected.value.id}/lignes/${confirmLineTarget.value.id}`); msg.value='Ligne supprimée.'; err.value=false; confirmLineModal.value=false; confirmLineTarget.value=null; await charger(); }
  catch(e:any){ err.value=true; msg.value=e?.response?.data?.message || 'Suppression impossible.'; }
  finally { confirmLineLoading.value=false; }
}

function exportPdf(){
  if(!selected.value) return;
  window.open(`/comptabilite/dimensions/budgets/${selected.value.id}/export-pdf`, '_blank');
}

async function calculerRealise(){
  if(!selected.value) return;
  msg.value=''; err.value=false;
  try{
    await axiosInstance.post(`/comptabilite/dimensions/budgets/${selected.value.id}/calculer-realise`);
    msg.value='Réalisé recalculé depuis les écritures validées.';
    await charger();
  }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }
}

onMounted(charger);
</script>

<style scoped>
.inp { width:100%; border-radius:0.75rem; border:1px solid #e2e8f0; padding:0.65rem 0.85rem; font-size:0.875rem; background:white; transition:all .15s ease; }
.inp:focus { outline:none; border-color:#34d399; box-shadow:0 0 0 4px rgba(16,185,129,.10); }
.lbl { display:block; font-size:0.8rem; color:#475569; margin-bottom:0.35rem; font-weight:600; }
.btn { border-radius:0.75rem; border:1px solid #e2e8f0; padding:0.6rem 0.9rem; font-size:0.875rem; font-weight:600; background:white; color:#334155; }
.btn:hover { background:#f8fafc; }
.btn:disabled { opacity:.5; cursor:not-allowed; }
.btn-sm { border-radius:0.75rem; border:1px solid #d1fae5; padding:0.45rem 0.8rem; font-size:0.8125rem; font-weight:600; background:#ecfdf5; color:#047857; }
.btn-primary { border-radius:0.75rem; background:linear-gradient(135deg,#059669,#0f766e); color:white; padding:0.65rem 1rem; font-size:0.875rem; font-weight:700; }
.btn-primary:disabled { opacity:.6; cursor:not-allowed; }
.icon-btn { height:2rem; width:2rem; display:inline-flex; align-items:center; justify-content:center; border-radius:0.6rem; border:1px solid #e2e8f0; background:white; color:#475569; transition:all .15s ease; }
.icon-btn:hover { background:#f8fafc; color:#0f766e; border-color:#cbd5e1; }
</style>
