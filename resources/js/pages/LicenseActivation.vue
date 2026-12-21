<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import WhatsAppIcon from '@/components/WhatsAppIcon.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    Check,
    CheckCircle2,
    ChevronDown,
    CircleAlert,
    Clock,
    Copy,
    Globe,
    KeyRound,
    Loader2,
    LockKeyhole,
    Mail,
    MapPin,
    Phone,
    RefreshCw,
    Send,
    ShieldCheck,
    Sparkles,
    Trash2,
    UserRound,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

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
    last_seen_at?: string | null;
    clock_issue?: { ok: boolean; reason: string; message: string; system_time?: string; reference_time?: string | null } | null;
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

const page = usePage();
const appName = computed(() => (page.props.name as string | undefined) || 'Exceltax Manager 360');

const mode = ref<'key' | 'request'>('request');
const requestSent = ref(false);
const formPanelRef = ref<HTMLElement | null>(null);

const form = useForm({
    license_key: '',
    server_url: props.status.server_url || '',
    accepted_terms: false,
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
    accepted_terms: false,
});

const inputBase =
    'w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-500/10';
const inputClass = inputBase;
const iconInputClass = `${inputBase} pl-10`;

const flashSuccessMsg = computed(
    () => props.flashSuccess || ((page.props as Record<string, any>).flash?.success as string | null | undefined) || null,
);

const alertMessage = computed(() => {
    if (props.flashError) return props.flashError;
    if (props.status.access && !props.status.access.allowed) return props.status.access.message;
    if (props.status.last_error) return props.status.last_error;
    return null;
});

const clockBlocked = computed(() => {
    if (!props.status.is_desktop) return false;
    const reason = props.status.access?.reason;
    if (reason === 'clock_invalid' || reason === 'clock_rollback') return true;
    return !!props.status.clock_issue && props.status.clock_issue.ok === false;
});

const clockMessage = computed(() => {
    if (props.status.clock_issue?.message) return props.status.clock_issue.message;
    if (clockBlocked.value) return props.status.access?.message || alertMessage.value || 'L’horloge système semble incorrecte.';
    return null;
});

const licenseBlocked = computed(() => {
    if (!props.status.is_desktop) return false;
    if (clockBlocked.value) return false;
    const reason = props.status.access?.reason;
    if (!reason) return false;
    return ['license_expired', 'license_revoked', 'license_suspended', 'license_pending', 'grace_expired', 'rejected'].includes(reason);
});

const licenseBlockTitle = computed(() => {
    const reason = props.status.access?.reason;
    if (reason === 'license_expired') return 'Licence expirée';
    if (reason === 'license_revoked') return 'Licence révoquée';
    if (reason === 'license_suspended') return 'Licence suspendue';
    if (reason === 'license_pending') return 'Licence en attente';
    if (reason === 'grace_expired') return 'Revalidation requise';
    return 'Licence non valide';
});

const licenseBlockMessage = computed(() => {
    return props.status.access?.message || alertMessage.value || 'Votre licence ne permet pas d’ouvrir l’application pour le moment.';
});

const systemTimeLabel = computed(() => {
    const raw = props.status.clock_issue?.system_time;
    if (!raw) return null;
    const d = new Date(raw);
    if (Number.isNaN(d.getTime())) return raw;
    return d.toLocaleString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
});

const checkingClock = ref(false);
const recheckClock = () => {
    checkingClock.value = true;
    router.reload({
        onFinish: () => {
            checkingClock.value = false;
        },
    });
};

const selectMode = (next: 'key' | 'request') => {
    mode.value = next;
    form.clearErrors();
    requestForm.clearErrors();
    if (window.innerWidth < 1024) {
        nextTick(() => formPanelRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    }
};

const onKeyInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const raw = target.value
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, '')
        .slice(0, 20);
    const formatted = raw.match(/.{1,4}/g)?.join('-') ?? '';
    form.license_key = formatted;
    target.value = formatted;
};

const termsUrl = 'https://exceltax.org/digi-360/licence';

const openTerms = async (event: MouseEvent) => {
    if (!props.status.is_desktop) return;
    event.preventDefault();
    try {
        const response = await fetch('/conditions-utilisation', { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Impossible d’ouvrir les conditions d’utilisation.');
    } catch {
        window.open(termsUrl, '_blank', 'noopener,noreferrer');
    }
};

const submit = () => {
    if (!form.accepted_terms) {
        form.setError('accepted_terms', 'Veuillez accepter les conditions d’utilisation pour continuer.');
        return;
    }
    form.clearErrors('accepted_terms');
    form.post('/activation-licence', { preserveScroll: true });
};

const submitRequest = () => {
    if (!requestForm.accepted_terms) {
        requestForm.setError('accepted_terms', 'Veuillez accepter les conditions d’utilisation pour continuer.');
        return;
    }
    requestForm.clearErrors('accepted_terms');
    requestForm.post('/activation-licence/demande', {
        preserveScroll: true,
        onSuccess: () => {
            requestSent.value = true;
        },
    });
};

const newRequest = () => {
    requestSent.value = false;
    requestForm.reset(
        'company_name',
        'customer_name',
        'customer_phone',
        'customer_whatsapp',
        'customer_email',
        'customer_city',
        'customer_address',
        'notes',
        'accepted_terms',
    );
    requestForm.clearErrors();
};

const revalidate = () => {
    router.post('/activation-licence/revalider', {}, { preserveScroll: true });
};

const clearLocal = () => {
    if (confirm('Effacer l’activation enregistrée sur ce poste ?')) {
        router.post('/activation-licence/effacer', {}, { preserveScroll: true });
    }
};

const whatsappOpen = ref(false);
const whatsappRef = ref<HTMLElement | null>(null);
const phoneDisplay = '+237 681 239 757';
const phoneRaw = '+237681239757';
const whatsappUrl = computed(
    () =>
        `https://wa.me/237681239757?text=${encodeURIComponent(
            'Bonjour, je souhaite demander ma licence gratuitement et recevoir une assistance pour l’activation de l’application.',
        )}`,
);

const copiedPhone = ref(false);
let copyTimer: ReturnType<typeof setTimeout> | undefined;

const copyPhone = async () => {
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(phoneRaw);
        } else {
            const textarea = document.createElement('textarea');
            textarea.value = phoneRaw;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
        }
        copiedPhone.value = true;
        window.$toast?.success('Numéro WhatsApp copié.');
        if (copyTimer) clearTimeout(copyTimer);
        copyTimer = setTimeout(() => (copiedPhone.value = false), 1800);
    } catch {
        window.$toast?.error('Impossible de copier le numéro.');
    }
};

const handlePointerDown = (event: PointerEvent) => {
    if (!whatsappOpen.value) return;
    if (whatsappRef.value && !whatsappRef.value.contains(event.target as Node)) {
        whatsappOpen.value = false;
    }
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && whatsappOpen.value) {
        whatsappOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('pointerdown', handlePointerDown);
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handlePointerDown);
    window.removeEventListener('keydown', handleKeydown);
    if (copyTimer) clearTimeout(copyTimer);
});
</script>

<template>
    <Head title="Activation de la licence" />

    <div class="relative min-h-screen overflow-hidden bg-[#f6f7fb] text-slate-900 antialiased">
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute -top-32 -left-24 h-[28rem] w-[28rem] rounded-full bg-indigo-200/50 blur-3xl"></div>
            <div class="absolute top-1/3 -right-32 h-[26rem] w-[26rem] rounded-full bg-emerald-200/45 blur-3xl"></div>
            <div class="absolute -bottom-40 left-1/3 h-[24rem] w-[24rem] rounded-full bg-violet-200/40 blur-3xl"></div>
        </div>

        <div class="relative mx-auto flex min-h-screen w-full max-w-6xl items-center px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid w-full items-center gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,480px)] lg:gap-12">
                <!-- Panneau d'accueil -->
                <section class="mx-auto w-full max-w-xl lg:mx-0">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-indigo-600 shadow-lg ring-1 shadow-indigo-500/10 ring-slate-200/70"
                        >
                            <AppLogoIcon class="h-7 w-7" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-base font-bold tracking-tight text-slate-900">{{ appName }}</p>
                            <p class="text-xs font-medium text-slate-500">Application desktop</p>
                        </div>
                    </div>

                    <div
                        class="mt-6 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700"
                    >
                        <Sparkles class="h-3.5 w-3.5" />
                        Licence gratuite
                    </div>

                    <h1 class="mt-4 text-3xl leading-tight font-bold tracking-tight text-slate-900 sm:text-4xl">
                        Activez votre application en toute simplicité.
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                        Demandez votre licence gratuitement et recevez votre clé directement de notre équipe.
                    </p>

                    <div
                        class="mt-6 rounded-3xl border border-white bg-white/85 p-5 shadow-xl ring-1 shadow-indigo-500/5 ring-slate-200/60 backdrop-blur sm:p-6"
                    >
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-lg font-bold tracking-tight text-slate-900">Demander votre licence gratuitement</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                    Quelques informations suffisent. Réponse rapide par notre équipe.
                                </p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 active:scale-[0.98]"
                                @click="selectMode('request')"
                            >
                                Demander
                                <ArrowRight class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="mt-5 grid gap-2.5 border-t border-slate-100 pt-5 sm:grid-cols-3">
                            <div class="flex items-center gap-2.5 rounded-2xl bg-slate-50/80 px-3 py-2.5">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm ring-1 ring-slate-200/70"
                                >
                                    <ShieldCheck class="h-4 w-4" />
                                </span>
                                <span class="text-[11px] leading-tight font-semibold text-slate-700">Licence liée à votre poste</span>
                            </div>
                            <div class="flex items-center gap-2.5 rounded-2xl bg-slate-50/80 px-3 py-2.5">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-slate-200/70"
                                >
                                    <LockKeyhole class="h-4 w-4" />
                                </span>
                                <span class="text-[11px] leading-tight font-semibold text-slate-700">Vos données restent locales</span>
                            </div>
                            <div class="flex items-center gap-2.5 rounded-2xl bg-slate-50/80 px-3 py-2.5">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-amber-600 shadow-sm ring-1 ring-slate-200/70"
                                >
                                    <Sparkles class="h-4 w-4" />
                                </span>
                                <span class="text-[11px] leading-tight font-semibold text-slate-700">Assistance WhatsApp incluse</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Carte d'activation -->
                <section
                    ref="formPanelRef"
                    class="mx-auto w-full max-w-xl rounded-3xl border border-white bg-white/90 p-5 shadow-2xl ring-1 shadow-indigo-500/10 ring-slate-200/70 backdrop-blur sm:p-7 lg:mx-0"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold tracking-[0.18em] text-indigo-600 uppercase">Activation</p>
                            <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                                {{ mode === 'request' ? 'Demander votre licence gratuitement' : 'J’ai déjà reçu ma clé' }}
                            </h2>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700"
                        >
                            <ShieldCheck class="h-3.5 w-3.5" />
                            Sécurisé
                        </span>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-1 rounded-2xl bg-slate-100/80 p-1">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-semibold transition-all duration-200"
                            :class="
                                mode === 'request'
                                    ? 'bg-white text-indigo-700 shadow-sm ring-1 ring-slate-200/70'
                                    : 'text-slate-500 hover:text-slate-800'
                            "
                            @click="selectMode('request')"
                        >
                            <Sparkles class="h-4 w-4" />
                            Licence gratuite
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-semibold transition-all duration-200"
                            :class="
                                mode === 'key' ? 'bg-white text-indigo-700 shadow-sm ring-1 ring-slate-200/70' : 'text-slate-500 hover:text-slate-800'
                            "
                            @click="selectMode('key')"
                        >
                            <KeyRound class="h-4 w-4" />
                            J’ai une clé
                        </button>
                    </div>

                    <div
                        v-if="alertMessage && !clockBlocked"
                        class="mt-4 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
                    >
                        <CircleAlert class="mt-0.5 h-4 w-4 shrink-0 text-rose-500" />
                        <p class="text-xs leading-relaxed">{{ alertMessage }}</p>
                    </div>

                    <div
                        v-if="flashSuccessMsg"
                        class="mt-4 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
                    >
                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                        <p class="text-xs leading-relaxed">{{ flashSuccessMsg }}</p>
                    </div>

                    <!-- Demande de licence -->
                    <div v-if="mode === 'request'">
                        <div v-if="requestSent" class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 text-center">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600">
                                <CheckCircle2 class="h-6 w-6" />
                            </span>
                            <h3 class="mt-3 text-base font-bold text-slate-900">Demande envoyée</h3>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                                Notre équipe vous contactera pour vous transmettre votre clé gratuitement.
                            </p>
                            <div class="mt-4 flex flex-col gap-2">
                                <a
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-500 to-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-500/20 transition hover:from-emerald-400 hover:to-green-500"
                                >
                                    <WhatsAppIcon class="h-4 w-4" />
                                    Accélérer via WhatsApp
                                </a>
                                <button
                                    type="button"
                                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                                    @click="newRequest"
                                >
                                    Nouvelle demande
                                </button>
                            </div>
                        </div>

                        <form v-else class="mt-5 space-y-4" @submit.prevent="submitRequest">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="req-company" class="mb-1.5 block text-xs font-semibold text-slate-700">
                                        Entreprise <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <Building2 class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                        <input
                                            id="req-company"
                                            v-model="requestForm.company_name"
                                            :class="iconInputClass"
                                            placeholder="Ex : ACME SARL"
                                            required
                                        />
                                    </div>
                                    <p v-if="requestForm.errors.company_name" class="mt-1.5 text-xs text-rose-600">
                                        {{ requestForm.errors.company_name }}
                                    </p>
                                </div>
                                <div>
                                    <label for="req-name" class="mb-1.5 block text-xs font-semibold text-slate-700">
                                        Responsable <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <UserRound class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                        <input
                                            id="req-name"
                                            v-model="requestForm.customer_name"
                                            :class="iconInputClass"
                                            placeholder="Prénom et nom"
                                            required
                                        />
                                    </div>
                                    <p v-if="requestForm.errors.customer_name" class="mt-1.5 text-xs text-rose-600">
                                        {{ requestForm.errors.customer_name }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="req-phone" class="mb-1.5 block text-xs font-semibold text-slate-700">
                                        Téléphone <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <Phone class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                        <input
                                            id="req-phone"
                                            v-model="requestForm.customer_phone"
                                            :class="iconInputClass"
                                            placeholder="6XX XXX XXX"
                                            required
                                        />
                                    </div>
                                    <p v-if="requestForm.errors.customer_phone" class="mt-1.5 text-xs text-rose-600">
                                        {{ requestForm.errors.customer_phone }}
                                    </p>
                                </div>
                                <div>
                                    <label for="req-whatsapp" class="mb-1.5 block text-xs font-semibold text-slate-700">WhatsApp</label>
                                    <div class="relative">
                                        <WhatsAppIcon class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                        <input
                                            id="req-whatsapp"
                                            v-model="requestForm.customer_whatsapp"
                                            :class="iconInputClass"
                                            placeholder="6XX XXX XXX"
                                        />
                                    </div>
                                    <p v-if="requestForm.errors.customer_whatsapp" class="mt-1.5 text-xs text-rose-600">
                                        {{ requestForm.errors.customer_whatsapp }}
                                    </p>
                                </div>
                            </div>

                            <details class="group rounded-2xl border border-slate-200 bg-slate-50/60">
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-xs font-semibold text-slate-600 transition hover:text-slate-900"
                                >
                                    Informations complémentaires (optionnel)
                                    <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform group-open:rotate-180" />
                                </summary>
                                <div class="space-y-3 border-t border-slate-200/70 px-4 py-4">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="req-email" class="mb-1.5 block text-xs font-semibold text-slate-700">Email</label>
                                            <div class="relative">
                                                <Mail class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                                <input
                                                    id="req-email"
                                                    v-model="requestForm.customer_email"
                                                    type="email"
                                                    :class="iconInputClass"
                                                    placeholder="client@exemple.com"
                                                />
                                            </div>
                                            <p v-if="requestForm.errors.customer_email" class="mt-1.5 text-xs text-rose-600">
                                                {{ requestForm.errors.customer_email }}
                                            </p>
                                        </div>
                                        <div>
                                            <label for="req-city" class="mb-1.5 block text-xs font-semibold text-slate-700">Ville</label>
                                            <div class="relative">
                                                <MapPin
                                                    class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                />
                                                <input
                                                    id="req-city"
                                                    v-model="requestForm.customer_city"
                                                    :class="iconInputClass"
                                                    placeholder="Ex : Douala"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="req-address" class="mb-1.5 block text-xs font-semibold text-slate-700">Adresse</label>
                                        <input
                                            id="req-address"
                                            v-model="requestForm.customer_address"
                                            :class="inputClass"
                                            placeholder="Quartier, rue…"
                                        />
                                    </div>
                                    <div>
                                        <label for="req-notes" class="mb-1.5 block text-xs font-semibold text-slate-700">Message</label>
                                        <textarea
                                            id="req-notes"
                                            v-model="requestForm.notes"
                                            rows="2"
                                            :class="inputClass"
                                            placeholder="Nombre de postes, besoin particulier…"
                                        ></textarea>
                                    </div>
                                </div>
                            </details>

                            <details v-if="!props.status.server_url" class="group rounded-2xl border border-slate-200 bg-slate-50/60">
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-xs font-semibold text-slate-600 transition hover:text-slate-900"
                                >
                                    <span class="inline-flex items-center gap-2">
                                        <Globe class="h-3.5 w-3.5 text-slate-400" />
                                        Serveur de licence (avancé)
                                    </span>
                                    <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform group-open:rotate-180" />
                                </summary>
                                <div class="border-t border-slate-200/70 px-4 py-4">
                                    <input
                                        v-model="requestForm.server_url"
                                        type="url"
                                        placeholder="https://votre-serveur.exemple.com"
                                        :class="inputClass"
                                    />
                                    <p v-if="requestForm.errors.server_url" class="mt-1.5 text-xs text-rose-600">
                                        {{ requestForm.errors.server_url }}
                                    </p>
                                </div>
                            </details>

                            <div>
                                <label class="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-slate-600">
                                    <input v-model="requestForm.accepted_terms" type="checkbox" class="peer sr-only" />
                                    <span
                                        class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded border border-slate-300 bg-white text-transparent transition peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/20"
                                    >
                                        <Check class="h-3 w-3" />
                                    </span>
                                    <span>
                                        J’accepte les
                                        <a
                                            :href="termsUrl"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="font-semibold text-indigo-600 underline decoration-indigo-300 underline-offset-2 transition hover:text-indigo-500"
                                            @click.stop="openTerms"
                                        >
                                            conditions d’utilisation
                                        </a>
                                    </span>
                                </label>
                                <p v-if="requestForm.errors.accepted_terms" class="mt-1.5 text-xs text-rose-600">
                                    {{ requestForm.errors.accepted_terms }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="requestForm.processing"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/25 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <Loader2 v-if="requestForm.processing" class="h-4 w-4 animate-spin" />
                                <Send v-else class="h-4 w-4" />
                                {{ requestForm.processing ? 'Envoi en cours…' : 'Demander ma licence gratuitement' }}
                            </button>
                        </form>
                    </div>

                    <!-- Formulaire clé -->
                    <form v-else class="mt-5 space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="license-key" class="mb-1.5 block text-xs font-semibold text-slate-700">Clé de licence</label>
                            <div class="relative">
                                <KeyRound class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="license-key"
                                    :value="form.license_key"
                                    type="text"
                                    autocomplete="off"
                                    autocapitalize="characters"
                                    spellcheck="false"
                                    placeholder="XXXX-XXXX-XXXX-XXXX-XXXX"
                                    :class="[iconInputClass, 'font-mono tracking-[0.14em] uppercase']"
                                    @input="onKeyInput"
                                />
                            </div>
                            <p v-if="form.errors.license_key" class="mt-1.5 text-xs text-rose-600">{{ form.errors.license_key }}</p>
                            <p class="mt-1.5 text-[11px] text-slate-400">Clé transmise par notre équipe (20 caractères).</p>
                        </div>

                        <details v-if="!props.status.server_url" class="group rounded-2xl border border-slate-200 bg-slate-50/60">
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-xs font-semibold text-slate-600 transition hover:text-slate-900"
                            >
                                <span class="inline-flex items-center gap-2">
                                    <Globe class="h-3.5 w-3.5 text-slate-400" />
                                    Serveur de licence (avancé)
                                </span>
                                <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform group-open:rotate-180" />
                            </summary>
                            <div class="border-t border-slate-200/70 px-4 py-4">
                                <input v-model="form.server_url" type="url" placeholder="https://votre-serveur.exemple.com" :class="inputClass" />
                                <p v-if="form.errors.server_url" class="mt-1.5 text-xs text-rose-600">{{ form.errors.server_url }}</p>
                            </div>
                        </details>

                        <div>
                            <label class="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-slate-600">
                                <input v-model="form.accepted_terms" type="checkbox" class="peer sr-only" />
                                <span
                                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded border border-slate-300 bg-white text-transparent transition peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/20"
                                >
                                    <Check class="h-3 w-3" />
                                </span>
                                <span>
                                    J’accepte les
                                    <a
                                        :href="termsUrl"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-semibold text-indigo-600 underline decoration-indigo-300 underline-offset-2 transition hover:text-indigo-500"
                                        @click.stop="openTerms"
                                    >
                                        conditions d’utilisation
                                    </a>
                                </span>
                            </label>
                            <p v-if="form.errors.accepted_terms" class="mt-1.5 text-xs text-rose-600">
                                {{ form.errors.accepted_terms }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/25 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <KeyRound v-else class="h-4 w-4" />
                            {{ form.processing ? 'Activation en cours…' : 'Activer ma licence' }}
                        </button>

                        <p class="text-center text-[11px] text-slate-400">La clé est liée à ce poste. Ne la partagez pas.</p>
                    </form>

                    <div
                        v-if="props.status.has_local_activation"
                        class="mt-5 flex flex-wrap items-center justify-center gap-2 border-t border-slate-100 pt-4"
                    >
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                            @click="revalidate"
                        >
                            <RefreshCw class="h-3 w-3" />
                            Revalider
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                            @click="clearLocal"
                        >
                            <Trash2 class="h-3 w-3" />
                            Effacer l’activation
                        </button>
                    </div>

                    <p class="mt-5 text-center text-[11px] text-slate-400">
                        Besoin d’aide ?
                        <button type="button" class="font-semibold text-emerald-600 transition hover:text-emerald-500" @click="whatsappOpen = true">
                            Écrivez-nous sur WhatsApp
                        </button>
                    </p>
                </section>
            </div>
        </div>

        <!-- Modal blocage licence -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="licenseBlocked"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/45 px-4 py-6 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-label="Licence bloquée"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl border border-white bg-white text-slate-900 shadow-2xl shadow-slate-900/20">
                    <div class="border-b border-rose-100 bg-gradient-to-r from-rose-50 to-orange-50/60 px-6 py-5">
                        <div class="flex items-start gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
                                <ShieldCheck class="h-6 w-6" />
                            </span>
                            <div>
                                <p class="text-[11px] font-bold tracking-[0.18em] text-rose-600 uppercase">Licence</p>
                                <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900">{{ licenseBlockTitle }}</h2>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                    L’application reste bloquée tant que la licence n’est pas régularisée.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 px-6 py-5">
                        <div class="rounded-2xl border border-rose-100 bg-rose-50/70 px-4 py-3 text-sm text-rose-800">
                            <p class="text-xs leading-relaxed">{{ licenseBlockMessage }}</p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-900">Contactez le fournisseur</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                Pour renouveler votre licence ou obtenir de l’aide, contactez-nous sur WhatsApp.
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-emerald-500 to-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-500/20 transition hover:from-emerald-400 hover:to-green-500"
                                >
                                    <WhatsAppIcon class="h-4 w-4" />
                                    Contacter sur WhatsApp
                                </a>
                                <a
                                    :href="`tel:${phoneRaw}`"
                                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                >
                                    <Phone class="h-4 w-4" />
                                    {{ phoneDisplay }}
                                </a>
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex flex-col gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-[11px] text-slate-400">Après régularisation, cliquez sur « Vérifier à nouveau ».</p>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="checkingClock"
                            @click="recheckClock"
                        >
                            <Loader2 v-if="checkingClock" class="h-4 w-4 animate-spin" />
                            <RefreshCw v-else class="h-4 w-4" />
                            {{ checkingClock ? 'Vérification…' : 'Vérifier à nouveau' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- Modal horloge système -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="clockBlocked"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/45 px-4 py-6 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-label="Date et heure incorrectes"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl border border-white bg-white text-slate-900 shadow-2xl shadow-slate-900/20">
                    <div class="border-b border-amber-100 bg-gradient-to-r from-amber-50 to-orange-50/60 px-6 py-5">
                        <div class="flex items-start gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-600">
                                <Clock class="h-6 w-6" />
                            </span>
                            <div>
                                <p class="text-[11px] font-bold tracking-[0.18em] text-amber-600 uppercase">Vérification système</p>
                                <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900">Réglez la date et l’heure</h2>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                    L’application ne peut pas s’ouvrir tant que l’horloge de cet ordinateur n’est pas correcte.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 px-6 py-5">
                        <div class="rounded-2xl border border-amber-100 bg-amber-50/70 px-4 py-3 text-sm text-amber-800">
                            <p class="text-xs leading-relaxed">{{ clockMessage }}</p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Heure détectée sur cet ordinateur</p>
                            <p class="mt-1 text-base font-semibold text-slate-900">{{ systemTimeLabel || 'Date invalide' }}</p>
                        </div>

                        <ol class="space-y-1.5 text-xs leading-relaxed text-slate-500">
                            <li>1. Ouvrez les paramètres de date et heure de votre ordinateur.</li>
                            <li>2. Corrigez la date et l’heure (ou activez le réglage automatique).</li>
                            <li>3. Cliquez sur « Vérifier à nouveau ».</li>
                        </ol>
                    </div>

                    <div class="flex flex-col gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 sm:flex-row sm:items-center sm:justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="checkingClock"
                            @click="recheckClock"
                        >
                            <Loader2 v-if="checkingClock" class="h-4 w-4 animate-spin" />
                            <RefreshCw v-else class="h-4 w-4" />
                            {{ checkingClock ? 'Vérification…' : 'Vérifier à nouveau' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- Bulle WhatsApp fixe -->
        <div ref="whatsappRef" class="fixed right-4 bottom-4 z-50 flex flex-col items-end gap-3 sm:right-6 sm:bottom-6">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="translate-y-2 scale-95 opacity-0"
                enter-to-class="translate-y-0 scale-100 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 scale-100 opacity-100"
                leave-to-class="translate-y-2 scale-95 opacity-0"
            >
                <div
                    v-if="whatsappOpen"
                    role="dialog"
                    aria-label="Assistance WhatsApp"
                    class="w-[min(92vw,340px)] overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-2xl shadow-slate-900/20"
                >
                    <div class="relative bg-gradient-to-r from-emerald-500 to-green-600 px-4 py-3.5 text-white">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                                    <WhatsAppIcon class="h-5 w-5" />
                                </span>
                                <div>
                                    <p class="text-sm font-bold">Assistance &amp; licence gratuite</p>
                                    <p class="text-[11px] text-emerald-50/90">Réponse rapide sur WhatsApp</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="rounded-lg p-1 text-white/80 transition hover:bg-white/15 hover:text-white"
                                aria-label="Fermer l’assistance WhatsApp"
                                @click="whatsappOpen = false"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="space-y-4 p-4">
                        <p class="text-xs leading-relaxed text-slate-600">
                            Demandez votre licence gratuitement ou obtenez de l’aide pour activer votre application.
                        </p>

                        <ul class="space-y-1.5 text-xs text-slate-600">
                            <li class="flex items-center gap-2">
                                <span class="flex h-4 w-4 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                    <Check class="h-2.5 w-2.5" />
                                </span>
                                Licence gratuite
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="flex h-4 w-4 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                    <Check class="h-2.5 w-2.5" />
                                </span>
                                Aide à l’activation sur votre poste
                            </li>
                        </ul>

                        <a
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-500 to-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-500/20 transition hover:from-emerald-400 hover:to-green-500 active:scale-[0.99]"
                        >
                            <WhatsAppIcon class="h-4 w-4" />
                            Demander ma licence gratuitement
                        </a>

                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Ou par téléphone / WhatsApp</p>
                                <a
                                    :href="`tel:${phoneRaw}`"
                                    class="block truncate text-sm font-bold text-slate-800 transition hover:text-emerald-600"
                                >
                                    {{ phoneDisplay }}
                                </a>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-emerald-200 hover:text-emerald-600"
                                :aria-label="copiedPhone ? 'Numéro copié' : 'Copier le numéro'"
                                :title="copiedPhone ? 'Numéro copié' : 'Copier le numéro'"
                                @click="copyPhone"
                            >
                                <Check v-if="copiedPhone" class="h-3.5 w-3.5 text-emerald-600" />
                                <Copy v-else class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>

            <button
                type="button"
                class="relative flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-green-600 text-white shadow-xl shadow-emerald-500/30 transition-transform duration-200 hover:scale-105 active:scale-95"
                :aria-expanded="whatsappOpen"
                aria-label="Assistance WhatsApp"
                @click="whatsappOpen = !whatsappOpen"
            >
                <span v-if="!whatsappOpen" class="absolute inset-0 -z-10 animate-ping rounded-full bg-emerald-400/30"></span>
                <span class="absolute -top-0.5 -right-0.5 h-3.5 w-3.5 rounded-full border-2 border-white bg-emerald-300"></span>
                <X v-if="whatsappOpen" class="h-6 w-6" />
                <WhatsAppIcon v-else class="h-7 w-7" />
            </button>
        </div>
    </div>
</template>
