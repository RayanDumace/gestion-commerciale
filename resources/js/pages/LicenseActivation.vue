<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

type Status = {
  is_desktop: boolean;
  has_local_activation: boolean;
  device_id: string;
  license_key_masked: string | null;
  server_url: string;
  last_successful_validation_at: string | null;
  grace_ends_at: string | null;
  within_grace: boolean;
  grace_days: number;
  last_error: string | null;
  activation: any;
  device: {
    device_name: string | null;
    os_username: string | null;
    os_name: string | null;
    os_version: string | null;
    app_version: string | null;
    timezone: string | null;
    locale: string | null;
    machine_info?: Record<string, unknown>;
  };
  access?: { allowed: boolean; reason: string; message: string };
};

const props = defineProps<{
  status: Status;
  flashError?: string | null;
  flashReason?: string | null;
  flashSuccess?: string | null;
}>();

const mode = ref<'key' | 'request'>('key');

const form = useForm({
  license_key: '',
  server_url: props.status.server_url || '',
});

const requestForm = useForm({
  company_name: '',
  customer_name: '',
  customer_phone: '',
  customer_whatsapp: '',
  customer_email: '',
  customer_city: '',
  customer_address: '',
  notes: '',
  server_url: props.status.server_url || '',
});

const submit = () => {
  form.post('/activation-licence', { preserveScroll: true });
};

const submitRequest = () => {
  requestForm.post('/activation-licence/demande', {
    preserveScroll: true,
    onSuccess: () => requestForm.reset('notes'),
  });
};

const revalidate = () => {
  router.post('/activation-licence/revalider', {}, { preserveScroll: true });
};

const clearLocal = () => {
  if (confirm('Supprimer l’activation locale sur cette machine ?')) {
    router.post('/activation-licence/effacer', {}, { preserveScroll: true });
  }
};

const fmt = (v?: string | null) => (v ? new Date(v).toLocaleString() : '—');
</script>

<template>
  <Head title="Activation de la licence" />
  <div class="min-h-screen bg-slate-950 px-4 py-10 text-slate-100">
    <div class="mx-auto max-w-4xl">
      <div class="rounded-3xl border border-slate-800 bg-slate-900/80 p-8 shadow-2xl">
        <p class="text-xs font-semibold tracking-[0.25em] text-emerald-400 uppercase">Activation requise</p>
        <h1 class="mt-3 text-3xl font-bold">Activer cette installation</h1>
        <p class="mt-3 text-sm leading-6 text-slate-300">
          Cette application desktop nécessite une licence valide. Si vous avez déjà une clé, saisissez-la. Sinon, envoyez une demande à l’administrateur.
        </p>

        <div v-if="props.flashError || props.status.last_error || props.status.access?.message" class="mt-6 rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200">
          <div class="font-semibold">Information</div>
          <div class="mt-1">{{ props.flashError || props.status.access?.message || props.status.last_error }}</div>
        </div>
        <div v-if="props.flashSuccess || ($page.props.flash as any)?.success" class="mt-6 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-200">
          {{ props.flashSuccess || ($page.props.flash as any)?.success }}
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_320px]">
          <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
            <div class="flex gap-2 rounded-xl bg-slate-900 p-1">
              <button @click="mode='key'" class="flex-1 rounded-lg px-3 py-2 text-sm font-medium" :class="mode==='key' ? 'bg-emerald-500 text-slate-950' : 'text-slate-300 hover:bg-slate-800'">J’ai déjà une clé</button>
              <button @click="mode='request'" class="flex-1 rounded-lg px-3 py-2 text-sm font-medium" :class="mode==='request' ? 'bg-emerald-500 text-slate-950' : 'text-slate-300 hover:bg-slate-800'">Demander une clé</button>
            </div>

            <form v-if="mode==='key'" class="mt-5 space-y-4" @submit.prevent="submit">
              <div>
                <label class="mb-2 block text-sm text-slate-300">URL du serveur de licence</label>
                <input v-model="form.server_url" type="url" placeholder="https://votre-serveur.exemple.com" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none" />
                <div v-if="form.errors.server_url" class="mt-2 text-sm text-rose-300">{{ form.errors.server_url }}</div>
              </div>
              <div>
                <label class="mb-2 block text-sm text-slate-300">Clé de licence</label>
                <input v-model="form.license_key" type="text" autocomplete="off" placeholder="XXXXX-XXXXX-XXXXX-XXXXX-XXXXX" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm tracking-wider text-white placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none" />
                <div v-if="form.errors.license_key" class="mt-2 text-sm text-rose-300">{{ form.errors.license_key }}</div>
              </div>
              <button type="submit" :disabled="form.processing" class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-semibold text-slate-950 hover:bg-emerald-400 disabled:opacity-60">
                {{ form.processing ? 'Activation...' : 'Activer la licence' }}
              </button>
            </form>

            <form v-else class="mt-5 space-y-4" @submit.prevent="submitRequest">
              <div>
                <label class="mb-2 block text-sm text-slate-300">URL du serveur de licence</label>
                <input v-model="requestForm.server_url" type="url" placeholder="https://votre-serveur.exemple.com" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none" />
              </div>
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="mb-2 block text-sm text-slate-300">Nom de l’entreprise *</label>
                  <input v-model="requestForm.company_name" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" />
                  <div v-if="requestForm.errors.company_name" class="mt-2 text-sm text-rose-300">{{ requestForm.errors.company_name }}</div>
                </div>
                <div>
                  <label class="mb-2 block text-sm text-slate-300">Nom du responsable *</label>
                  <input v-model="requestForm.customer_name" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" />
                  <div v-if="requestForm.errors.customer_name" class="mt-2 text-sm text-rose-300">{{ requestForm.errors.customer_name }}</div>
                </div>
                <div>
                  <label class="mb-2 block text-sm text-slate-300">Téléphone *</label>
                  <input v-model="requestForm.customer_phone" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" />
                  <div v-if="requestForm.errors.customer_phone" class="mt-2 text-sm text-rose-300">{{ requestForm.errors.customer_phone }}</div>
                </div>
                <div>
                  <label class="mb-2 block text-sm text-slate-300">WhatsApp</label>
                  <input v-model="requestForm.customer_whatsapp" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" />
                </div>
                <div>
                  <label class="mb-2 block text-sm text-slate-300">Email</label>
                  <input v-model="requestForm.customer_email" type="email" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" />
                </div>
                <div>
                  <label class="mb-2 block text-sm text-slate-300">Ville</label>
                  <input v-model="requestForm.customer_city" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" />
                </div>
              </div>
              <div>
                <label class="mb-2 block text-sm text-slate-300">Adresse</label>
                <input v-model="requestForm.customer_address" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" />
              </div>
              <div>
                <label class="mb-2 block text-sm text-slate-300">Message / besoin</label>
                <textarea v-model="requestForm.notes" rows="3" class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white focus:border-emerald-500 focus:outline-none" placeholder="Décrivez votre besoin (nombre de postes, type d'utilisation...)"></textarea>
              </div>
              <button type="submit" :disabled="requestForm.processing" class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-semibold text-slate-950 hover:bg-emerald-400 disabled:opacity-60">
                {{ requestForm.processing ? 'Envoi...' : 'Envoyer la demande' }}
              </button>
              <p class="text-xs text-slate-400">La demande sera envoyée à l’administrateur. Il vous contactera (téléphone/WhatsApp/email) pour vous transmettre la clé.</p>
            </form>

            <div class="mt-6 flex flex-wrap gap-3 border-t border-slate-800 pt-5">
              <button @click="revalidate" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">Revalider maintenant</button>
              <button @click="clearLocal" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-medium text-slate-400 hover:bg-slate-800">Effacer l’activation locale</button>
            </div>
          </div>

          <div class="rounded-2xl border border-slate-800 bg-slate-950/50 p-5 text-sm">
            <h2 class="text-lg font-semibold">État local</h2>
            <dl class="mt-4 space-y-3">
              <div><dt class="text-slate-400">Serveur</dt><dd class="break-all text-slate-200">{{ props.status.server_url || 'Non configuré' }}</dd></div>
              <div><dt class="text-slate-400">Clé enregistrée</dt><dd class="text-slate-200">{{ props.status.license_key_masked || 'Aucune' }}</dd></div>
              <div><dt class="text-slate-400">Dernière validation</dt><dd class="text-slate-200">{{ fmt(props.status.last_successful_validation_at) }}</dd></div>
              <div><dt class="text-slate-400">Fin grâce hors ligne</dt><dd class="text-slate-200">{{ fmt(props.status.grace_ends_at) }}</dd></div>
              <div><dt class="text-slate-400">Machine</dt><dd class="text-slate-200">{{ props.status.device.device_name || '—' }}</dd></div>
              <div><dt class="text-slate-400">Utilisateur OS</dt><dd class="text-slate-200">{{ props.status.device.os_username || '—' }}</dd></div>
              <div><dt class="text-slate-400">Système</dt><dd class="text-slate-200">{{ props.status.device.os_name || '—' }} {{ props.status.device.os_version || '' }}</dd></div>
              <div><dt class="text-slate-400">Version app</dt><dd class="text-slate-200">{{ props.status.device.app_version || '—' }}</dd></div>
              <div><dt class="text-slate-400">Device ID</dt><dd class="break-all font-mono text-xs text-slate-400">{{ props.status.device_id }}</dd></div>
            </dl>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
