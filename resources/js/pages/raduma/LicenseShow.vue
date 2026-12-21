<script setup lang="ts">
import RadumaShell from '@/components/raduma/RadumaShell.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Ban,
    Building2,
    CalendarDays,
    Check,
    ChevronDown,
    CircleCheck,
    Copy,
    Eye,
    EyeOff,
    Globe,
    History,
    Info,
    KeyRound,
    Laptop,
    Mail,
    MapPin,
    MessageCircle,
    Monitor,
    Phone,
    RefreshCw,
    RotateCcw,
    Search,
    Settings2,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    UserRound,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

type Activation = {
    id: string;
    device_id_hash: string;
    device_name: string | null;
    os_username: string | null;
    os_name: string | null;
    os_version: string | null;
    app_version: string | null;
    ip_address: string | null;
    user_agent: string | null;
    timezone: string | null;
    locale: string | null;
    machine_info: Record<string, unknown> | null;
    status: string;
    is_suspect: boolean;
    suspect_reason: string | null;
    activated_at: string | null;
    last_seen_at: string | null;
    last_validated_at: string | null;
    revoked_at: string | null;
};

type Log = {
    id: string;
    action: string;
    result: string;
    message: string | null;
    device_name: string | null;
    os_username: string | null;
    os_name: string | null;
    os_version: string | null;
    app_version: string | null;
    ip_address: string | null;
    user_agent: string | null;
    timezone: string | null;
    locale: string | null;
    metadata: Record<string, unknown> | null;
    created_at: string | null;
};

type License = {
    id: string;
    key: string | null;
    customer_name: string;
    customer_phone: string | null;
    customer_whatsapp: string | null;
    customer_email: string | null;
    company_name: string | null;
    customer_address: string | null;
    customer_city: string | null;
    type: 'lifetime' | 'annual';
    starts_at: string | null;
    expires_at: string | null;
    max_devices: number;
    status: 'active' | 'revoked' | 'suspended' | 'pending';
    notes: string | null;
    last_validated_at: string | null;
    created_at: string | null;
    active_activations_count: number;
    suspect_activations_count: number;
    is_expired: boolean;
    activations: Activation[];
};

type TabKey = 'overview' | 'devices' | 'logs';
type DeviceFilter = 'all' | 'active' | 'suspect' | 'revoked';
type ResultFilter = 'all' | 'success' | 'suspect' | 'failed';

const props = defineProps<{
    license: License;
    logs: Log[];
    graceDays: number;
    generatedKey?: string | null;
}>();

const activeTab = ref<TabKey>('overview');
const showKey = ref(!!props.generatedKey);
const copiedKey = ref(false);
const copiedGenerated = ref(false);
const deviceFilter = ref<DeviceFilter>('all');
const deviceSearch = ref('');
const logResultFilter = ref<ResultFilter>('all');
const logSearch = ref('');
let copyTimer: ReturnType<typeof setTimeout> | undefined;
let generatedTimer: ReturnType<typeof setTimeout> | undefined;

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400';

const form = useForm({
    customer_name: props.license.customer_name,
    customer_phone: props.license.customer_phone ?? '',
    customer_whatsapp: props.license.customer_whatsapp ?? '',
    customer_email: props.license.customer_email ?? '',
    company_name: props.license.company_name ?? '',
    customer_address: props.license.customer_address ?? '',
    customer_city: props.license.customer_city ?? '',
    type: props.license.type,
    starts_at: props.license.starts_at ? props.license.starts_at.slice(0, 16) : '',
    expires_at: props.license.expires_at ? props.license.expires_at.slice(0, 16) : '',
    max_devices: props.license.max_devices,
    status: props.license.status,
    notes: props.license.notes ?? '',
});

watch(
    () => form.type,
    (type) => {
        if (type === 'lifetime') form.expires_at = '';
    },
);

const statusMeta: Record<string, { label: string; pill: string; dot: string }> = {
    active: { label: 'Active', pill: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', dot: 'bg-emerald-500' },
    pending: { label: 'En attente', pill: 'bg-sky-50 text-sky-700 ring-sky-600/20', dot: 'bg-sky-500' },
    suspended: { label: 'Suspendue', pill: 'bg-amber-50 text-amber-700 ring-amber-600/20', dot: 'bg-amber-500' },
    revoked: { label: 'Révoquée', pill: 'bg-slate-100 text-slate-600 ring-slate-500/20', dot: 'bg-slate-400' },
};

const licenseStatusInfo = computed(() => {
    if (props.license.status === 'active' && props.license.is_expired) {
        return { label: 'Expirée', pill: 'bg-rose-50 text-rose-700 ring-rose-600/20', dot: 'bg-rose-500' };
    }
    return statusMeta[props.license.status] ?? statusMeta.active;
});

const resultMeta: Record<string, { label: string; pill: string; dot: string }> = {
    success: { label: 'Succès', pill: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', dot: 'bg-emerald-500' },
    suspect: { label: 'Suspect', pill: 'bg-amber-50 text-amber-700 ring-amber-600/20', dot: 'bg-amber-500' },
    failed: { label: 'Échec', pill: 'bg-rose-50 text-rose-700 ring-rose-600/20', dot: 'bg-rose-500' },
};

const resultInfo = (result: string) =>
    resultMeta[result] ?? { label: result, pill: 'bg-slate-100 text-slate-600 ring-slate-500/20', dot: 'bg-slate-400' };

const deviceStatusMeta: Record<string, { label: string; pill: string; dot: string }> = {
    active: { label: 'Actif', pill: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', dot: 'bg-emerald-500' },
    revoked: { label: 'Révoqué', pill: 'bg-rose-50 text-rose-700 ring-rose-600/20', dot: 'bg-rose-500' },
    deactivated: { label: 'Désactivé', pill: 'bg-slate-100 text-slate-600 ring-slate-500/20', dot: 'bg-slate-400' },
};

const deviceStatusInfo = (status: string) =>
    deviceStatusMeta[status] ?? { label: status, pill: 'bg-amber-50 text-amber-700 ring-amber-600/20', dot: 'bg-amber-500' };

const actionLabel = (action: string) => ({ activate: 'Activation', validate: 'Validation', deactivate: 'Désactivation' })[action] ?? action;

const normalize = (value: string) =>
    value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');

const fmtDateTime = (value?: string | null) => {
    if (!value) return '—';
    const d = new Date(value.replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return value;
    return d.toLocaleString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const fmtDate = (value?: string | null) => {
    if (!value) return '—';
    const d = new Date(value.replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return value;
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
};

const initials = (name: string) => {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    return (
        parts
            .slice(0, 2)
            .map((part) => part[0]?.toUpperCase() ?? '')
            .join('') || '?'
    );
};

const seatPercent = computed(() =>
    Math.min(100, Math.round((props.license.active_activations_count / Math.max(1, props.license.max_devices)) * 100)),
);

const tabItems = computed(() => [
    { key: 'overview' as TabKey, label: 'Vue d’ensemble', icon: Settings2, count: null as number | null },
    { key: 'devices' as TabKey, label: 'Appareils', icon: Monitor, count: props.license.activations.length },
    { key: 'logs' as TabKey, label: 'Journal', icon: History, count: props.logs.length },
]);

const filteredActivations = computed(() => {
    const term = normalize(deviceSearch.value.trim());

    return props.license.activations.filter((a) => {
        if (deviceFilter.value === 'active' && a.status !== 'active') return false;
        if (deviceFilter.value === 'suspect' && !a.is_suspect) return false;
        if (deviceFilter.value === 'revoked' && a.status === 'active') return false;
        if (!term) return true;

        const haystack = normalize(
            [
                a.device_name,
                a.os_username,
                a.os_name,
                a.os_version,
                a.app_version,
                a.ip_address,
                a.timezone,
                a.locale,
                a.machine_info ? JSON.stringify(a.machine_info) : '',
            ]
                .filter(Boolean)
                .join(' '),
        );

        return haystack.includes(term);
    });
});

const deviceFilterTabs = computed(() => [
    { key: 'all' as DeviceFilter, label: 'Tous', count: props.license.activations.length },
    { key: 'active' as DeviceFilter, label: 'Actifs', count: props.license.activations.filter((a) => a.status === 'active').length },
    { key: 'suspect' as DeviceFilter, label: 'Suspects', count: props.license.activations.filter((a) => a.is_suspect).length },
    { key: 'revoked' as DeviceFilter, label: 'Révoqués', count: props.license.activations.filter((a) => a.status !== 'active').length },
]);

const logResultCounts = computed(() => {
    const counts: Record<ResultFilter, number> = { all: props.logs.length, success: 0, suspect: 0, failed: 0 };
    for (const log of props.logs) {
        if (log.result === 'success' || log.result === 'suspect' || log.result === 'failed') {
            counts[log.result] += 1;
        }
    }
    return counts;
});

const logResultTabs = computed(() => [
    { key: 'all' as ResultFilter, label: 'Tous', count: logResultCounts.value.all },
    { key: 'success' as ResultFilter, label: 'Succès', count: logResultCounts.value.success },
    { key: 'suspect' as ResultFilter, label: 'Suspects', count: logResultCounts.value.suspect },
    { key: 'failed' as ResultFilter, label: 'Échecs', count: logResultCounts.value.failed },
]);

const filteredLogs = computed(() => {
    const term = normalize(logSearch.value.trim());

    return props.logs.filter((log) => {
        if (logResultFilter.value !== 'all' && log.result !== logResultFilter.value) return false;
        if (!term) return true;

        const haystack = normalize(
            [
                log.action,
                log.result,
                log.message,
                log.device_name,
                log.os_username,
                log.os_name,
                log.os_version,
                log.app_version,
                log.ip_address,
                log.timezone,
                log.locale,
            ]
                .filter(Boolean)
                .join(' '),
        );

        return haystack.includes(term);
    });
});

const hasLogFilters = computed(() => logResultFilter.value !== 'all' || logSearch.value.trim() !== '');
const resetLogFilters = () => {
    logResultFilter.value = 'all';
    logSearch.value = '';
};

const shortHash = (hash: string) => {
    if (!hash) return '—';
    return hash.length > 24 ? `${hash.slice(0, 12)}…${hash.slice(-8)}` : hash;
};

const prettyJson = (value: unknown) => {
    try {
        return JSON.stringify(value, null, 2);
    } catch {
        return String(value);
    }
};

const save = () => {
    form.put(`/raduma/licenses/${props.license.id}`, {
        preserveScroll: true,
        onSuccess: () => window.$toast?.success('Licence mise à jour.'),
    });
};

const revokeLicense = () => {
    if (confirm('Révoquer cette licence ? Les postes seront bloqués à la prochaine validation.')) {
        router.post(`/raduma/licenses/${props.license.id}/revoke`, {}, { preserveScroll: true });
    }
};

const restoreLicense = () => {
    router.post(`/raduma/licenses/${props.license.id}/restore`, {}, { preserveScroll: true });
};

const revokeActivation = (id: string) => {
    if (confirm('Révoquer cet appareil ? Il sera bloqué à la prochaine validation.')) {
        router.post(`/raduma/licenses/${props.license.id}/activations/${id}/revoke`, {}, { preserveScroll: true });
    }
};

const restoreActivation = (id: string) => {
    router.post(`/raduma/licenses/${props.license.id}/activations/${id}/restore`, {}, { preserveScroll: true });
};

const fallbackCopy = (text: string) => {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
};

const copyToClipboard = async (text: string) => {
    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(text);
    } else {
        fallbackCopy(text);
    }
};

const copyKey = async () => {
    if (!props.license.key) return;
    try {
        await copyToClipboard(props.license.key);
        copiedKey.value = true;
        window.$toast?.success('Clé de licence copiée.');
        if (copyTimer) clearTimeout(copyTimer);
        copyTimer = setTimeout(() => (copiedKey.value = false), 1800);
    } catch {
        window.$toast?.error('Impossible de copier la clé.');
    }
};

const copyGeneratedKey = async () => {
    if (!props.generatedKey) return;
    try {
        await copyToClipboard(props.generatedKey);
        copiedGenerated.value = true;
        window.$toast?.success('Clé de licence copiée.');
        if (generatedTimer) clearTimeout(generatedTimer);
        generatedTimer = setTimeout(() => (copiedGenerated.value = false), 1800);
    } catch {
        window.$toast?.error('Impossible de copier la clé.');
    }
};

const goToDevices = (filter: DeviceFilter = 'all') => {
    deviceFilter.value = filter;
    activeTab.value = 'devices';
};

const goToLogs = (filter: ResultFilter = 'all') => {
    logResultFilter.value = filter;
    activeTab.value = 'logs';
};

onBeforeUnmount(() => {
    if (copyTimer) clearTimeout(copyTimer);
    if (generatedTimer) clearTimeout(generatedTimer);
});
</script>

<template>
    <Head :title="`Licence - ${props.license.customer_name}`" />
    <RadumaShell>
        <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
            <Link
                href="/raduma/licenses"
                class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 transition hover:bg-white hover:text-slate-900"
            >
                <ArrowLeft class="h-3.5 w-3.5" />
                Toutes les licences
            </Link>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700">{{ props.license.customer_name }}</span>
        </div>

        <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 shadow-sm backdrop-blur">
            <div class="relative p-5 sm:p-6">
                <div
                    class="pointer-events-none absolute -top-16 -right-10 h-44 w-44 rounded-full bg-gradient-to-br from-indigo-100/80 to-violet-100/50 blur-2xl"
                ></div>

                <div class="relative flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="flex min-w-0 items-start gap-4">
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-bold text-white shadow-lg ring-1 shadow-indigo-500/25 ring-black/5"
                        >
                            {{ initials(props.license.customer_name) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ props.license.customer_name }}</h1>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                                    :class="licenseStatusInfo.pill"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="licenseStatusInfo.dot"></span>
                                    {{ licenseStatusInfo.label }}
                                </span>
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200 ring-inset"
                                >
                                    <KeyRound class="h-3 w-3" />
                                    {{ props.license.type === 'lifetime' ? 'À vie' : 'Annuelle' }}
                                </span>
                                <span
                                    v-if="props.license.is_expired && props.license.status !== 'revoked'"
                                    class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 ring-1 ring-rose-600/20 ring-inset"
                                >
                                    Expirée
                                </span>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-slate-600">
                                <span v-if="props.license.company_name" class="inline-flex items-center gap-1.5">
                                    <Building2 class="h-4 w-4 text-slate-400" />
                                    {{ props.license.company_name }}
                                </span>
                                <span
                                    v-if="props.license.customer_city || props.license.customer_address"
                                    class="inline-flex items-center gap-1.5 text-xs text-slate-500"
                                >
                                    <MapPin class="h-3.5 w-3.5 text-slate-400" />
                                    {{ [props.license.customer_city, props.license.customer_address].filter(Boolean).join(' · ') }}
                                </span>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500">
                                <a
                                    v-if="props.license.customer_phone"
                                    :href="`tel:${props.license.customer_phone}`"
                                    class="inline-flex items-center gap-1.5 transition hover:text-indigo-700"
                                >
                                    <Phone class="h-3.5 w-3.5 text-slate-400" />
                                    {{ props.license.customer_phone }}
                                </a>
                                <span v-if="props.license.customer_whatsapp" class="inline-flex items-center gap-1.5">
                                    <MessageCircle class="h-3.5 w-3.5 text-slate-400" />
                                    WA : {{ props.license.customer_whatsapp }}
                                </span>
                                <a
                                    v-if="props.license.customer_email"
                                    :href="`mailto:${props.license.customer_email}`"
                                    class="inline-flex items-center gap-1.5 transition hover:text-indigo-700"
                                >
                                    <Mail class="h-3.5 w-3.5 text-slate-400" />
                                    {{ props.license.customer_email }}
                                </a>
                                <span
                                    v-if="!props.license.customer_phone && !props.license.customer_whatsapp && !props.license.customer_email"
                                    class="inline-flex items-center gap-1.5 text-slate-400"
                                >
                                    <Info class="h-3.5 w-3.5" />
                                    Aucun contact renseigné
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <button
                            v-if="props.license.status !== 'revoked'"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 shadow-sm transition hover:border-rose-300 hover:bg-rose-50"
                            @click="revokeLicense"
                        >
                            <Ban class="h-3.5 w-3.5" />
                            Révoquer la licence
                        </button>
                        <button
                            v-else
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50"
                            @click="restoreLicense"
                        >
                            <CircleCheck class="h-3.5 w-3.5" />
                            Réactiver la licence
                        </button>
                    </div>
                </div>
            </div>

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-1 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
            >
                <div v-if="props.generatedKey" class="border-t border-emerald-200/70 bg-gradient-to-r from-emerald-50 to-teal-50 px-5 py-4 sm:px-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                                <Sparkles class="h-4 w-4" />
                            </span>
                            <div>
                                <div class="text-sm font-semibold text-emerald-900">Clé de licence générée</div>
                                <div class="text-xs text-emerald-700">À transmettre au client après validation.</div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <code
                                class="rounded-lg border border-emerald-200 bg-white px-3 py-2 text-sm font-bold tracking-wide text-emerald-900 shadow-sm"
                                >{{ props.generatedKey }}</code
                            >
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800"
                                @click="copyGeneratedKey"
                            >
                                <Check v-if="copiedGenerated" class="h-3.5 w-3.5" />
                                <Copy v-else class="h-3.5 w-3.5" />
                                {{ copiedGenerated ? 'Copié' : 'Copier' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <button
                type="button"
                class="flex items-start gap-4 rounded-2xl border border-slate-200/80 bg-white/90 p-4 text-left shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
                @click="goToDevices('all')"
            >
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100 ring-inset"
                >
                    <Monitor class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Postes utilisés</span>
                    <span class="mt-0.5 block text-xl font-bold tracking-tight text-slate-900">
                        {{ props.license.active_activations_count }}
                        <span class="text-sm font-normal text-slate-400">/ {{ props.license.max_devices }}</span>
                    </span>
                    <span class="mt-2 block h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <span
                            class="block h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 transition-all duration-300"
                            :style="{ width: `${seatPercent}%` }"
                        ></span>
                    </span>
                </span>
            </button>

            <button
                type="button"
                class="flex items-start gap-4 rounded-2xl border bg-white/90 p-4 text-left shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:shadow-md"
                :class="
                    props.license.suspect_activations_count > 0
                        ? 'border-amber-200 hover:border-amber-300'
                        : 'border-slate-200/80 hover:border-slate-300'
                "
                @click="goToDevices('suspect')"
            >
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset"
                    :class="
                        props.license.suspect_activations_count > 0
                            ? 'bg-amber-50 text-amber-600 ring-amber-100'
                            : 'bg-slate-50 text-slate-400 ring-slate-100'
                    "
                >
                    <ShieldAlert class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Appareils suspects</span>
                    <span
                        class="mt-0.5 block text-xl font-bold tracking-tight"
                        :class="props.license.suspect_activations_count > 0 ? 'text-amber-700' : 'text-slate-900'"
                    >
                        {{ props.license.suspect_activations_count }}
                    </span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">
                        {{ props.license.suspect_activations_count > 0 ? 'Cliquez pour examiner les postes' : 'Aucune anomalie détectée' }}
                    </span>
                </span>
            </button>

            <button
                type="button"
                class="flex items-start gap-4 rounded-2xl border border-slate-200/80 bg-white/90 p-4 text-left shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md"
                @click="goToLogs('all')"
            >
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100 ring-inset">
                    <History class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Dernière validation</span>
                    <span class="mt-0.5 block truncate text-sm font-bold text-slate-900">{{ fmtDateTime(props.license.last_validated_at) }}</span>
                    <span class="mt-0.5 block text-[11px] text-slate-500"
                        >{{ props.logs.length }} événement{{ props.logs.length > 1 ? 's' : '' }} journalisé{{
                            props.logs.length > 1 ? 's' : ''
                        }}</span
                    >
                </span>
            </button>

            <div class="flex items-start gap-4 rounded-2xl border border-slate-200/80 bg-white/90 p-4 shadow-sm backdrop-blur">
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 ring-inset"
                >
                    <ShieldCheck class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Grâce hors ligne</span>
                    <span class="mt-0.5 block text-xl font-bold tracking-tight text-slate-900">{{ props.graceDays }} jours</span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">Revalidation en ligne requise au-delà.</span>
                </span>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-1 overflow-x-auto rounded-xl bg-slate-100/80 p-1">
            <button
                v-for="tab in tabItems"
                :key="tab.key"
                type="button"
                class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition-all duration-150"
                :class="activeTab === tab.key ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-500 hover:text-slate-800'"
                @click="activeTab = tab.key"
            >
                <component :is="tab.icon" class="h-3.5 w-3.5" />
                {{ tab.label }}
                <span
                    v-if="tab.count !== null"
                    class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                    :class="activeTab === tab.key ? 'bg-slate-100 text-slate-600' : 'bg-white/70 text-slate-500'"
                >
                    {{ tab.count }}
                </span>
            </button>
        </div>

        <div v-if="activeTab === 'overview'" class="mt-5 grid gap-5 lg:grid-cols-5">
            <div class="space-y-5 lg:col-span-2">
                <div class="rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-sm backdrop-blur">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <KeyRound class="h-4 w-4 text-indigo-500" />
                            Clé de licence
                        </h2>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-slate-500 uppercase"
                            >Confidentiel</span
                        >
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3">
                        <div class="flex items-center gap-2">
                            <code class="min-w-0 flex-1 truncate font-mono text-xs font-semibold tracking-wider text-slate-800">
                                {{ showKey ? props.license.key || '—' : '••••-••••-••••-••••-••••' }}
                            </code>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-indigo-200 hover:text-indigo-700"
                                :aria-label="showKey ? 'Masquer la clé' : 'Afficher la clé'"
                                :title="showKey ? 'Masquer la clé' : 'Afficher la clé'"
                                @click="showKey = !showKey"
                            >
                                <EyeOff v-if="showKey" class="h-3.5 w-3.5" />
                                <Eye v-else class="h-3.5 w-3.5" />
                            </button>
                            <button
                                v-if="props.license.key"
                                type="button"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-indigo-200 hover:text-indigo-700"
                                :aria-label="copiedKey ? 'Clé copiée' : 'Copier la clé'"
                                :title="copiedKey ? 'Clé copiée' : 'Copier la clé'"
                                @click="copyKey"
                            >
                                <Check v-if="copiedKey" class="h-3.5 w-3.5 text-emerald-600" />
                                <Copy v-else class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    <dl class="mt-4 space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-3">
                            <dt class="text-slate-500">Type de licence</dt>
                            <dd class="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                                <Sparkles v-if="props.license.type === 'lifetime'" class="h-3.5 w-3.5 text-violet-500" />
                                <CalendarDays v-else class="h-3.5 w-3.5 text-sky-500" />
                                {{ props.license.type === 'lifetime' ? 'À vie' : 'Annuelle' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-3">
                            <dt class="text-slate-500">Début</dt>
                            <dd class="font-medium text-slate-800">{{ fmtDateTime(props.license.starts_at) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-3">
                            <dt class="text-slate-500">Expiration</dt>
                            <dd class="font-medium" :class="props.license.is_expired ? 'text-rose-600' : 'text-slate-800'">
                                {{ props.license.type === 'lifetime' ? 'Aucune' : fmtDateTime(props.license.expires_at) }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-3">
                            <dt class="text-slate-500">Créée le</dt>
                            <dd class="font-medium text-slate-800">{{ fmtDate(props.license.created_at) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-slate-500">Dernière validation</dt>
                            <dd class="font-medium text-slate-800">{{ fmtDateTime(props.license.last_validated_at) }}</dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="flex items-start gap-3 rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50/80 to-violet-50/60 p-4 text-xs text-indigo-900/80"
                >
                    <Info class="mt-0.5 h-4 w-4 shrink-0 text-indigo-500" />
                    <p class="leading-relaxed">
                        Le poste desktop doit revalider la licence en ligne. En cas d’indisponibilité du serveur, une grâce de
                        <strong class="font-semibold text-indigo-900"> {{ props.graceDays }} jours </strong>
                        s’applique avant blocage. Une licence révoquée ou suspendue bloque immédiatement le poste.
                    </p>
                </div>
            </div>

            <div class="lg:col-span-3">
                <div class="rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-sm backdrop-blur sm:p-6">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <Settings2 class="h-4 w-4 text-indigo-500" />
                                Modifier la licence
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">Informations client, durée, postes autorisés et statut.</p>
                        </div>
                    </div>

                    <form class="space-y-5" @submit.prevent="save">
                        <div>
                            <h3 class="mb-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Client</h3>
                            <div class="space-y-3">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700"
                                            >Nom du client <span class="text-rose-500">*</span></label
                                        >
                                        <input v-model="form.customer_name" :class="inputClass" required />
                                        <p v-if="form.errors.customer_name" class="mt-1 text-xs text-rose-600">{{ form.errors.customer_name }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Société</label>
                                        <input v-model="form.company_name" :class="inputClass" />
                                    </div>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Téléphone</label>
                                        <input v-model="form.customer_phone" :class="inputClass" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">WhatsApp</label>
                                        <input v-model="form.customer_whatsapp" :class="inputClass" />
                                    </div>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Email</label>
                                        <input v-model="form.customer_email" type="email" :class="inputClass" />
                                        <p v-if="form.errors.customer_email" class="mt-1 text-xs text-rose-600">{{ form.errors.customer_email }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Ville</label>
                                        <input v-model="form.customer_city" :class="inputClass" />
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Adresse</label>
                                    <input v-model="form.customer_address" :class="inputClass" />
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-5">
                            <h3 class="mb-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Licence</h3>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Type</label>
                                    <div class="relative">
                                        <select v-model="form.type" class="appearance-none pr-9" :class="inputClass">
                                            <option value="lifetime">À vie</option>
                                            <option value="annual">Annuelle</option>
                                        </select>
                                        <ChevronDown class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Postes max</label>
                                    <input v-model.number="form.max_devices" type="number" min="1" max="1000" :class="inputClass" />
                                    <p v-if="form.errors.max_devices" class="mt-1 text-xs text-rose-600">{{ form.errors.max_devices }}</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Statut</label>
                                    <div class="relative">
                                        <select v-model="form.status" class="appearance-none pr-9" :class="inputClass">
                                            <option value="pending">En attente</option>
                                            <option value="active">Active</option>
                                            <option value="suspended">Suspendue</option>
                                            <option value="revoked">Révoquée</option>
                                        </select>
                                        <ChevronDown class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Début</label>
                                    <input v-model="form.starts_at" type="datetime-local" :class="inputClass" />
                                    <p v-if="form.errors.starts_at" class="mt-1 text-xs text-rose-600">{{ form.errors.starts_at }}</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                                        Expiration
                                        <span v-if="form.type === 'annual'" class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.expires_at"
                                        type="datetime-local"
                                        :class="inputClass"
                                        :disabled="form.type === 'lifetime'"
                                        :required="form.type === 'annual'"
                                    />
                                    <p v-if="form.errors.expires_at" class="mt-1 text-xs text-rose-600">{{ form.errors.expires_at }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-5">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Notes internes</label>
                            <textarea
                                v-model="form.notes"
                                rows="3"
                                :class="inputClass"
                                placeholder="Notes sur le client, la vente ou l’installation…"
                            ></textarea>
                        </div>

                        <div
                            v-if="Object.keys(form.errors).length > 0"
                            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700"
                        >
                            <p class="mb-1 font-semibold">Merci de corriger les erreurs suivantes :</p>
                            <ul class="list-inside list-disc space-y-0.5">
                                <li v-for="(err, key) in form.errors" :key="key">{{ err }}</li>
                            </ul>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <RefreshCw v-if="form.processing" class="h-4 w-4 animate-spin" />
                                <Check v-else class="h-4 w-4" />
                                {{ form.processing ? 'Enregistrement…' : 'Enregistrer les modifications' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div v-else-if="activeTab === 'devices'" class="mt-5">
            <div class="rounded-2xl border border-slate-200/80 bg-white/95 shadow-sm backdrop-blur">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-1 overflow-x-auto">
                        <button
                            v-for="tab in deviceFilterTabs"
                            :key="tab.key"
                            type="button"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                            :class="
                                deviceFilter === tab.key
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                            "
                            @click="deviceFilter = tab.key"
                        >
                            {{ tab.label }}
                            <span
                                class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                                :class="deviceFilter === tab.key ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-500'"
                            >
                                {{ tab.count }}
                            </span>
                        </button>
                    </div>

                    <div class="relative sm:w-64">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="deviceSearch"
                            type="search"
                            placeholder="Rechercher un appareil, IP…"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pr-3 pl-9 text-xs text-slate-900 transition outline-none placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                            aria-label="Rechercher un appareil"
                        />
                    </div>
                </div>

                <div v-if="filteredActivations.length > 0" class="grid gap-4 p-4 lg:grid-cols-2">
                    <article
                        v-for="a in filteredActivations"
                        :key="a.id"
                        class="rounded-2xl border p-4 shadow-sm transition hover:shadow-md sm:p-5"
                        :class="a.is_suspect ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200 bg-white'"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset"
                                    :class="
                                        a.is_suspect ? 'bg-amber-100 text-amber-700 ring-amber-200' : 'bg-slate-100 text-slate-600 ring-slate-200'
                                    "
                                >
                                    <Laptop class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <h3 class="truncate text-sm font-bold text-slate-900">{{ a.device_name || 'Machine inconnue' }}</h3>
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset"
                                            :class="deviceStatusInfo(a.status).pill"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full" :class="deviceStatusInfo(a.status).dot"></span>
                                            {{ deviceStatusInfo(a.status).label }}
                                        </span>
                                        <span
                                            v-if="a.is_suspect"
                                            class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-amber-600/20 ring-inset"
                                        >
                                            <AlertTriangle class="h-3 w-3" />
                                            Suspect
                                        </span>
                                    </div>
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-xs text-slate-500">
                                        <UserRound class="h-3.5 w-3.5 text-slate-400" />
                                        {{ a.os_username || 'Utilisateur inconnu' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5">
                                <button
                                    v-if="a.status === 'active'"
                                    type="button"
                                    class="rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-rose-700 shadow-sm transition hover:border-rose-300 hover:bg-rose-50"
                                    @click="revokeActivation(a.id)"
                                >
                                    Révoquer
                                </button>
                                <button
                                    v-else
                                    type="button"
                                    class="rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50"
                                    @click="restoreActivation(a.id)"
                                >
                                    Réautoriser
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="a.suspect_reason"
                            class="mt-3 flex items-start gap-2 rounded-xl border border-amber-200/80 bg-amber-50 px-3 py-2 text-xs text-amber-900"
                        >
                            <AlertTriangle class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-600" />
                            <span>{{ a.suspect_reason }}</span>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-xs sm:grid-cols-3">
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Système</dt>
                                <dd class="mt-0.5 truncate font-medium text-slate-800">{{ a.os_name || '—' }} {{ a.os_version || '' }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Version app</dt>
                                <dd class="mt-0.5 truncate font-medium text-slate-800">{{ a.app_version || '—' }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Adresse IP</dt>
                                <dd class="mt-0.5 truncate font-medium text-slate-800">{{ a.ip_address || '—' }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Fuseau / Locale</dt>
                                <dd class="mt-0.5 inline-flex items-center gap-1 truncate font-medium text-slate-800">
                                    <Globe class="h-3 w-3 text-slate-400" />
                                    {{ a.timezone || '—' }} · {{ a.locale || '—' }}
                                </dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Activé le</dt>
                                <dd class="mt-0.5 truncate font-medium text-slate-800">{{ fmtDateTime(a.activated_at) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Dernière activité</dt>
                                <dd class="mt-0.5 truncate font-medium text-slate-800">{{ fmtDateTime(a.last_seen_at) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Validée le</dt>
                                <dd class="mt-0.5 truncate font-medium text-slate-800">{{ fmtDateTime(a.last_validated_at) }}</dd>
                            </div>
                            <div v-if="a.revoked_at" class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Révoqué le</dt>
                                <dd class="mt-0.5 truncate font-medium text-rose-700">{{ fmtDateTime(a.revoked_at) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Empreinte appareil</dt>
                                <dd class="mt-0.5 truncate font-mono text-[11px] font-medium text-slate-700" :title="a.device_id_hash">
                                    {{ shortHash(a.device_id_hash) }}
                                </dd>
                            </div>
                        </dl>

                        <details class="group mt-4 rounded-xl border border-slate-200/80 bg-slate-50/70">
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between px-3 py-2 text-xs font-medium text-slate-600 transition hover:text-slate-900"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <Settings2 class="h-3.5 w-3.5 text-slate-400" />
                                    Détails techniques
                                </span>
                                <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform group-open:rotate-180" />
                            </summary>
                            <pre
                                class="max-h-64 overflow-auto border-t border-slate-200/70 bg-white p-3 text-[11px] leading-relaxed text-slate-700"
                                >{{ prettyJson({ user_agent: a.user_agent, device_id_hash: a.device_id_hash, machine_info: a.machine_info }) }}</pre
                            >
                        </details>
                    </article>
                </div>

                <div v-else class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <Monitor class="h-5 w-5" />
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">
                        {{ props.license.activations.length > 0 ? 'Aucun appareil ne correspond aux filtres' : 'Aucun appareil activé' }}
                    </h3>
                    <p class="mt-1 max-w-sm text-xs text-slate-500">
                        {{
                            props.license.activations.length > 0
                                ? 'Modifiez la recherche ou sélectionnez un autre filtre.'
                                : 'Les appareils apparaîtront ici dès que le client activera la licence sur un poste.'
                        }}
                    </p>
                    <button
                        v-if="props.license.activations.length > 0 && (deviceFilter !== 'all' || deviceSearch.trim() !== '')"
                        type="button"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                        @click="
                            deviceFilter = 'all';
                            deviceSearch = '';
                        "
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                        Réinitialiser
                    </button>
                </div>
            </div>
        </div>

        <div v-else class="mt-5">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 shadow-sm backdrop-blur">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-1 overflow-x-auto">
                        <button
                            v-for="tab in logResultTabs"
                            :key="tab.key"
                            type="button"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                            :class="
                                logResultFilter === tab.key
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                            "
                            @click="logResultFilter = tab.key"
                        >
                            {{ tab.label }}
                            <span
                                class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                                :class="logResultFilter === tab.key ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-500'"
                            >
                                {{ tab.count }}
                            </span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative flex-1 lg:w-64">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="logSearch"
                                type="search"
                                placeholder="Machine, IP, message…"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pr-3 pl-9 text-xs text-slate-900 transition outline-none placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                                aria-label="Rechercher dans le journal"
                            />
                        </div>
                        <button
                            v-if="hasLogFilters"
                            type="button"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-2.5 py-2 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                            @click="resetLogFilters"
                        >
                            <RotateCcw class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Réinitialiser</span>
                        </button>
                    </div>
                </div>

                <div v-if="filteredLogs.length > 0" class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-left">
                                <th class="px-4 py-3 font-semibold tracking-wider text-slate-400 uppercase">Date</th>
                                <th class="px-4 py-3 font-semibold tracking-wider text-slate-400 uppercase">Action</th>
                                <th class="px-4 py-3 font-semibold tracking-wider text-slate-400 uppercase">Résultat</th>
                                <th class="px-4 py-3 font-semibold tracking-wider text-slate-400 uppercase">Machine / utilisateur</th>
                                <th class="px-4 py-3 font-semibold tracking-wider text-slate-400 uppercase">Système</th>
                                <th class="px-4 py-3 font-semibold tracking-wider text-slate-400 uppercase">Réseau</th>
                                <th class="px-4 py-3 font-semibold tracking-wider text-slate-400 uppercase">Message</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="log in filteredLogs" :key="log.id" class="align-top transition hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-medium whitespace-nowrap text-slate-700">{{ fmtDateTime(log.created_at) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700">{{
                                        actionLabel(log.action)
                                    }}</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset"
                                        :class="resultInfo(log.result).pill"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full" :class="resultInfo(log.result).dot"></span>
                                        {{ resultInfo(log.result).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">{{ log.device_name || '—' }}</div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">{{ log.os_username || '—' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">{{ log.os_name || '—' }}</div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">{{ log.os_version || '' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-[11px] font-medium text-slate-800">{{ log.ip_address || '—' }}</div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">v{{ log.app_version || '?' }} · {{ log.timezone || '—' }}</div>
                                </td>
                                <td class="max-w-xs px-4 py-3 text-slate-700">
                                    <div class="leading-relaxed">{{ log.message || '—' }}</div>
                                    <details v-if="log.user_agent || log.metadata" class="group mt-1.5">
                                        <summary
                                            class="inline-flex cursor-pointer items-center gap-1 text-[11px] font-medium text-slate-400 transition hover:text-slate-700"
                                        >
                                            Détails
                                            <ChevronDown class="h-3 w-3 transition-transform group-open:rotate-180" />
                                        </summary>
                                        <pre
                                            class="mt-2 max-h-48 overflow-auto rounded-lg bg-slate-50 p-2 text-[10px] leading-relaxed text-slate-600"
                                            >{{ prettyJson({ user_agent: log.user_agent, metadata: log.metadata }) }}</pre
                                        >
                                    </details>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <History class="h-5 w-5" />
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">
                        {{ props.logs.length > 0 ? 'Aucun événement ne correspond aux filtres' : 'Aucune validation journalisée' }}
                    </h3>
                    <p class="mt-1 max-w-sm text-xs text-slate-500">
                        {{
                            props.logs.length > 0
                                ? 'Essayez un autre résultat ou effacez la recherche.'
                                : 'Les activations, validations et révocations apparaîtront ici.'
                        }}
                    </p>
                    <button
                        v-if="hasLogFilters"
                        type="button"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                        @click="resetLogFilters"
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                        Réinitialiser les filtres
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-center gap-1.5 text-[11px] text-slate-400">
            <ShieldCheck class="h-3.5 w-3.5" />
            Raduma · Console d’administration des licences
        </div>
    </RadumaShell>
</template>
