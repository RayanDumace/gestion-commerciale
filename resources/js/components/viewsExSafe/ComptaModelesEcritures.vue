<template>
<div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200"><h1 class="text-2xl font-bold">Modèles d'écritures</h1><p class="text-sm text-slate-500 mt-1">Gabarits réutilisables pour générer des écritures (journal, comptes, sens).</p></div>
  <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200 space-y-3">
    <div class="grid sm:grid-cols-3 gap-3"><input v-model="form.code" placeholder="Code" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.libelle" placeholder="Libellé" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.journal_code" placeholder="Journal (VTE/ACH/OD)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"></div>
    <div v-for="(l,i) in form.lignes" :key="i" class="grid sm:grid-cols-5 gap-2"><input v-model="l.compte" placeholder="Compte" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="l.libelle" placeholder="Libellé ligne" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><select v-model="l.sens" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><option value="debit">Débit</option><option value="credit">Crédit</option></select><input v-model="l.pourcentage" placeholder="% (optionnel)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><button class="text-rose-600 text-sm" @click="form.lignes.splice(i,1)" v-if="form.lignes.length>2">Retirer</button></div>
    <div class="flex gap-2"><button class="rounded-xl border border-slate-200 px-3 py-2 text-sm" @click="form.lignes.push({compte:'',libelle:'',sens:'debit',pourcentage:''})">+ Ligne</button><button class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" @click="creer">Enregistrer</button></div>
    <p v-if="msg" class="text-sm" :class="err?'text-rose-600':'text-emerald-700'">{{msg}}</p>
  </div>
  <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><table class="min-w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Code</th><th class="p-3 text-left">Libellé</th><th class="p-3 text-left">Journal</th><th class="p-3 text-left">Lignes</th></tr></thead><tbody>
    <tr v-for="m in items" :key="m.uuid" class="border-t"><td class="p-3 font-semibold">{{m.code}}</td><td class="p-3">{{m.libelle}}</td><td class="p-3">{{m.journal_code||'-'}}</td><td class="p-3">{{(m.lignes||[]).map((l:any)=>l.compte+'('+l.sens+')').join(', ')}}</td></tr>
    <tr v-if="!items.length"><td colspan="4" class="p-4 text-slate-400">Aucun modèle.</td></tr></tbody></table></div>
</div></div></template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const items=ref<any[]>([]); const msg=ref(''); const err=ref(false);
const form=ref<any>({code:'',libelle:'',journal_code:'',lignes:[{compte:'',libelle:'',sens:'debit',pourcentage:''},{compte:'',libelle:'',sens:'credit',pourcentage:''}]});
async function charger(){ const {data}=await axiosInstance.get('/comptabilite/parametrage/modeles-ecritures'); items.value=data.data||[]; }
async function creer(){ msg.value=''; err.value=false; try{ await axiosInstance.post('/comptabilite/parametrage/modeles-ecritures', form.value); msg.value='Modèle enregistré.'; form.value={code:'',libelle:'',journal_code:'',lignes:[{compte:'',libelle:'',sens:'debit',pourcentage:''},{compte:'',libelle:'',sens:'credit',pourcentage:''}]}; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur.'; }}
onMounted(charger);
</script>