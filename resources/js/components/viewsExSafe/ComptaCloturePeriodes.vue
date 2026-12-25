<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200"><h1 class="text-2xl font-bold">Clôture & périodes</h1><p class="text-sm text-slate-500 mt-1">Gestion des exercices/périodes. Une période contenant des écritures définitives ne peut pas être rouverte.</p></div>
  <div v-for="ex in exercices" :key="ex.uuid" class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
    <div class="p-4 border-b flex items-center justify-between gap-3"><div><div class="font-semibold">{{ex.libelle}}</div><div class="text-xs text-slate-500">{{ex.date_debut}} → {{ex.date_fin}} — statut: {{ex.statut}}</div></div>
      <button class="rounded-xl bg-amber-600 px-3 py-2 text-xs font-semibold text-white" @click="cloturerEx(ex)" :disabled="ex.statut==='cloture'">Clôturer l'exercice</button></div>
    <table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Période</th><th class="p-3 text-left">Début</th><th class="p-3 text-left">Fin</th><th class="p-3 text-left">Statut</th><th class="p-3 text-left">Action</th></tr></thead><tbody>
      <tr v-for="p in (ex.periodes||[])" :key="p.uuid" class="border-t"><td class="p-3">{{p.libelle}}</td><td class="p-3">{{p.date_debut}}</td><td class="p-3">{{p.date_fin}}</td><td class="p-3">{{p.verrouillee?'clôturée':'ouverte'}}</td><td class="p-3"><button v-if="!p.verrouillee" class="text-amber-700 font-medium" @click="cloturer(p)">Clôturer</button><button v-else class="text-slate-600 font-medium" @click="ouvrir(p)">Rouvrir</button></td></tr>
    </tbody></table>
  </div>
  <p v-if="!exercices.length" class="text-sm text-slate-400 bg-white rounded-2xl p-5 ring-1 ring-slate-200">Aucun exercice. Configurez la période dans Paramètres Généraux.</p>
  <p v-if="msg" class="text-sm" :class="err?'text-rose-600':'text-emerald-700'">{{msg}}</p>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const exercices=ref<any[]>([]); const msg=ref(''); const err=ref(false);
async function charger(){ const {data}=await axiosInstance.get('/comptabilite/parametrage/exercices'); exercices.value=data.data||[]; }
async function cloturer(p:any){ await axiosInstance.post(`/comptabilite/parametrage/periodes/${p.id}/cloturer`); await charger(); }
async function ouvrir(p:any){ msg.value=''; err.value=false; try{ await axiosInstance.post(`/comptabilite/parametrage/periodes/${p.id}/ouvrir`); await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Réouverture refusée.'; } }
async function cloturerEx(ex:any){ await axiosInstance.post(`/comptabilite/parametrage/exercices/${ex.id}/cloturer`); await charger(); }
onMounted(charger);
</script>