<template>
  <div class="p-4 sm:p-6 bg-slate-50 min-h-full">
    <div class="max-w-7xl mx-auto space-y-4">
      <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div>
            <p class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">Gestion commerciale · Tiers</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Autres tiers</h1>
            <p class="text-sm text-slate-500 mt-1">Créez et gérez les autres tiers (personnel, État, associés, divers) avec leurs comptes général et auxiliaire.</p>
          </div>
          <button class="btn-primary inline-flex items-center gap-2 self-start" @click="openNew"><span class="text-lg leading-none">+</span> Nouveau tiers</button>
        </div>
      </div>

      <div v-if="msg" class="rounded-xl px-4 py-3 text-sm flex items-start justify-between gap-3" :class="err ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'">
        <span>{{ msg }}</span><button class="text-xs underline" @click="msg=''">Fermer</button>
      </div>

      <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
          <div class="flex items-center gap-3">
            <h2 class="font-semibold text-slate-900">Liste des autres tiers</h2>
            <span class="text-xs text-slate-500 bg-slate-100 px-2 py-1 rounded-full">{{ filtered.length }}</span>
          </div>
          <div class="flex gap-2">
            <input v-model="q" class="inp !w-72" placeholder="Rechercher (nom, code, compte...)" />
            <button class="btn-sm" @click="charger">Actualiser</button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
              <tr>
                <th class="p-3 text-left">Code</th>
                <th class="p-3 text-left">Nom</th>
                <th class="p-3 text-left">Type</th>
                <th class="p-3 text-left">Compte général</th>
                <th class="p-3 text-left">Compte auxiliaire</th>
                <th class="p-3 text-left">Téléphone</th>
                <th class="p-3 text-left">Statut</th>
                <th class="p-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="t in filtered" :key="t.id" class="border-t border-slate-100 hover:bg-slate-50/60">
                <td class="p-3 font-mono text-xs">{{ t.code || '-' }}</td>
                <td class="p-3 font-medium text-slate-900">{{ t.nom }}</td>
                <td class="p-3">{{ t.type_tier || '-' }}</td>
                <td class="p-3 font-mono">{{ t.compte_general || '-' }}</td>
                <td class="p-3 font-mono">{{ t.compte_auxiliaire || '-' }}</td>
                <td class="p-3">{{ t.telephone || '-' }}</td>
                <td class="p-3">
                  <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium" :class="t.actif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">{{ t.actif ? 'Actif' : 'Inactif' }}</span>
                </td>
                <td class="p-3 text-right">
                  <button class="h-8 w-8 rounded-lg border border-slate-200 hover:bg-slate-50" @click.stop="toggleMenu(t,$event)">⋯</button>
                  <div v-if="openMenuId===t.id" class="fixed z-[9999] w-40 rounded-xl border border-slate-200 bg-white shadow-lg py-1 text-left" :style="{top: menuPos.top+'px', left: menuPos.left+'px'}">
                    <button class="w-full px-3 py-2 hover:bg-slate-50 text-sm" @click="edit(t)">Modifier</button>
                    <button class="w-full px-3 py-2 hover:bg-rose-50 text-sm text-rose-600" @click="askDelete(t)">Supprimer</button>
                  </div>
                </td>
              </tr>
              <tr v-if="!loading && !filtered.length"><td colspan="8" class="p-8 text-center text-slate-400">Aucun tiers trouvé.</td></tr>
              <tr v-if="loading"><td colspan="8" class="p-8 text-center text-slate-400">Chargement...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- MODAL FORM -->
    <div v-if="modal" class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-3xl bg-white rounded-2xl shadow-2xl ring-1 ring-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-5 border-b border-slate-100 flex items-start justify-between gap-4 bg-gradient-to-r from-emerald-50/70 via-white to-white">
          <div>
            <div class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-emerald-800 uppercase mb-2">Tiers</div>
            <h3 class="text-xl font-bold text-slate-900">{{ form.id ? 'Modifier le tiers' : 'Nouveau tiers' }}</h3>
            <p class="text-sm text-slate-500 mt-1">Renseignez les informations du tiers et ses comptes comptables.</p>
          </div>
          <button class="h-10 w-10 inline-flex items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50" @click="modal=false">✕</button>
        </div>
        <div class="p-5 overflow-y-auto space-y-4">
          <div class="grid sm:grid-cols-2 gap-4">
            <label class="text-sm"><span class="lbl">Nom / Raison sociale *</span><input v-model="form.nom" class="inp" placeholder="Nom du tiers" /></label>
            <label class="text-sm"><span class="lbl">Code</span><input v-model="form.code" class="inp font-mono" placeholder="Code (optionnel)" /></label>
            <label class="text-sm"><span class="lbl">Type de tiers</span>
              <select v-model="form.type_tier" class="inp">
                <option value="">Sélectionner</option>
                <option value="personnel">Personnel</option>
                <option value="etat">État / Organisme public</option>
                <option value="associe">Associé</option>
                <option value="debiteur_divers">Débiteur divers</option>
                <option value="crediteur_divers">Créditeur divers</option>
                <option value="autre">Autre</option>
              </select>
            </label>
            <label class="text-sm"><span class="lbl">Statut</span>
              <select v-model="form.actif" class="inp">
                <option :value="true">Actif</option>
                <option :value="false">Inactif</option>
              </select>
            </label>
            <label class="text-sm relative">
              <span class="lbl">N° compte général</span>
              <input v-model="form.compte_general" class="inp font-mono" placeholder="Ex: 467, 421, 445..." @input="searchGeneral($event)" @focus="searchGeneral($event)" @blur="blurGeneral($event)" />
              <div v-if="sgGeneralOpen && sgGeneral.length" class="fixed z-[9999] max-h-56 overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg" :style="{left: sgGeneralPos.left+'px', top: sgGeneralPos.top+'px', width: sgGeneralPos.width+'px'}">
                <button type="button" v-for="sg in sgGeneral" :key="sg.numero" class="w-full text-left px-3 py-2 hover:bg-emerald-50 border-b border-slate-50 last:border-b-0" @mousedown.prevent="pickGeneral(sg)">
                  <div class="font-mono text-xs font-semibold text-slate-800">{{ sg.numero }}</div>
                  <div class="text-xs text-slate-500 truncate">{{ sg.libelle }}</div>
                </button>
              </div>
            </label>
            <label class="text-sm">
              <span class="lbl">N° compte auxiliaire</span>
              <input v-model="form.compte_auxiliaire" class="inp font-mono" placeholder="Ex: 4670001" @input="checkAux" @blur="checkAux" />
              <div v-if="auxStatus.text" class="mt-1 text-xs px-1" :class="auxStatus.type==='warn' ? 'text-amber-700' : auxStatus.type==='ok' ? 'text-emerald-700' : 'text-slate-500'">{{ auxStatus.text }}</div>
            </label>
            <label class="text-sm"><span class="lbl">Téléphone</span><input v-model="form.telephone" class="inp" /></label>
            <label class="text-sm"><span class="lbl">Email</span><input v-model="form.email" type="email" class="inp" /></label>
          </div>
          <label class="text-sm block"><span class="lbl">Adresse</span><input v-model="form.adresse" class="inp" /></label>
          <label class="text-sm block"><span class="lbl">Notes</span><textarea v-model="form.notes" class="inp min-h-[90px]" /></label>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 flex justify-end gap-2 bg-white">
          <button class="btn" @click="modal=false">Annuler</button>
          <button class="btn-primary min-w-[160px]" :disabled="saving" @click="save">{{ saving ? 'Enregistrement...' : 'Enregistrer' }}</button>
        </div>
      </div>
    </div>

    <!-- CONFIRM DELETE -->
    <div v-if="confirmModal" class="fixed inset-0 z-[130] flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[2px]">
      <div class="w-full max-w-md bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-rose-100 bg-rose-50">
          <h3 class="text-lg font-semibold text-rose-900">Supprimer le tiers</h3>
        </div>
        <div class="p-5 text-sm text-slate-700">Confirmez la suppression de <span class="font-semibold">{{ target?.nom }}</span>.</div>
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2">
          <button class="btn" :disabled="saving" @click="confirmModal=false">Annuler</button>
          <button class="btn-primary !from-rose-600 !to-rose-700 min-w-[130px]" :disabled="saving" @click="doDelete">{{ saving ? 'Suppression...' : 'Supprimer' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

const items = ref<any[]>([]);
const loading = ref(false);
const saving = ref(false);
const msg = ref('');
const err = ref(false);
const q = ref('');
const modal = ref(false);
const confirmModal = ref(false);
const target = ref<any>(null);
const openMenuId = ref<number|null>(null);
const menuPos = ref({top:0,left:0});
const longueurCompte = ref<number>(8);
const sgGeneral = ref<any[]>([]);
const sgGeneralOpen = ref(false);
const sgGeneralPos = ref({left:0,top:0,width:260});
const auxStatus = ref<{type:'ok'|'warn'|'error'|''; text:string}>({type:'',text:''});
let auxTimer:any = null; let genTimer:any = null;

const empty = () => ({ id: null, code:'', nom:'', type_tier:'', compte_general:'', compte_auxiliaire:'', telephone:'', email:'', adresse:'', notes:'', actif:true });
const form = ref<any>(empty());

const filtered = computed(() => {
  const s = q.value.trim().toLowerCase();
  if (!s) return items.value;
  return items.value.filter((t:any) => [t.code,t.nom,t.type_tier,t.compte_general,t.compte_auxiliaire,t.telephone,t.email].some(v => String(v||'').toLowerCase().includes(s)));
});

function notify(m:string,isErr=false){ msg.value=m; err.value=isErr; }
function toggleMenu(t:any, ev:MouseEvent){ const id=t.id; if(openMenuId.value===id){openMenuId.value=null;return;} const r=(ev.currentTarget as HTMLElement).getBoundingClientRect(); menuPos.value={top:r.bottom+6,left:Math.max(8,r.right-160)}; openMenuId.value=id; }
function openNew(){ form.value = empty(); auxStatus.value={type:'',text:''}; sgGeneral.value=[]; sgGeneralOpen.value=false; modal.value = true; }
function edit(t:any){ openMenuId.value=null; form.value = { ...t }; auxStatus.value={type:'',text:''}; sgGeneral.value=[]; sgGeneralOpen.value=false; modal.value = true; }
function askDelete(t:any){ openMenuId.value=null; target.value=t; confirmModal.value=true; }
function setGenPos(ev:any){ const r=ev?.target?.getBoundingClientRect?.(); if(r) sgGeneralPos.value={left:r.left,top:r.bottom+4,width:Math.max(r.width,260)}; }
async function searchGeneral(ev?:any){
  if(ev) setGenPos(ev);
  const term = String(form.value.compte_general||'').trim();
  if(genTimer) clearTimeout(genTimer);
  if(!term){ sgGeneral.value=[]; sgGeneralOpen.value=false; return; }
  genTimer = setTimeout(async () => {
    try {
      const { data } = await axiosInstance.get('/comptes-comptables/lookup', { params: { numero: term, q: term } });
      sgGeneral.value = data?.suggestions || (data?.compte ? [data.compte] : []);
      sgGeneralOpen.value = sgGeneral.value.length>0;
    } catch { /* ignore */ }
  }, 200);
}
function pickGeneral(sg:any){ form.value.compte_general = sg.numero; sgGeneralOpen.value=false; }
function padCompte(v:any){ const s=String(v||'').trim(); if(!s||!/^\d+$/.test(s)) return s; const len=Number(longueurCompte.value||0); return (len>0 && s.length<len) ? s.padEnd(len,'0') : s; }
function blurGeneral(ev?:any){ form.value.compte_general = padCompte(form.value.compte_general); searchGeneral(ev); hideGeneralLater(); }
function hideGeneralLater(){ setTimeout(()=>{ sgGeneralOpen.value=false; }, 150); }

async function checkAux(){
  const term = String(form.value.compte_auxiliaire||'').trim();
  if(auxTimer) clearTimeout(auxTimer);
  if(!term){ auxStatus.value={type:'',text:''}; return; }
  auxTimer = setTimeout(async () => {
    try {
      const { data } = await axiosInstance.get('/comptes-comptables/lookup', { params: { numero: term, q: term, type: 'tier' } });
      const exact = (data?.suggestions||[]).find((s:any)=> String(s.numero)===term) || (data?.found ? data?.compte : null);
      if (exact) {
        // if editing same record, allow same own code? we check by numero only
        const isSelf = form.value.id && items.value.find((x:any)=>x.id===form.value.id && String(x.compte_auxiliaire||'')===term);
        if (isSelf) auxStatus.value = {type:'ok', text:'Compte auxiliaire actuel.'};
        else auxStatus.value = {type:'warn', text:`Compte déjà utilisé : ${exact.libelle || exact.numero} (${exact.type || 'tiers'}).`};
      } else {
        // also check in plan comptable
        const { data: d2 } = await axiosInstance.get('/comptes-comptables/lookup', { params: { numero: term, q: term } });
        const exact2 = d2?.found ? d2?.compte : null;
        if (exact2) auxStatus.value = {type:'warn', text:`Compte existant dans le plan comptable : ${exact2.libelle || exact2.numero}.`};
        else auxStatus.value = {type:'ok', text:'Compte disponible (aucun doublon trouvé).'};
      }
    } catch { auxStatus.value={type:'',text:''}; }
  }, 250);
}

async function charger(){
  loading.value = true;
  try {
    const [{ data }, pr] = await Promise.all([
      axiosInstance.get('/autres-tiers'),
      axiosInstance.get('/parametres-comptables').catch(()=>({data:{data:{}}})),
    ]);
    const pd:any = pr?.data?.data || {};
    longueurCompte.value = Number(pd.longueur_compte_general || 8) || 8;
    items.value = data?.data || data || [];
  } catch (e:any) { notify(e?.response?.data?.message || 'Impossible de charger les tiers.', true); }
  finally { loading.value = false; }
}

async function save(){
  if (!String(form.value.nom||'').trim()) { notify('Le nom est obligatoire.', true); return; }
  saving.value = true;
  try {
    if (form.value.id) {
      await axiosInstance.put(`/autres-tiers/${form.value.id}`, form.value);
      notify('Tiers modifié.');
    } else {
      await axiosInstance.post('/autres-tiers', form.value);
      notify('Tiers créé.');
    }
    modal.value = false;
    await charger();
  } catch (e:any) { notify(e?.response?.data?.message || 'Enregistrement impossible.', true); }
  finally { saving.value = false; }
}

async function doDelete(){
  if(!target.value) return;
  saving.value = true;
  try {
    await axiosInstance.delete(`/autres-tiers/${target.value.id}`);
    notify('Tiers supprimé.');
    confirmModal.value=false;
    await charger();
  } catch(e:any){ notify(e?.response?.data?.message || 'Suppression impossible.', true); }
  finally { saving.value=false; }
}

onMounted(charger);
</script>

<style scoped>
.inp { width:100%; border-radius:0.75rem; border:1px solid #e2e8f0; padding:0.65rem 0.85rem; font-size:0.875rem; background:white; transition:all .15s ease; }
.inp:focus { outline:none; border-color:#34d399; box-shadow:0 0 0 4px rgba(16,185,129,.10); }
.lbl { display:block; font-size:0.8rem; color:#475569; margin-bottom:0.35rem; font-weight:600; }
.btn { border-radius:0.75rem; border:1px solid #e2e8f0; padding:0.6rem 0.9rem; font-size:0.875rem; font-weight:600; background:white; color:#334155; }
.btn:hover { background:#f8fafc; }
.btn-sm { border-radius:0.75rem; border:1px solid #d1fae5; padding:0.5rem 0.85rem; font-size:0.8125rem; font-weight:600; background:#ecfdf5; color:#047857; }
.btn-primary { border-radius:0.75rem; background:linear-gradient(135deg,#059669,#0f766e); color:white; padding:0.65rem 1rem; font-size:0.875rem; font-weight:700; }
.btn-primary:disabled { opacity:.6; cursor:not-allowed; }
</style>
