<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><h1 class="text-2xl font-bold">Comptes auxiliaires & tiers</h1><p class="text-sm text-slate-500 mt-1">Collectifs (411/401...), auxiliaires, lettrage, grand livre auxiliaire et balance âgée.</p></div><div class="flex gap-2"><button class="rounded-xl border border-slate-200 px-3 py-2 text-sm" @click="sync">Synchroniser depuis clients/fournisseurs</button><button class="rounded-xl border border-slate-200 px-3 py-2 text-sm" @click="chargerBalance">Balance âgée</button></div></div>
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 grid sm:grid-cols-5 gap-3">
    <select v-model="form.type_tiers" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><option value="client">Client</option><option value="fournisseur">Fournisseur</option><option value="salarie">Salarié</option><option value="autre">Autre</option></select>
    <input v-model="form.code" placeholder="Code auxiliaire" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <input v-model="form.compte_collectif" placeholder="Collectif (411/401)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <input v-model="form.intitule" placeholder="Intitulé" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
    <button class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" @click="save">Ajouter</button>
    <p v-if="msg" class="sm:col-span-5 text-sm" :class="err?'text-rose-600':'text-emerald-700'">{{msg}}</p>
  </div>
  <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Type</th><th class="p-3 text-left">Code</th><th class="p-3 text-left">Collectif</th><th class="p-3 text-left">Intitulé</th><th class="p-3 text-left">Actif</th></tr></thead><tbody>
    <tr v-for="r in items" :key="r.uuid" class="border-t"><td class="p-3">{{r.type_tiers}}</td><td class="p-3 font-semibold">{{r.code}}</td><td class="p-3">{{r.compte_collectif}}</td><td class="p-3">{{r.intitule}}</td><td class="p-3">{{r.actif?'Oui':'Non'}}</td></tr>
    <tr v-if="!items.length"><td colspan="5" class="p-4 text-slate-400">Aucun auxiliaire.</td></tr></tbody></table></div>
  <div class="grid lg:grid-cols-2 gap-4">
    <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><div class="p-4 border-b font-semibold">Grand livre auxiliaire</div><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-2 text-left">Date</th><th class="p-2 text-left">Pièce</th><th class="p-2 text-left">Auxiliaire</th><th class="p-2 text-right">Débit</th><th class="p-2 text-right">Crédit</th><th class="p-2 text-left">Lettrage</th></tr></thead><tbody>
      <tr v-for="l in gl.lignes||[]" :key="l.id" class="border-t"><td class="p-2">{{l.date_ecriture}}</td><td class="p-2">{{l.piece||l.numero}}</td><td class="p-2">{{l.auxiliaire_code||l.compte}}</td><td class="p-2 text-right">{{fmt(l.debit)}}</td><td class="p-2 text-right">{{fmt(l.credit)}}</td><td class="p-2">{{l.lettrage_uuid ? l.lettrage_uuid.slice(0,8) : '-'}}</td></tr>
      <tr v-if="!(gl.lignes||[]).length"><td colspan="6" class="p-4 text-slate-400">Aucune ligne.</td></tr></tbody></table></div>
    <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><div class="p-4 border-b font-semibold">Balance âgée ({{balance.type||'client'}})</div><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-2 text-left">Auxiliaire</th><th class="p-2 text-right">0-30</th><th class="p-2 text-right">31-60</th><th class="p-2 text-right">61-90</th><th class="p-2 text-right">>90</th><th class="p-2 text-right">Solde</th></tr></thead><tbody>
      <tr v-for="(r,i) in balance.lignes||[]" :key="i" class="border-t"><td class="p-2">{{r.auxiliaire}}</td><td class="p-2 text-right">{{fmt(r.n0_30)}}</td><td class="p-2 text-right">{{fmt(r.n31_60)}}</td><td class="p-2 text-right">{{fmt(r.n61_90)}}</td><td class="p-2 text-right">{{fmt(r.n90_plus)}}</td><td class="p-2 text-right font-semibold">{{fmt(r.solde)}}</td></tr>
      <tr v-if="!(balance.lignes||[]).length"><td colspan="6" class="p-4 text-slate-400">Aucune donnée.</td></tr></tbody></table></div>
  </div>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const items=ref<any[]>([]); const msg=ref(''); const err=ref(false);
const form=ref({type_tiers:'client',code:'',compte_collectif:'411',intitule:''});
const gl=ref<any>({lignes:[]}); const balance=ref<any>({type:'client',lignes:[]});
const fmt=(v:any)=>new Intl.NumberFormat('fr-FR').format(Number(v||0));
async function charger(){ const {data}=await axiosInstance.get('/comptabilite/dimensions/auxiliaires'); items.value=data.data||[]; const g=await axiosInstance.get('/comptabilite/dimensions/auxiliaires/grand-livre'); gl.value=g.data.data||{lignes:[]}; }
async function chargerBalance(){ const {data}=await axiosInstance.get('/comptabilite/dimensions/auxiliaires/balance-agee',{params:{type:form.value.type_tiers==='fournisseur'?'fournisseur':'client'}}); balance.value=data.data||{type:'client',lignes:[]}; }
async function sync(){ msg.value=''; err.value=false; try{ const {data}=await axiosInstance.post('/comptabilite/dimensions/auxiliaires/sync'); msg.value=`Synchronisation: ${data.data?.created||0} auxiliaire(s) créé(s).`; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }}
async function save(){ msg.value=''; err.value=false; try{ await axiosInstance.post('/comptabilite/dimensions/auxiliaires', form.value); msg.value='Auxiliaire créé.'; form.value.code=''; form.value.intitule=''; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }}
onMounted(charger);
</script>