<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200"><h1 class="text-2xl font-bold">Règles de génération automatique</h1><p class="text-sm text-slate-500 mt-1">Règles versionnées utilisées par la comptabilisation (comptes, TVA, précompte, etc.). Les règles utilisées en production sont versionnées.</p></div>
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 grid sm:grid-cols-5 gap-3">
    <input v-model="form.cle" placeholder="Clé (ex: compte_tva_collectee)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm sm:col-span-2">
    <input v-model="form.valeur" placeholder="Valeur (ex: 4431)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <input v-model="form.description" placeholder="Description" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <button class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" @click="save">Enregistrer / versionner</button>
    <p v-if="msg" class="sm:col-span-5 text-sm" :class="err?'text-rose-600':'text-emerald-700'">{{msg}}</p>
  </div>
  <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Clé</th><th class="p-3 text-left">Valeur</th><th class="p-3 text-left">Description</th><th class="p-3 text-left">Version</th><th class="p-3 text-left">Actif</th></tr></thead><tbody>
    <tr v-for="r in items" :key="r.id" class="border-t"><td class="p-3 font-mono text-xs">{{r.cle}}</td><td class="p-3 font-semibold">{{r.valeur}}</td><td class="p-3">{{r.description}}</td><td class="p-3">{{r.version}}</td><td class="p-3">{{r.actif?'Oui':'Non'}}</td></tr>
    <tr v-if="!items.length"><td colspan="5" class="p-4 text-slate-400">Aucune règle.</td></tr></tbody></table></div>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const items=ref<any[]>([]); const msg=ref(''); const err=ref(false);
const form=ref({cle:'',valeur:'',description:'',type:'string',actif:true});
async function charger(){ const {data}=await axiosInstance.get('/comptabilite/parametrage/regles'); items.value=data.data||[]; }
async function save(){ msg.value=''; err.value=false; try{ await axiosInstance.post('/comptabilite/parametrage/regles', form.value); msg.value='Règle enregistrée.'; form.value={cle:'',valeur:'',description:'',type:'string',actif:true}; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }}
onMounted(charger);
</script>