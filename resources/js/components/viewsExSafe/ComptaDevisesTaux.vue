<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200"><h1 class="text-2xl font-bold">Taux de change</h1><p class="text-sm text-slate-500 mt-1">Taux de change historiques (devise de référence paramétrée dans Structure des comptes / Monnaie).</p></div>
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 grid sm:grid-cols-5 gap-3">
    <input v-model="form.devise_source" placeholder="Source (XAF)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <input v-model="form.devise_cible" placeholder="Cible (EUR/USD)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <input v-model="form.taux" type="number" step="0.000001" placeholder="Taux" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <input v-model="form.date_effet" type="date" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <button class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" @click="save">Ajouter</button>
    <p v-if="msg" class="sm:col-span-5 text-sm" :class="err?'text-rose-600':'text-emerald-700'">{{msg}}</p>
  </div>
  <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Source</th><th class="p-3 text-left">Cible</th><th class="p-3 text-left">Taux</th><th class="p-3 text-left">Date effet</th><th class="p-3 text-left">Actif</th></tr></thead><tbody>
    <tr v-for="r in items" :key="r.id" class="border-t"><td class="p-3">{{r.devise_source}}</td><td class="p-3 font-semibold">{{r.devise_cible}}</td><td class="p-3">{{r.taux}}</td><td class="p-3">{{r.date_effet}}</td><td class="p-3">{{r.actif?'Oui':'Non'}}</td></tr>
    <tr v-if="!items.length"><td colspan="5" class="p-4 text-slate-400">Aucun taux.</td></tr></tbody></table></div>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const items=ref<any[]>([]); const msg=ref(''); const err=ref(false);
const form=ref({devise_source:'XAF',devise_cible:'',taux:'',date_effet:new Date().toISOString().slice(0,10)});
async function charger(){ const {data}=await axiosInstance.get('/comptabilite/parametrage/taux-changes'); items.value=data.data||[]; }
async function save(){ msg.value=''; err.value=false; try{ await axiosInstance.post('/comptabilite/parametrage/taux-changes', form.value); msg.value='Taux enregistré.'; form.value.devise_cible=''; form.value.taux=''; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }}
onMounted(charger);
</script>