<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><h1 class="text-2xl font-bold">Immobilisations</h1><p class="text-sm text-slate-500 mt-1">Registre, plan d'amortissement et comptabilisation des dotations (681/28x) sur le socle d'écritures.</p></div><button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white" @click="comptabiliser">Comptabiliser les dotations dues</button></div>
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 grid sm:grid-cols-4 gap-3">
    <input v-model="form.code" placeholder="Code" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.libelle" placeholder="Libellé" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.compte_immobilisation" placeholder="Compte immo (2xx)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.compte_amortissement" placeholder="Compte amort. (28x)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <input v-model="form.compte_dotation" placeholder="Dotation (68x)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.date_acquisition" type="date" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.valeur_brute" type="number" placeholder="Valeur brute" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.duree_mois" type="number" placeholder="Durée (mois)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <button class="sm:col-span-4 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" @click="save">Créer l'immobilisation & générer le plan</button>
    <p v-if="msg" class="sm:col-span-4 text-sm" :class="err?'text-rose-600':'text-emerald-700'">{{msg}}</p>
  </div>
  <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Code</th><th class="p-3 text-left">Libellé</th><th class="p-3 text-left">Compte</th><th class="p-3 text-right">Brute</th><th class="p-3 text-right">Durée</th><th class="p-3 text-right">Échéances</th></tr></thead><tbody>
    <tr v-for="i in items" :key="i.uuid" class="border-t"><td class="p-3 font-semibold">{{i.code}}</td><td class="p-3">{{i.libelle}}</td><td class="p-3">{{i.compte_immobilisation}}</td><td class="p-3 text-right">{{fmt(i.valeur_brute)}}</td><td class="p-3 text-right">{{i.duree_mois}} mois</td><td class="p-3 text-right">{{(i.amortissements||[]).length}}</td></tr>
    <tr v-if="!items.length"><td colspan="6" class="p-4 text-slate-400">Aucune immobilisation.</td></tr></tbody></table></div>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const items=ref<any[]>([]); const msg=ref(''); const err=ref(false);
const form=ref<any>({code:'',libelle:'',compte_immobilisation:'',compte_amortissement:'',compte_dotation:'',date_acquisition:new Date().toISOString().slice(0,10),valeur_brute:'',duree_mois:36, methode:'lineaire'});
const fmt=(v:any)=>new Intl.NumberFormat('fr-FR').format(Number(v||0));
async function charger(){ const {data}=await axiosInstance.get('/comptabilite/dimensions/immobilisations'); items.value=data.data||[]; }
async function save(){ msg.value=''; err.value=false; try{ await axiosInstance.post('/comptabilite/dimensions/immobilisations', form.value); msg.value='Immobilisation créée.'; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }}
async function comptabiliser(){ msg.value=''; err.value=false; try{ const {data}=await axiosInstance.post('/comptabilite/dimensions/immobilisations/comptabiliser-dotation', {date: new Date().toISOString().slice(0,10)}); msg.value=`Dotations comptabilisées: ${data.data?.comptabilises||0}.`; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }}
onMounted(charger);
</script>