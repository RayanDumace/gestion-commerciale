<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200"><h1 class="text-2xl font-bold">Taxes (TVA & précompte)</h1><p class="text-sm text-slate-500 mt-1">Codes TVA (collectée 4431 / déductible 4452) et précompte (4458) selon SYSCOHADA révisé.</p></div>
  <div class="grid lg:grid-cols-2 gap-4">
    <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><div class="p-4 border-b font-semibold">Taux TVA</div><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Nom</th><th class="p-3 text-left">Taux</th><th class="p-3 text-left">Compte</th><th class="p-3 text-left">Nature</th></tr></thead><tbody>
      <tr v-for="t in tvas" :key="t.id" class="border-t"><td class="p-3">{{t.nom}}</td><td class="p-3 font-semibold">{{t.taux}}%</td><td class="p-3">{{t.numero_compte_taxe||t.compte_taxe_numero||'-'}}</td><td class="p-3">{{t.nature||'-'}}</td></tr>
      <tr v-if="!tvas.length"><td colspan="4" class="p-4 text-slate-400">Aucun taux TVA.</td></tr></tbody></table></div>
    <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><div class="p-4 border-b font-semibold">Taux de précompte</div><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Libellé</th><th class="p-3 text-left">Taux</th><th class="p-3 text-left">Compte</th></tr></thead><tbody>
      <tr v-for="p in precomptes" :key="p.id" class="border-t"><td class="p-3">{{p.libelle||p.nom}}</td><td class="p-3 font-semibold">{{p.taux}}%</td><td class="p-3">{{p.compte||p.numero_compte||'4458'}}</td></tr>
      <tr v-if="!precomptes.length"><td colspan="3" class="p-4 text-slate-400">Aucun précompte.</td></tr></tbody></table></div>
  </div>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const tvas=ref<any[]>([]); const precomptes=ref<any[]>([]);
async function charger(){ try{ const a=await axiosInstance.get('/taux-tva'); tvas.value=a.data.data||a.data||[];}catch{} try{ const b=await axiosInstance.get('/taux-precomptes'); precomptes.value=b.data.data||b.data||[];}catch{} }
onMounted(charger);
</script>