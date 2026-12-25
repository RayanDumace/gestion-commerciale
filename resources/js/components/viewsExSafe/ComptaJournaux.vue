<template>
  <div class="p-4 sm:p-6 bg-slate-50 min-h-full"><div class="max-w-6xl mx-auto space-y-4">
    <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200"><h1 class="text-2xl font-bold text-slate-900">Journaux comptables</h1><p class="text-sm text-slate-500 mt-1">Configuration des journaux (code, libellé, type, numérotation). Les journaux utilisés par des écritures définitives ne doivent pas être modifiés librement.</p></div>
    <div class="bg-white rounded-2xl p-5 ring-1 ring-slate-200">
      <div class="grid gap-3 sm:grid-cols-4">
        <input v-model="form.code" placeholder="Code (VTE)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><input v-model="form.libelle" placeholder="Libellé" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
        <select v-model="form.type" class="rounded-xl border border-slate-200 px-3 py-2 text-sm"><option value="ventes">Ventes</option><option value="achats">Achats</option><option value="banque">Banque</option><option value="caisse">Caisse</option><option value="operations_diverses">Opérations diverses</option></select>
        <button class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700" @click="creer">Ajouter</button>
      </div>
      <p v-if="msg" class="mt-2 text-sm" :class="err?'text-rose-600':'text-emerald-700'">{{msg}}</p>
    </div>
    <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden"><table class="min-w-full text-sm"><thead class="bg-slate-50 text-slate-600"><tr><th class="p-3 text-left">Code</th><th class="p-3 text-left">Libellé</th><th class="p-3 text-left">Type</th><th class="p-3 text-left">Préfixe</th><th class="p-3 text-left">Prochain n°</th><th class="p-3 text-left">Actif</th></tr></thead>
      <tbody><tr v-for="j in items" :key="j.id||j.uuid" class="border-t border-slate-100"><td class="p-3 font-semibold">{{j.code}}</td><td class="p-3">{{j.libelle}}</td><td class="p-3">{{j.type}}</td><td class="p-3">{{j.prefixe_piece||'-'}}</td><td class="p-3">{{j.prochain_numero}}</td><td class="p-3">{{j.actif?'Oui':'Non'}}</td></tr>
      <tr v-if="!items.length"><td colspan="6" class="p-4 text-slate-400">Aucun journal.</td></tr></tbody></table></div>
  </div></div>
</template>
<script setup lang="ts">
import axiosInstance from '@/lib/axios'; import {onMounted, ref} from 'vue';
const items=ref<any[]>([]); const msg=ref(''); const err=ref(false);
const form=ref({code:'',libelle:'',type:'operations_diverses'});
async function charger(){ const {data}=await axiosInstance.get('/journaux-comptables'); items.value=data.data||data||[]; }
async function creer(){ msg.value=''; err.value=false; try{ await axiosInstance.post('/journaux-comptables', {...form.value, prefixe_piece:form.value.code, prochain_numero:1, format_numerotation:'{prefixe}-{annee}-{sequence}', actif:true}); form.value={code:'',libelle:'',type:'operations_diverses'}; msg.value='Journal créé.'; await charger(); }catch(e:any){ err.value=true; msg.value=e?.response?.data?.message||'Erreur lors de la création.'; }}
onMounted(charger);
</script>
