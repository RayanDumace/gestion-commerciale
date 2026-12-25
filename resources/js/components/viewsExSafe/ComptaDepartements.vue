<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-5xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200"><h1 class="text-2xl font-bold">Départements & services</h1><p class="text-sm text-slate-500 mt-1">Structure organisationnelle utilisable pour le rattachement analytique et les rapports.</p></div>
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 grid sm:grid-cols-4 gap-3">
    <input v-model="form.code" placeholder="Code" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.libelle" placeholder="Libellé" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <select v-model="form.type" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><option value="departement">Département</option><option value="service">Service</option></select>
    <button class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" @click="save">Ajouter</button>
  </div>
  <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Code</th><th class="p-3 text-left">Libellé</th><th class="p-3 text-left">Type</th></tr></thead><tbody>
    <tr v-for="r in items" :key="r.uuid" class="border-t"><td class="p-3 font-semibold">{{r.code}}</td><td class="p-3">{{r.libelle}}</td><td class="p-3">{{r.type}}</td></tr>
    <tr v-if="!items.length"><td colspan="3" class="p-4 text-slate-400">Aucun élément.</td></tr></tbody></table></div>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const items=ref<any[]>([]); const form=ref({code:'',libelle:'',type:'departement'});
async function charger(){ const {data}=await axiosInstance.get('/comptabilite/parametrage/departements'); items.value=data.data||[]; }
async function save(){ await axiosInstance.post('/comptabilite/parametrage/departements', form.value); form.value={code:'',libelle:'',type:'departement'}; await charger(); }
onMounted(charger);
</script>