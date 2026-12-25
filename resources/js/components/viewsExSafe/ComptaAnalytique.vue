<template>
  <div class="p-4 sm:p-6 bg-slate-50 min-h-full">
    <div class="max-w-7xl mx-auto space-y-4">

      <!-- En-tête -->
      <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div>
            <h1 class="text-2xl font-bold text-slate-900">Comptabilité analytique</h1>
            <p class="text-sm text-slate-500 mt-1">Axes/plans, sections (centres de coûts/profits), règles de ventilation, report à nouveau et reporting — rattachés au socle des écritures.</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button class="btn-primary" @click="openAxe()">+ Nouvel axe</button>
            <button class="btn" @click="openSection()">+ Nouvelle section</button>
            <button class="btn" @click="openVentilation()">+ Règle de ventilation</button>
          </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-5">
          <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">Axes / plans</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ axes.length }}</div>
          </div>
          <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">Sections</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ allSections.length }}</div>
          </div>
          <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">Règles de ventilation</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ ventilations.length }}</div>
          </div>
          <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">Lignes analytiques</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ grandLivre.length }}</div>
          </div>
        </div>
      </div>

      <div v-if="msg" class="rounded-xl px-4 py-3 text-sm flex items-start justify-between gap-3" :class="err ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'">
        <span>{{ msg }}</span>
        <button class="text-xs underline" @click="msg=''">Fermer</button>
      </div>

      <!-- Navigation sections -->
      <div class="bg-white rounded-2xl p-2 ring-1 ring-slate-200 flex flex-wrap gap-2">
        <button v-for="t in tabs" :key="t.key" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition" :class="tab===t.key ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" @click="tab=t.key">
          {{ t.label }}
          <span class="ml-2 inline-flex items-center justify-center rounded-full px-2 py-0.5 text-[11px]" :class="tab===t.key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ t.count() }}</span>
        </button>
      </div>

      <!-- Section Axes -->
      <section v-if="tab==='axes'" class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="font-semibold text-slate-900">Axes / plans analytiques</h2>
            <p class="text-sm text-slate-500">Définissent la structure (type, plan, niveaux, obligation, report à nouveau).</p>
          </div>
          <button class="btn-sm" @click="openAxe()">Ajouter un axe</button>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
              <tr>
                <th class="p-3 text-left">Code</th>
                <th class="p-3 text-left">Libellé</th>
                <th class="p-3 text-left">Type</th>
                <th class="p-3 text-left">Plan / Niveaux</th>
                <th class="p-3 text-center">Obligatoire</th>
                <th class="p-3 text-center">RAN</th>
                <th class="p-3 text-center">Sections</th>
                <th class="p-3 text-left">Statut</th>
                <th class="p-3"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="a in axes" :key="a.uuid" class="border-t border-slate-100 align-top">
                <td class="p-3 font-semibold text-slate-900">{{ a.code }}</td>
                <td class="p-3">
                  <div class="font-medium text-slate-800">{{ a.libelle }}</div>
                  <div v-if="a.description" class="text-xs text-slate-500 mt-0.5">{{ a.description }}</div>
                </td>
                <td class="p-3">{{ labelTypeAxe(a.type_axe) }}</td>
                <td class="p-3">
                  <div>{{ a.plan_code || '-' }}</div>
                  <div class="text-xs text-slate-500">{{ a.structure_niveaux || 'Libre' }}<span v-if="a.longueur_code"> · L{{ a.longueur_code }}</span></div>
                </td>
                <td class="p-3 text-center"><span :class="badge(a.obligatoire)">{{ a.obligatoire ? 'Oui' : 'Non' }}</span></td>
                <td class="p-3 text-center"><span :class="badge(a.report_a_nouveau)">{{ a.report_a_nouveau ? 'Oui' : 'Non' }}</span></td>
                <td class="p-3 text-center">{{ (a.sections || []).length }}</td>
                <td class="p-3"><span :class="a.actif ? 'text-emerald-700' : 'text-slate-400'">{{ a.actif ? 'Actif' : 'Inactif' }}</span></td>
                <td class="p-3 text-right whitespace-nowrap">
                  <button class="text-emerald-700 font-medium hover:underline mr-3" @click="openAxe(a)">Modifier</button>
                  <button class="text-slate-600 hover:underline" @click="openSection(null, a.uuid)">+ Section</button>
                </td>
              </tr>
              <tr v-if="!axes.length">
                <td colspan="9" class="p-6 text-center text-slate-400">Aucun axe analytique. Créez un plan/axe pour commencer.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Section Sections -->
      <section v-if="tab==='sections'" class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="font-semibold text-slate-900">Sections / centres analytiques</h2>
            <p class="text-sm text-slate-500">Hiérarchie (niveau/parent), sens, report à nouveau et solde d’ouverture.</p>
          </div>
          <div class="flex flex-wrap gap-2 items-center">
            <select v-model="filtreAxe" class="inp !w-auto min-w-[180px]">
              <option value="">Tous les axes</option>
              <option v-for="a in axes" :key="a.uuid" :value="a.uuid">{{ a.code }} - {{ a.libelle }}</option>
            </select>
            <button class="btn-sm" @click="openSection()">Ajouter une section</button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
              <tr>
                <th class="p-3 text-left">Axe</th>
                <th class="p-3 text-left">Code</th>
                <th class="p-3 text-left">Libellé</th>
                <th class="p-3 text-left">Niveau</th>
                <th class="p-3 text-left">Type</th>
                <th class="p-3 text-left">Sens</th>
                <th class="p-3 text-center">RAN</th>
                <th class="p-3 text-right">Solde ouv.</th>
                <th class="p-3 text-center">Saisie</th>
                <th class="p-3"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in sectionsFiltrees(filtreAxe)" :key="s.uuid" class="border-t border-slate-100">
                <td class="p-3 text-slate-600">{{ axeCode(s.axe_uuid) }}</td>
                <td class="p-3 font-semibold text-slate-900" :style="{ paddingLeft: (12 + (Math.max(1, s.niveau || 1) - 1) * 16) + 'px' }">
                  <span v-if="(s.niveau || 1) > 1" class="text-slate-300 mr-1">└</span>{{ s.code }}
                </td>
                <td class="p-3">
                  <div>{{ s.libelle }}</div>
                  <div v-if="s.parent_uuid" class="text-xs text-slate-400">Parent : {{ sectionCode(s.parent_uuid) }}</div>
                </td>
                <td class="p-3">{{ s.niveau || 1 }}</td>
                <td class="p-3">{{ labelTypeSection(s.type_section) }}</td>
                <td class="p-3">{{ labelSens(s.sens) }}</td>
                <td class="p-3 text-center"><span :class="badge(s.report_a_nouveau)">{{ s.report_a_nouveau ? 'Oui' : 'Non' }}</span></td>
                <td class="p-3 text-right">{{ fmt(s.solde_ouverture) }}</td>
                <td class="p-3 text-center"><span :class="s.accepte_saisie ? 'text-emerald-700' : 'text-slate-400'">{{ s.accepte_saisie ? 'Oui' : 'Non' }}</span></td>
                <td class="p-3 text-right"><button class="text-emerald-700 font-medium hover:underline" @click="openSection(s)">Modifier</button></td>
              </tr>
              <tr v-if="!sectionsFiltrees(filtreAxe).length">
                <td colspan="10" class="p-6 text-center text-slate-400">Aucune section pour ce filtre.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Section Ventilations -->
      <section v-if="tab==='ventilations'" class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="font-semibold text-slate-900">Règles de ventilation</h2>
            <p class="text-sm text-slate-500">Répartition automatique (pourcentage/montant) par axe/section, optionnellement liée à un compte général.</p>
          </div>
          <button class="btn-sm" @click="openVentilation()">Ajouter une règle</button>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
              <tr>
                <th class="p-3 text-left">Code</th>
                <th class="p-3 text-left">Libellé</th>
                <th class="p-3 text-left">Compte</th>
                <th class="p-3 text-left">Axe</th>
                <th class="p-3 text-left">Type</th>
                <th class="p-3 text-left">Répartition</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="v in ventilations" :key="v.uuid" class="border-t border-slate-100 align-top">
                <td class="p-3 font-semibold text-slate-900">{{ v.code }}</td>
                <td class="p-3">{{ v.libelle }}</td>
                <td class="p-3">{{ v.compte_general || '-' }}</td>
                <td class="p-3">{{ axeCode(v.axe_uuid) }}</td>
                <td class="p-3">{{ v.type_repartition === 'montant' ? 'Montant fixe' : 'Pourcentage' }}</td>
                <td class="p-3">
                  <div class="flex flex-wrap gap-1">
                    <span v-for="(l, i) in (v.lignes || [])" :key="i" class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                      {{ sectionCode(l.section_analytique_uuid) }} · {{ l.pourcentage ?? l.montant_fixe ?? 0 }}{{ v.type_repartition === 'montant' ? '' : '%' }}
                    </span>
                  </div>
                </td>
              </tr>
              <tr v-if="!ventilations.length">
                <td colspan="6" class="p-6 text-center text-slate-400">Aucune règle de ventilation.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Section Reporting -->
      <section v-if="tab==='reporting'" class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
          <div>
            <h2 class="font-semibold text-slate-900">Reporting analytique</h2>
            <p class="text-sm text-slate-500">Balance et grand livre analytiques calculés depuis les ventilations des écritures.</p>
          </div>
          <div class="flex flex-wrap gap-2 items-end">
            <label class="text-sm">
              <span class="block text-xs text-slate-500 mb-1">Axe</span>
              <select v-model="report.axe_uuid" class="inp !w-auto min-w-[180px]">
                <option value="">Tous les axes</option>
                <option v-for="a in axes" :key="a.uuid" :value="a.uuid">{{ a.code }} - {{ a.libelle }}</option>
              </select>
            </label>
            <label class="text-sm">
              <span class="block text-xs text-slate-500 mb-1">Date début</span>
              <input v-model="report.date_debut" type="date" class="inp !w-auto">
            </label>
            <label class="text-sm">
              <span class="block text-xs text-slate-500 mb-1">Date fin</span>
              <input v-model="report.date_fin" type="date" class="inp !w-auto">
            </label>
            <button class="btn-primary" @click="chargerReporting">Actualiser</button>
            <button class="btn" @click="genererRAN">Générer RAN analytiques</button>
          </div>
        </div>

        <div class="grid xl:grid-cols-2 gap-0 xl:divide-x divide-slate-100">
          <div class="overflow-x-auto">
            <div class="px-4 py-3 border-b border-slate-100 text-sm font-semibold text-slate-700 bg-slate-50/60">Balance analytique</div>
            <table class="min-w-full text-sm">
              <thead class="bg-slate-50 text-slate-600">
                <tr><th class="p-3 text-left">Axe</th><th class="p-3 text-left">Section</th><th class="p-3 text-right">Débit</th><th class="p-3 text-right">Crédit</th><th class="p-3 text-right">Solde</th></tr>
              </thead>
              <tbody>
                <tr v-for="(r, i) in balance" :key="i" class="border-t border-slate-100">
                  <td class="p-3">{{ r.axe_code }}</td>
                  <td class="p-3">{{ r.section_code }} - {{ r.section_libelle }}</td>
                  <td class="p-3 text-right">{{ fmt(r.debit) }}</td>
                  <td class="p-3 text-right">{{ fmt(r.credit) }}</td>
                  <td class="p-3 text-right font-semibold" :class="Number(r.solde) >= 0 ? 'text-emerald-700' : 'text-rose-700'">{{ fmt(r.solde) }}</td>
                </tr>
                <tr v-if="!balance.length"><td colspan="5" class="p-5 text-center text-slate-400">Aucune ventilation analytique comptabilisée.</td></tr>
              </tbody>
            </table>
          </div>
          <div class="overflow-x-auto border-t xl:border-t-0 border-slate-100">
            <div class="px-4 py-3 border-b border-slate-100 text-sm font-semibold text-slate-700 bg-slate-50/60">Grand livre analytique</div>
            <table class="min-w-full text-sm">
              <thead class="bg-slate-50 text-slate-600">
                <tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Section</th><th class="p-3 text-left">Libellé</th><th class="p-3 text-left">Sens</th><th class="p-3 text-right">Montant</th></tr>
              </thead>
              <tbody>
                <tr v-for="(r, i) in grandLivre" :key="i" class="border-t border-slate-100">
                  <td class="p-3 whitespace-nowrap">{{ r.date_ecriture || '-' }}</td>
                  <td class="p-3">{{ r.section_code }}</td>
                  <td class="p-3">{{ r.libelle || '-' }}</td>
                  <td class="p-3">{{ labelSens(r.sens) }}</td>
                  <td class="p-3 text-right">{{ fmt(r.montant) }}</td>
                </tr>
                <tr v-if="!grandLivre.length"><td colspan="5" class="p-5 text-center text-slate-400">Aucune ligne.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>

    <!-- MODAL AXE -->
    <div v-if="modalAxe" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40" @click.self="modalAxe=false">
      <div class="w-full max-w-2xl bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold text-slate-900">{{ axeForm.id ? 'Modifier l’axe / plan analytique' : 'Nouvel axe / plan analytique' }}</h3>
            <p class="text-sm text-slate-500">Structure de base pour le suivi analytique (centre de coût, projet, activité…).</p>
          </div>
          <button class="text-slate-400 hover:text-slate-700" @click="modalAxe=false">✕</button>
        </div>
        <div class="p-5 grid sm:grid-cols-2 gap-3">
          <label class="text-sm"><span class="lbl">Code *</span><input v-model="axeForm.code" class="inp" placeholder="AXE01"></label>
          <label class="text-sm"><span class="lbl">Type d’axe</span>
            <select v-model="axeForm.type_axe" class="inp">
              <option value="centre_cout">Centre de coût</option>
              <option value="centre_profit">Centre de profit</option>
              <option value="activite">Activité</option>
              <option value="projet">Projet</option>
              <option value="geographique">Géographique / Établissement</option>
              <option value="autre">Autre</option>
            </select>
          </label>
          <label class="text-sm sm:col-span-2"><span class="lbl">Libellé *</span><input v-model="axeForm.libelle" class="inp" placeholder="Centres de coûts"></label>
          <label class="text-sm"><span class="lbl">Code plan</span><input v-model="axeForm.plan_code" class="inp" placeholder="PLAN-ANA"></label>
          <label class="text-sm"><span class="lbl">Structure niveaux</span><input v-model="axeForm.structure_niveaux" class="inp" placeholder="2,2,2"></label>
          <label class="text-sm"><span class="lbl">Longueur code section</span><input v-model.number="axeForm.longueur_code" type="number" min="1" class="inp" placeholder="Ex: 4"></label>
          <div class="text-sm flex items-end pb-2"><label class="flex items-center gap-2"><input type="checkbox" v-model="axeForm.actif"> Axe actif</label></div>
          <div class="sm:col-span-2 grid sm:grid-cols-3 gap-3 rounded-xl bg-slate-50 border border-slate-200 p-3">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="axeForm.obligatoire"> Obligatoire à la saisie</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="axeForm.report_a_nouveau"> Report à nouveau</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="axeForm.cloture_automatique"> Clôture automatique</label>
          </div>
          <label class="text-sm sm:col-span-2"><span class="lbl">Description</span><textarea v-model="axeForm.description" class="inp" rows="2" placeholder="Description / usage de l’axe"></textarea></label>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2 bg-slate-50">
          <button class="btn" @click="modalAxe=false">Annuler</button>
          <button class="btn-primary" @click="saveAxe">{{ axeForm.id ? 'Mettre à jour' : 'Créer l’axe' }}</button>
        </div>
      </div>
    </div>

    <!-- MODAL SECTION -->
    <div v-if="modalSection" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40" @click.self="modalSection=false">
      <div class="w-full max-w-2xl bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold text-slate-900">{{ sectionForm.id ? 'Modifier la section analytique' : 'Nouvelle section / centre analytique' }}</h3>
            <p class="text-sm text-slate-500">Section rattachée à un axe, avec hiérarchie, sens et report à nouveau.</p>
          </div>
          <button class="text-slate-400 hover:text-slate-700" @click="modalSection=false">✕</button>
        </div>
        <div class="p-5 grid sm:grid-cols-2 gap-3">
          <label class="text-sm"><span class="lbl">Axe / plan *</span>
            <select v-model="sectionForm.axe_uuid" class="inp">
              <option value="">Sélectionner un axe</option>
              <option v-for="a in axes" :key="a.uuid" :value="a.uuid">{{ a.code }} - {{ a.libelle }}</option>
            </select>
          </label>
          <label class="text-sm"><span class="lbl">Section parente</span>
            <select v-model="sectionForm.parent_uuid" class="inp">
              <option value="">Aucune (niveau racine)</option>
              <option v-for="s in sectionsFiltrees(sectionForm.axe_uuid, sectionForm.uuid)" :key="s.uuid" :value="s.uuid">{{ s.code }} - {{ s.libelle }}</option>
            </select>
          </label>
          <label class="text-sm"><span class="lbl">Code *</span><input v-model="sectionForm.code" class="inp" placeholder="CC01"></label>
          <label class="text-sm"><span class="lbl">Niveau</span><input v-model.number="sectionForm.niveau" type="number" min="1" class="inp"></label>
          <label class="text-sm sm:col-span-2"><span class="lbl">Libellé *</span><input v-model="sectionForm.libelle" class="inp" placeholder="Production"></label>
          <label class="text-sm"><span class="lbl">Type de section</span>
            <select v-model="sectionForm.type_section" class="inp">
              <option value="principale">Principale</option>
              <option value="auxiliaire">Auxiliaire</option>
              <option value="regroupement">Regroupement</option>
            </select>
          </label>
          <label class="text-sm"><span class="lbl">Sens</span>
            <select v-model="sectionForm.sens" class="inp">
              <option value="debit">Débit</option>
              <option value="credit">Crédit</option>
              <option value="mixte">Mixte</option>
            </select>
          </label>
          <label class="text-sm"><span class="lbl">Solde d’ouverture</span><input v-model.number="sectionForm.solde_ouverture" type="number" step="0.01" class="inp"></label>
          <div class="text-sm flex items-end pb-2 gap-4">
            <label class="flex items-center gap-2"><input type="checkbox" v-model="sectionForm.report_a_nouveau"> Report à nouveau</label>
          </div>
          <div class="sm:col-span-2 grid sm:grid-cols-2 gap-3 rounded-xl bg-slate-50 border border-slate-200 p-3">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="sectionForm.accepte_saisie"> Accepte la saisie</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="sectionForm.actif"> Section active</label>
          </div>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2 bg-slate-50">
          <button class="btn" @click="modalSection=false">Annuler</button>
          <button class="btn-primary" @click="saveSection">{{ sectionForm.id ? 'Mettre à jour' : 'Créer la section' }}</button>
        </div>
      </div>
    </div>

    <!-- MODAL VENTILATION -->
    <div v-if="modalVent" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40" @click.self="modalVent=false">
      <div class="w-full max-w-3xl bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold text-slate-900">Nouvelle règle de ventilation</h3>
            <p class="text-sm text-slate-500">Définit la répartition automatique d’un montant sur des sections analytiques.</p>
          </div>
          <button class="text-slate-400 hover:text-slate-700" @click="modalVent=false">✕</button>
        </div>
        <div class="p-5 space-y-4">
          <div class="grid sm:grid-cols-2 gap-3">
            <label class="text-sm"><span class="lbl">Code *</span><input v-model="ventForm.code" class="inp" placeholder="VENT-001"></label>
            <label class="text-sm"><span class="lbl">Libellé *</span><input v-model="ventForm.libelle" class="inp" placeholder="Répartition frais généraux"></label>
            <label class="text-sm"><span class="lbl">Compte général (optionnel)</span><input v-model="ventForm.compte_general" class="inp" placeholder="605..."></label>
            <label class="text-sm"><span class="lbl">Axe</span>
              <select v-model="ventForm.axe_uuid" class="inp">
                <option value="">Sélectionner un axe</option>
                <option v-for="a in axes" :key="a.uuid" :value="a.uuid">{{ a.code }} - {{ a.libelle }}</option>
              </select>
            </label>
            <label class="text-sm"><span class="lbl">Type de répartition</span>
              <select v-model="ventForm.type_repartition" class="inp">
                <option value="pourcentage">Pourcentage (total 100%)</option>
                <option value="montant">Montant fixe</option>
              </select>
            </label>
            <div class="text-sm flex items-end">
              <div class="rounded-xl px-3 py-2 text-sm" :class="Math.abs(ventTotal - 100) < 0.01 || ventForm.type_repartition !== 'pourcentage' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">
                Total : <strong>{{ ventTotal.toFixed(2) }} %</strong>
              </div>
            </div>
          </div>

          <div class="rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
              <span class="text-sm font-medium text-slate-700">Lignes de répartition</span>
              <button class="text-sm text-emerald-700 font-medium hover:underline" @click="ventForm.lignes.push({ section_analytique_uuid:'', pourcentage:0, montant_fixe:null })">+ Ajouter une ligne</button>
            </div>
            <div class="divide-y divide-slate-100">
              <div v-for="(l, i) in ventForm.lignes" :key="i" class="grid sm:grid-cols-12 gap-2 p-3 items-center">
                <div class="sm:col-span-7">
                  <select v-model="l.section_analytique_uuid" class="inp">
                    <option value="">Section analytique</option>
                    <option v-for="s in sectionsFiltrees(ventForm.axe_uuid)" :key="s.uuid" :value="s.uuid">{{ s.code }} - {{ s.libelle }}</option>
                  </select>
                </div>
                <div class="sm:col-span-3">
                  <input v-if="ventForm.type_repartition !== 'montant'" v-model.number="l.pourcentage" type="number" step="0.01" min="0" class="inp" placeholder="%">
                  <input v-else v-model.number="l.montant_fixe" type="number" step="0.01" min="0" class="inp" placeholder="Montant">
                </div>
                <div class="sm:col-span-2 text-right">
                  <button class="text-rose-600 text-sm hover:underline" :disabled="ventForm.lignes.length===1" @click="ventForm.lignes.splice(i,1)">Retirer</button>
                </div>
              </div>
            </div>
          </div>
          <p class="text-xs text-slate-500">En mode pourcentage, le total doit être égal à 100%. Les sections proposées sont filtrées selon l’axe choisi.</p>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2 bg-slate-50">
          <button class="btn" @click="modalVent=false">Annuler</button>
          <button class="btn-primary" @click="saveVentilation">Enregistrer la règle</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

const axes = ref<any[]>([]);
const ventilations = ref<any[]>([]);
const balance = ref<any[]>([]);
const grandLivre = ref<any[]>([]);
const msg = ref('');
const err = ref(false);
const filtreAxe = ref('');
const report = ref({ axe_uuid: '', date_debut: '', date_fin: '' });
const tab = ref<'axes' | 'sections' | 'ventilations' | 'reporting'>('axes');


const modalAxe = ref(false);
const modalSection = ref(false);
const modalVent = ref(false);

const defaultAxe = () => ({ id: null as any, uuid: '', code: '', libelle: '', type_axe: 'centre_cout', description: '', plan_code: '', structure_niveaux: '', longueur_code: null as any, obligatoire: false, report_a_nouveau: true, cloture_automatique: false, actif: true });
const defaultSection = () => ({ id: null as any, uuid: '', axe_uuid: '', parent_uuid: '', code: '', libelle: '', niveau: 1, type_section: 'principale', sens: 'debit', report_a_nouveau: false, solde_ouverture: 0, accepte_saisie: true, actif: true });
const defaultVent = () => ({ code: '', libelle: '', compte_general: '', axe_uuid: '', type_repartition: 'pourcentage', lignes: [{ section_analytique_uuid: '', pourcentage: 100, montant_fixe: null as any }] });

const axeForm = ref<any>(defaultAxe());
const sectionForm = ref<any>(defaultSection());
const ventForm = ref<any>(defaultVent());

const allSections = computed(() => axes.value.flatMap((a: any) => (a.sections || []).map((s: any) => ({ ...s, axe_uuid: s.axe_uuid || a.uuid }))));
const sectionsFiltrees = (axeUuid?: string, excludeUuid?: string) => allSections.value.filter((s: any) => (!axeUuid || s.axe_uuid === axeUuid) && (!excludeUuid || s.uuid !== excludeUuid));
const axeCode = (uuid?: string) => axes.value.find((a: any) => a.uuid === uuid)?.code || '-';
const sectionCode = (uuid?: string) => allSections.value.find((s: any) => s.uuid === uuid)?.code || (uuid ? String(uuid).slice(0, 8) : '-');
const fmt = (v: any) => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(v || 0));
const ventTotal = computed(() => ventForm.value.lignes.reduce((sum: number, l: any) => sum + Number(l.pourcentage || 0), 0));

const tabs = [
  { key: 'axes' as const, label: 'Axes / Plans', count: () => axes.value.length },
  { key: 'sections' as const, label: 'Sections / Centres', count: () => allSections.value.length },
  { key: 'ventilations' as const, label: 'Règles de ventilation', count: () => ventilations.value.length },
  { key: 'reporting' as const, label: 'Balance & Grand livre', count: () => grandLivre.value.length },
];

const labelTypeAxe = (t?: string) => (({ centre_cout: 'Centre de coût', centre_profit: 'Centre de profit', activite: 'Activité', projet: 'Projet', geographique: 'Géographique', autre: 'Autre' } as any)[t || ''] || t || '-');
const labelTypeSection = (t?: string) => (({ principale: 'Principale', auxiliaire: 'Auxiliaire', regroupement: 'Regroupement' } as any)[t || ''] || t || '-');
const labelSens = (s?: string) => (({ debit: 'Débit', credit: 'Crédit', mixte: 'Mixte' } as any)[s || ''] || s || '-');
const badge = (v: boolean) => v ? 'inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700' : 'inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500';

function notify(message: string, isErr = false) { msg.value = message; err.value = isErr; }
function resetAxe() { axeForm.value = defaultAxe(); }
function resetSection() { sectionForm.value = defaultSection(); }

function openAxe(a: any = null) {
  axeForm.value = a ? { ...defaultAxe(), ...a } : defaultAxe();
  modalAxe.value = true;
}
function openSection(s: any = null, axeUuid?: string) {
  sectionForm.value = s ? { ...defaultSection(), ...s, parent_uuid: s.parent_uuid || '' } : { ...defaultSection(), axe_uuid: axeUuid || filtreAxe.value || '' };
  modalSection.value = true;
}
function openVentilation() {
  ventForm.value = defaultVent();
  if (filtreAxe.value) ventForm.value.axe_uuid = filtreAxe.value;
  modalVent.value = true;
}

async function charger() {
  const { data } = await axiosInstance.get('/comptabilite/dimensions/analytique/axes');
  axes.value = data.data || [];
}
async function chargerVentilations() {
  const { data } = await axiosInstance.get('/comptabilite/dimensions/analytique/ventilations');
  ventilations.value = data.data || [];
}
async function chargerReporting() {
  const [b, g] = await Promise.all([
    axiosInstance.get('/comptabilite/dimensions/analytique/balance', { params: report.value }),
    axiosInstance.get('/comptabilite/dimensions/analytique/grand-livre', { params: report.value }),
  ]);
  balance.value = b.data.data || [];
  grandLivre.value = g.data.data || [];
}

async function saveAxe() {
  try {
    if (axeForm.value.id) await axiosInstance.put(`/comptabilite/dimensions/analytique/axes/${axeForm.value.id}`, axeForm.value);
    else await axiosInstance.post('/comptabilite/dimensions/analytique/axes', axeForm.value);
    notify('Axe analytique enregistré.');
    modalAxe.value = false;
    resetAxe();
    await charger();
  } catch (e: any) {
    notify(e?.response?.data?.message || 'Erreur lors de l’enregistrement de l’axe.', true);
  }
}

async function saveSection() {
  try {
    const payload = { ...sectionForm.value, parent_uuid: sectionForm.value.parent_uuid || null };
    if (sectionForm.value.id) await axiosInstance.put(`/comptabilite/dimensions/analytique/sections/${sectionForm.value.id}`, payload);
    else await axiosInstance.post('/comptabilite/dimensions/analytique/sections', payload);
    notify('Section analytique enregistrée.');
    modalSection.value = false;
    resetSection();
    await charger();
  } catch (e: any) {
    notify(e?.response?.data?.message || 'Erreur lors de l’enregistrement de la section.', true);
  }
}

async function saveVentilation() {
  try {
    await axiosInstance.post('/comptabilite/dimensions/analytique/ventilations', ventForm.value);
    notify('Règle de ventilation enregistrée.');
    modalVent.value = false;
    ventForm.value = defaultVent();
    await chargerVentilations();
  } catch (e: any) {
    notify(e?.response?.data?.message || 'Erreur lors de l’enregistrement de la ventilation.', true);
  }
}

async function genererRAN() {
  try {
    const { data } = await axiosInstance.post('/comptabilite/dimensions/analytique/report-a-nouveau', {
      axe_uuid: report.value.axe_uuid || null,
      date: report.value.date_debut || undefined,
    });
    notify(`Reports à nouveau analytiques générés : ${data.data?.created ?? 0}.`);
    await chargerReporting();
  } catch (e: any) {
    notify(e?.response?.data?.message || 'Erreur lors de la génération des reports à nouveau.', true);
  }
}

onMounted(async () => {
  await charger();
  await chargerVentilations();
  await chargerReporting();
});
</script>

<style scoped>
.inp { width: 100%; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 0.5rem 0.75rem; font-size: 0.875rem; background: white; }
.inp:focus { outline: none; border-color: #34d399; box-shadow: 0 0 0 3px rgba(16,185,129,.12); }
.lbl { display:block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.35rem; }
.btn { border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 0.5rem 0.85rem; font-size: 0.875rem; font-weight: 600; background: white; color: #334155; }
.btn:hover { background: #f8fafc; }
.btn-sm { border-radius: 0.75rem; border: 1px solid #d1fae5; padding: 0.45rem 0.8rem; font-size: 0.8125rem; font-weight: 600; background: #ecfdf5; color: #047857; }
.btn-sm:hover { background: #d1fae5; }
.btn-primary { border-radius: 0.75rem; background: #059669; color: white; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 600; }
.btn-primary:hover { background: #047857; }
</style>
