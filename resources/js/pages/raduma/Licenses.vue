<script setup lang="ts">
import RadumaShell from '@/components/raduma/RadumaShell.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Building2,
    CalendarDays,
    Check,
    ChevronDown,
    ChevronRight,
    CircleCheck,
    Clock,
    Copy,
    Inbox,
    KeyRound,
    Mail,
    MapPin,
    MessageCircle,
    Phone,
    Plus,
    RefreshCw,
    RotateCcw,
    Search,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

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
};

type StatusKey = 'all' | 'active' | 'pending' | 'expired' | 'suspended' | 'revoked';
type EffectiveStatus = Exclude<StatusKey, 'all'>;
type TypeFilter = 'all' | 'lifetime' | 'annual';
type SortKey = 'recent' | 'name' | 'expiry' | 'seats';

const props = defineProps<{
    licenses: License[];
    graceDays: number;
}>();

const page = usePage();

const search = ref('');
const statusFilter = ref<StatusKey>('all');
const typeFilter = ref<TypeFilter>('all');
const alertsOnly = ref(false);
const sortBy = ref<SortKey>('recent');
const showCreate = ref(false);
const copiedId = ref<string | null>(null);
let copyTimer: ReturnType<typeof setTimeout> | undefined;

const form = useForm({
    customer_name: '',
    customer_phone: '',
    customer_whatsapp: '',
    customer_email: '',
    company_name: '',
    customer_city: '',
    customer_address: '',
    type: 'lifetime' as 'lifetime' | 'annual',
    starts_at: '',
    expires_at: '',
    max_devices: 1,
    status: 'active' as 'active' | 'revoked' | 'suspended' | 'pending',
    notes: '',
});

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10';

const statusMeta: Record<EffectiveStatus, { label: string; pill: string; dot: string }> = {
    active: { label: 'Active', pill: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', dot: 'bg-emerald-500' },
    pending: { label: 'En attente', pill: 'bg-sky-50 text-sky-700 ring-sky-600/20', dot: 'bg-sky-500' },
    expired: { label: 'Expirée', pill: 'bg-rose-50 text-rose-700 ring-rose-600/20', dot: 'bg-rose-500' },
    suspended: { label: 'Suspendue', pill: 'bg-amber-50 text-amber-700 ring-amber-600/20', dot: 'bg-amber-500' },
    revoked: { label: 'Révoquée', pill: 'bg-slate-100 text-slate-600 ring-slate-500/20', dot: 'bg-slate-400' },
};

const avatarGradients = [
    'from-indigo-500 to-violet-500',
    'from-sky-500 to-cyan-500',
    'from-emerald-500 to-teal-500',
    'from-amber-500 to-orange-500',
    'from-rose-500 to-pink-500',
    'from-fuchsia-500 to-purple-500',
];

const effectiveStatus = (lic: License): EffectiveStatus => {
    if (lic.status === 'active' && lic.is_expired) return 'expired';
    return lic.status;
};

const statusInfo = (lic: License) => statusMeta[effectiveStatus(lic)];

const typeLabel = (t: License['type']) => (t === 'lifetime' ? 'À vie' : 'Annuelle');

const normalize = (value: string) =>
    value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');

const fmtDate = (value?: string | null) => {
    if (!value) return '—';
    const d = new Date(value.replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return value;
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
};

const daysUntil = (value?: string | null) => {
    if (!value) return null;
    const d = new Date(value.replace(' ', 'T')).getTime();
    if (Number.isNaN(d)) return null;
    return Math.ceil((d - Date.now()) / 86400000);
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

const avatarClass = (name: string) => {
    const sum = name.split('').reduce((acc, ch) => acc + ch.charCodeAt(0), 0);
    return avatarGradients[sum % avatarGradients.length];
};

const seatPercent = (lic: License) => Math.min(100, Math.round((lic.active_activations_count / Math.max(1, lic.max_devices)) * 100));

const seatBarClass = (lic: License) => {
    if (lic.active_activations_count >= lic.max_devices) return 'bg-amber-500';
    return 'bg-gradient-to-r from-indigo-500 to-violet-500';
};

const stats = computed(() => {
    const list = props.licenses;
    const expiringSoon = list.filter((lic) => {
        if (!lic.expires_at || lic.is_expired) return false;
        const diff = new Date(lic.expires_at.replace(' ', 'T')).getTime() - Date.now();
        return diff > 0 && diff < 30 * 86400000;
    }).length;

    return {
        total: list.length,
        active: list.filter((lic) => effectiveStatus(lic) === 'active').length,
        pending: list.filter((lic) => effectiveStatus(lic) === 'pending').length,
        suspects: list.reduce((sum, lic) => sum + lic.suspect_activations_count, 0),
        devices: list.reduce((sum, lic) => sum + lic.active_activations_count, 0),
        seats: list.reduce((sum, lic) => sum + lic.max_devices, 0),
        expiringSoon,
    };
});

const preStatusFiltered = computed(() => {
    const term = normalize(search.value.trim());

    return props.licenses.filter((lic) => {
        if (typeFilter.value !== 'all' && lic.type !== typeFilter.value) return false;
        if (alertsOnly.value && lic.suspect_activations_count <= 0) return false;
        if (!term) return true;

        const haystack = normalize(
            [
                lic.customer_name,
                lic.company_name,
                lic.customer_email,
                lic.customer_phone,
                lic.customer_whatsapp,
                lic.customer_city,
                lic.customer_address,
                lic.notes,
                lic.key,
            ]
                .filter(Boolean)
                .join(' '),
        );

        return haystack.includes(term);
    });
});

const statusCounts = computed(() => {
    const counts: Record<EffectiveStatus, number> = { active: 0, pending: 0, expired: 0, suspended: 0, revoked: 0 };
    for (const lic of preStatusFiltered.value) {
        counts[effectiveStatus(lic)] += 1;
    }
    return counts;
});

const statusTabs = computed(() => [
    { key: 'all' as StatusKey, label: 'Toutes', count: preStatusFiltered.value.length },
    { key: 'active' as StatusKey, label: 'Actives', count: statusCounts.value.active },
    { key: 'pending' as StatusKey, label: 'En attente', count: statusCounts.value.pending },
    { key: 'expired' as StatusKey, label: 'Expirées', count: statusCounts.value.expired },
    { key: 'suspended' as StatusKey, label: 'Suspendues', count: statusCounts.value.suspended },
    { key: 'revoked' as StatusKey, label: 'Révoquées', count: statusCounts.value.revoked },
]);

const filteredLicenses = computed(() => {
    const list = preStatusFiltered.value.filter((lic) => statusFilter.value === 'all' || effectiveStatus(lic) === statusFilter.value);

    return [...list].sort((a, b) => {
        if (sortBy.value === 'name') {
            return a.customer_name.localeCompare(b.customer_name, 'fr', { sensitivity: 'base' });
        }
        if (sortBy.value === 'expiry') {
            const at = a.expires_at ? new Date(a.expires_at.replace(' ', 'T')).getTime() : Number.POSITIVE_INFINITY;
            const bt = b.expires_at ? new Date(b.expires_at.replace(' ', 'T')).getTime() : Number.POSITIVE_INFINITY;
            return at - bt;
        }
        if (sortBy.value === 'seats') {
            const ar = a.active_activations_count / Math.max(1, a.max_devices);
            const br = b.active_activations_count / Math.max(1, b.max_devices);
            return br - ar;
        }
        const at = a.created_at ? new Date(a.created_at.replace(' ', 'T')).getTime() : 0;
        const bt = b.created_at ? new Date(b.created_at.replace(' ', 'T')).getTime() : 0;
        return bt - at;
    });
});

const hasActiveFilters = computed(() => search.value.trim() !== '' || statusFilter.value !== 'all' || typeFilter.value !== 'all' || alertsOnly.value);

const resetFilters = () => {
    search.value = '';
    statusFilter.value = 'all';
    typeFilter.value = 'all';
    alertsOnly.value = false;
};

const isStatActive = (key: 'all' | 'active' | 'pending' | 'alerts') => {
    if (key === 'all') return !hasActiveFilters.value;
    if (key === 'active') return statusFilter.value === 'active' && !alertsOnly.value;
    if (key === 'pending') return statusFilter.value === 'pending' && !alertsOnly.value;
    return alertsOnly.value;
};

const applyQuickFilter = (key: 'all' | 'active' | 'pending' | 'alerts') => {
    resetFilters();
    if (key === 'active') statusFilter.value = 'active';
    if (key === 'pending') statusFilter.value = 'pending';
    if (key === 'alerts') alertsOnly.value = true;
};

const readQueryFromUrl = () => {
    statusFilter.value = 'all';
    search.value = '';
    typeFilter.value = 'all';
    alertsOnly.value = false;

    try {
        const url = new URL(page.url, window.location.origin);
        const status = url.searchParams.get('status');
        if (status && ['active', 'pending', 'expired', 'suspended', 'revoked'].includes(status)) {
            statusFilter.value = status as StatusKey;
        }
        const q = url.searchParams.get('q');
        if (q) search.value = q;
        const type = url.searchParams.get('type');
        if (type === 'lifetime' || type === 'annual') typeFilter.value = type;
        if (url.searchParams.get('alerts') === '1') alertsOnly.value = true;
    } catch {
        // URL invalide : on garde les filtres par défaut.
    }
};

const syncFiltersToUrl = () => {
    const params = new URLSearchParams();
    if (statusFilter.value !== 'all') params.set('status', statusFilter.value);
    if (search.value.trim()) params.set('q', search.value.trim());
    if (typeFilter.value !== 'all') params.set('type', typeFilter.value);
    if (alertsOnly.value) params.set('alerts', '1');

    const qs = params.toString();
    const next = `${window.location.pathname}${qs ? `?${qs}` : ''}${window.location.hash}`;
    const current = `${window.location.pathname}${window.location.search}${window.location.hash}`;

    if (next !== current) {
        window.history.replaceState(window.history.state, '', next);
    }
};

readQueryFromUrl();

watch(() => page.url, readQueryFromUrl);
watch([search, statusFilter, typeFilter, alertsOnly], syncFiltersToUrl);

watch(
    () => form.type,
    (type) => {
        if (type === 'lifetime') form.expires_at = '';
    },
);

const openCreate = () => {
    form.clearErrors();
    showCreate.value = true;
};

const closeCreate = () => {
    if (form.processing) return;
    showCreate.value = false;
};

const submit = () => {
    form.post('/raduma/licenses', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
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

const copyKey = async (lic: License) => {
    if (!lic.key) return;
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(lic.key);
        } else {
            fallbackCopy(lic.key);
        }
        copiedId.value = lic.id;
        window.$toast?.success('Clé de licence copiée.');
        if (copyTimer) clearTimeout(copyTimer);
        copyTimer = setTimeout(() => {
            if (copiedId.value === lic.id) copiedId.value = null;
        }, 1800);
    } catch {
        window.$toast?.error('Impossible de copier la clé.');
    }
};

const onKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && showCreate.value) closeCreate();
};

watch(showCreate, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
    if (copyTimer) clearTimeout(copyTimer);
});
</script>

<template>
    <Head title="Raduma - Licences" />
    <RadumaShell>
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-indigo-200/70 bg-white/80 px-3 py-1 text-[11px] font-semibold tracking-wide text-indigo-700 uppercase shadow-sm backdrop-blur"
                >
                    <ShieldCheck class="h-3.5 w-3.5" />
                    Administration
                </div>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Licences &amp; activations</h1>
                <p class="mt-1.5 max-w-2xl text-sm text-slate-500">
                    Suivez les clés clients, les postes activés, les validations et les signaux suspects.
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-medium text-slate-500">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-2.5 py-1 ring-1 ring-slate-200/80 backdrop-blur">
                        <Clock class="h-3.5 w-3.5 text-slate-400" />
                        Grâce hors ligne : {{ props.graceDays }} jours
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-2.5 py-1 ring-1 ring-slate-200/80 backdrop-blur">
                        <ShieldAlert class="h-3.5 w-3.5 text-slate-400" />
                        Revalidation requise (même à vie)
                    </span>
                </div>
            </div>

            <button
                type="button"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/25 active:scale-[0.98]"
                @click="openCreate"
            >
                <Plus class="h-4 w-4" />
                Nouvelle licence
            </button>
        </div>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <button
                type="button"
                class="group flex items-start gap-4 rounded-2xl border bg-white/90 p-4 text-left shadow-sm backdrop-blur transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                :class="isStatActive('all') ? 'border-indigo-300 ring-4 ring-indigo-500/10' : 'border-slate-200/80 hover:border-slate-300'"
                @click="applyQuickFilter('all')"
            >
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100 ring-inset"
                >
                    <KeyRound class="h-5 w-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Total licences</span>
                    <span class="mt-0.5 block text-2xl font-bold tracking-tight text-slate-900">{{ stats.total }}</span>
                    <span class="mt-0.5 block text-[11px] text-slate-500"
                        >{{ stats.devices }} poste{{ stats.devices > 1 ? 's' : '' }} activé{{ stats.devices > 1 ? 's' : '' }} /
                        {{ stats.seats }} prévu{{ stats.seats > 1 ? 's' : '' }}</span
                    >
                </span>
            </button>

            <button
                type="button"
                class="group flex items-start gap-4 rounded-2xl border bg-white/90 p-4 text-left shadow-sm backdrop-blur transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                :class="isStatActive('active') ? 'border-emerald-300 ring-4 ring-emerald-500/10' : 'border-slate-200/80 hover:border-slate-300'"
                @click="applyQuickFilter('active')"
            >
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 ring-inset"
                >
                    <CircleCheck class="h-5 w-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Licences actives</span>
                    <span class="mt-0.5 block text-2xl font-bold tracking-tight text-slate-900">{{ stats.active }}</span>
                    <span class="mt-0.5 block text-[11px]" :class="stats.expiringSoon > 0 ? 'font-medium text-amber-600' : 'text-slate-500'">
                        {{
                            stats.expiringSoon > 0
                                ? `${stats.expiringSoon} expire${stats.expiringSoon > 1 ? 'nt' : ''} sous 30 jours`
                                : 'Aucune expiration imminente'
                        }}
                    </span>
                </span>
            </button>

            <button
                type="button"
                class="group flex items-start gap-4 rounded-2xl border bg-white/90 p-4 text-left shadow-sm backdrop-blur transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                :class="isStatActive('pending') ? 'border-sky-300 ring-4 ring-sky-500/10' : 'border-slate-200/80 hover:border-slate-300'"
                @click="applyQuickFilter('pending')"
            >
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100 ring-inset">
                    <Inbox class="h-5 w-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Demandes en attente</span>
                    <span class="mt-0.5 block text-2xl font-bold tracking-tight text-slate-900">{{ stats.pending }}</span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">{{
                        stats.pending > 0 ? 'À qualifier puis transmettre la clé' : 'Aucune demande à traiter'
                    }}</span>
                </span>
            </button>

            <button
                type="button"
                class="group flex items-start gap-4 rounded-2xl border bg-white/90 p-4 text-left shadow-sm backdrop-blur transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                :class="isStatActive('alerts') ? 'border-amber-300 ring-4 ring-amber-500/10' : 'border-slate-200/80 hover:border-slate-300'"
                @click="applyQuickFilter('alerts')"
            >
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100 ring-inset"
                >
                    <ShieldAlert class="h-5 w-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-slate-500">Alertes suspects</span>
                    <span class="mt-0.5 block text-2xl font-bold tracking-tight text-slate-900">{{ stats.suspects }}</span>
                    <span class="mt-0.5 block text-[11px] text-slate-500">{{
                        stats.suspects > 0 ? 'Appareils à vérifier dans les fiches' : 'Aucune anomalie signalée'
                    }}</span>
                </span>
            </button>
        </div>

        <div class="mt-6 rounded-2xl border border-slate-200/80 bg-white/90 p-3 shadow-sm backdrop-blur sm:p-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Rechercher un client, une société, un email, un téléphone, une clé…"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-9 pl-10 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        aria-label="Rechercher une licence"
                    />
                    <button
                        v-if="search"
                        type="button"
                        class="absolute top-1/2 right-2.5 -translate-y-1/2 rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Effacer la recherche"
                        @click="search = ''"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <select
                            v-model="typeFilter"
                            class="appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pr-9 pl-3.5 text-xs font-medium text-slate-700 shadow-sm transition outline-none hover:border-slate-300 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10"
                            aria-label="Filtrer par type de licence"
                        >
                            <option value="all">Tous les types</option>
                            <option value="lifetime">À vie</option>
                            <option value="annual">Annuelle</option>
                        </select>
                        <ChevronDown class="pointer-events-none absolute top-1/2 right-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                    </div>

                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-xs font-semibold shadow-sm transition"
                        :class="
                            alertsOnly
                                ? 'border-amber-300 bg-amber-50 text-amber-800'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900'
                        "
                        @click="alertsOnly = !alertsOnly"
                    >
                        <ShieldAlert class="h-4 w-4" :class="alertsOnly ? 'text-amber-600' : 'text-slate-400'" />
                        Alertes
                        <span
                            v-if="stats.suspects > 0"
                            class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                            :class="alertsOnly ? 'bg-amber-200/80 text-amber-900' : 'bg-amber-100 text-amber-700'"
                        >
                            {{ stats.suspects }}
                        </span>
                    </button>

                    <div class="relative">
                        <select
                            v-model="sortBy"
                            class="appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pr-9 pl-3.5 text-xs font-medium text-slate-700 shadow-sm transition outline-none hover:border-slate-300 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10"
                            aria-label="Trier les licences"
                        >
                            <option value="recent">Plus récentes</option>
                            <option value="name">Nom (A–Z)</option>
                            <option value="expiry">Expiration proche</option>
                            <option value="seats">Postes utilisés</option>
                        </select>
                        <ChevronDown class="pointer-events-none absolute top-1/2 right-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                        @click="resetFilters"
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                        Réinitialiser
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 shadow-sm backdrop-blur">
            <div class="flex items-center gap-1 overflow-x-auto border-b border-slate-100 px-2 py-2 sm:px-3">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.key"
                    type="button"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-150"
                    :class="statusFilter === tab.key ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                    @click="statusFilter = tab.key"
                >
                    {{ tab.label }}
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                        :class="statusFilter === tab.key ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-500'"
                    >
                        {{ tab.count }}
                    </span>
                </button>
                <span class="ml-auto hidden shrink-0 pr-2 text-[11px] font-medium text-slate-400 sm:inline">
                    {{ filteredLicenses.length }} résultat{{ filteredLicenses.length > 1 ? 's' : '' }}
                </span>
            </div>

            <div v-if="filteredLicenses.length > 0" class="divide-y divide-slate-100">
                <article
                    v-for="lic in filteredLicenses"
                    :key="lic.id"
                    class="group flex flex-col gap-4 px-4 py-4 transition-colors duration-150 hover:bg-slate-50/70 sm:px-5 lg:flex-row lg:items-center lg:gap-6"
                >
                    <div class="flex min-w-0 flex-1 items-start gap-3.5">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br text-sm font-bold text-white shadow-sm ring-1 ring-black/5"
                            :class="avatarClass(lic.customer_name)"
                        >
                            {{ initials(lic.customer_name) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="`/raduma/licenses/${lic.id}`"
                                    class="truncate text-[15px] font-semibold text-slate-900 transition hover:text-indigo-700"
                                >
                                    {{ lic.customer_name }}
                                </Link>
                                <span
                                    v-if="lic.status === 'pending'"
                                    class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-sky-600/20 ring-inset"
                                >
                                    <Sparkles class="h-3 w-3" />
                                    Nouvelle demande
                                </span>
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <span v-if="lic.company_name" class="inline-flex items-center gap-1">
                                    <Building2 class="h-3.5 w-3.5 text-slate-400" />
                                    {{ lic.company_name }}
                                </span>
                                <span v-if="lic.customer_city" class="inline-flex items-center gap-1">
                                    <MapPin class="h-3.5 w-3.5 text-slate-400" />
                                    {{ lic.customer_city }}
                                </span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <a
                                    v-if="lic.customer_phone"
                                    :href="`tel:${lic.customer_phone}`"
                                    class="inline-flex items-center gap-1 transition hover:text-indigo-700"
                                >
                                    <Phone class="h-3.5 w-3.5 text-slate-400" />
                                    {{ lic.customer_phone }}
                                </a>
                                <span v-if="lic.customer_whatsapp" class="inline-flex items-center gap-1">
                                    <MessageCircle class="h-3.5 w-3.5 text-slate-400" />
                                    {{ lic.customer_whatsapp }}
                                </span>
                                <a
                                    v-if="lic.customer_email"
                                    :href="`mailto:${lic.customer_email}`"
                                    class="inline-flex items-center gap-1 transition hover:text-indigo-700"
                                >
                                    <Mail class="h-3.5 w-3.5 text-slate-400" />
                                    {{ lic.customer_email }}
                                </a>
                                <span v-if="!lic.customer_phone && !lic.customer_whatsapp && !lic.customer_email" class="text-slate-400">
                                    Aucun contact renseigné
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="grid shrink-0 grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3 lg:w-[360px]">
                        <div>
                            <div class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Type</div>
                            <div class="mt-1 inline-flex items-center gap-1.5 text-sm font-medium text-slate-800">
                                <KeyRound class="h-3.5 w-3.5 text-slate-400" />
                                {{ typeLabel(lic.type) }}
                            </div>
                            <div
                                v-if="lic.type === 'annual'"
                                class="mt-0.5 text-[11px]"
                                :class="lic.is_expired ? 'font-medium text-rose-600' : 'text-slate-500'"
                            >
                                Exp. {{ fmtDate(lic.expires_at) }}
                                <template v-if="!lic.is_expired && daysUntil(lic.expires_at) !== null">
                                    · {{ daysUntil(lic.expires_at) }} j
                                </template>
                            </div>
                            <div v-else class="mt-0.5 text-[11px] text-slate-400">Sans expiration</div>
                        </div>

                        <div>
                            <div class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Postes</div>
                            <div class="mt-1 flex items-baseline gap-1 text-sm font-semibold text-slate-800">
                                {{ lic.active_activations_count }}
                                <span class="text-xs font-normal text-slate-400">/ {{ lic.max_devices }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full max-w-[110px] overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    :class="seatBarClass(lic)"
                                    :style="{ width: `${seatPercent(lic)}%` }"
                                ></div>
                            </div>
                        </div>

                        <div class="col-span-2 sm:col-span-1">
                            <div class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Dernière validation</div>
                            <div class="mt-1 inline-flex items-center gap-1.5 text-sm text-slate-700">
                                <Clock class="h-3.5 w-3.5 text-slate-400" />
                                {{ fmtDate(lic.last_validated_at) }}
                            </div>
                            <div
                                v-if="lic.suspect_activations_count > 0"
                                class="mt-1 inline-flex items-center gap-1 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-amber-600/20 ring-inset"
                            >
                                <ShieldAlert class="h-3 w-3" />
                                {{ lic.suspect_activations_count }} suspect{{ lic.suspect_activations_count > 1 ? 's' : '' }}
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-100 pt-3 lg:flex-col lg:items-end lg:justify-center lg:border-t-0 lg:pt-0"
                    >
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                            :class="statusInfo(lic).pill"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="statusInfo(lic).dot"></span>
                            {{ statusInfo(lic).label }}
                        </span>

                        <div class="flex items-center gap-1.5">
                            <button
                                v-if="lic.key"
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                                :title="copiedId === lic.id ? 'Clé copiée' : 'Copier la clé de licence'"
                                :aria-label="copiedId === lic.id ? 'Clé copiée' : 'Copier la clé de licence'"
                                @click="copyKey(lic)"
                            >
                                <Check v-if="copiedId === lic.id" class="h-3.5 w-3.5 text-emerald-600" />
                                <Copy v-else class="h-3.5 w-3.5" />
                            </button>
                            <Link
                                :href="`/raduma/licenses/${lic.id}`"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                            >
                                Gérer
                                <ChevronRight class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" />
                            </Link>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <Search v-if="props.licenses.length > 0" class="h-6 w-6" />
                    <KeyRound v-else class="h-6 w-6" />
                </div>
                <h3 class="mt-4 text-sm font-semibold text-slate-900">
                    {{ props.licenses.length > 0 ? 'Aucune licence ne correspond aux filtres' : 'Aucune licence pour le moment' }}
                </h3>
                <p class="mt-1 max-w-sm text-xs text-slate-500">
                    {{
                        props.licenses.length > 0
                            ? 'Essayez d’élargir la recherche ou de réinitialiser les filtres actifs.'
                            : 'Créez une première licence ou attendez qu’une demande soit envoyée depuis un poste desktop.'
                    }}
                </p>
                <button
                    v-if="props.licenses.length > 0 && hasActiveFilters"
                    type="button"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50"
                    @click="resetFilters"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                    Réinitialiser les filtres
                </button>
                <button
                    v-else-if="props.licenses.length === 0"
                    type="button"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-800"
                    @click="openCreate"
                >
                    <Plus class="h-3.5 w-3.5" />
                    Créer une licence
                </button>
            </div>
        </div>

        <Transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showCreate" class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-label="Nouvelle licence">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="closeCreate"></div>

                <div class="drawer-panel relative flex h-full w-full max-w-xl flex-col bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 bg-white/95 px-5 py-4 sm:px-6">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/20"
                            >
                                <KeyRound class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Nouvelle licence</h2>
                                <p class="text-xs text-slate-500">Une clé unique sera générée automatiquement.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                            @click="closeCreate"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <form class="flex min-h-0 flex-1 flex-col" @submit.prevent="submit">
                        <div class="flex-1 space-y-7 overflow-y-auto px-5 py-5 sm:px-6">
                            <section>
                                <div class="mb-3 flex items-center gap-2">
                                    <Users class="h-4 w-4 text-indigo-500" />
                                    <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Informations client</h3>
                                </div>
                                <div class="space-y-3">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700"
                                            >Nom du client <span class="text-rose-500">*</span></label
                                        >
                                        <input v-model="form.customer_name" :class="inputClass" placeholder="Ex : Jean Dupont" required />
                                        <p v-if="form.errors.customer_name" class="mt-1 text-xs text-rose-600">{{ form.errors.customer_name }}</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Société / installation</label>
                                        <input v-model="form.company_name" :class="inputClass" placeholder="Ex : ACME SARL" />
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Téléphone</label>
                                            <input v-model="form.customer_phone" :class="inputClass" placeholder="6XX XXX XXX" />
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">WhatsApp</label>
                                            <input v-model="form.customer_whatsapp" :class="inputClass" placeholder="6XX XXX XXX" />
                                        </div>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Email</label>
                                            <input v-model="form.customer_email" type="email" :class="inputClass" placeholder="client@exemple.com" />
                                            <p v-if="form.errors.customer_email" class="mt-1 text-xs text-rose-600">
                                                {{ form.errors.customer_email }}
                                            </p>
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Ville</label>
                                            <input v-model="form.customer_city" :class="inputClass" placeholder="Ex : Douala" />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Adresse</label>
                                        <input v-model="form.customer_address" :class="inputClass" placeholder="Quartier, rue…" />
                                    </div>
                                </div>
                            </section>

                            <section>
                                <div class="mb-3 flex items-center gap-2">
                                    <ShieldCheck class="h-4 w-4 text-indigo-500" />
                                    <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Paramètres de licence</h3>
                                </div>
                                <div class="space-y-3">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label
                                            class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                                            :class="
                                                form.type === 'lifetime'
                                                    ? 'border-indigo-500 bg-indigo-50/50 ring-4 ring-indigo-500/10'
                                                    : 'border-slate-200 hover:border-slate-300'
                                            "
                                        >
                                            <input v-model="form.type" type="radio" value="lifetime" class="sr-only" />
                                            <span
                                                class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-600"
                                            >
                                                <Sparkles class="h-4 w-4" />
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-slate-900">À vie</span>
                                                <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-500"
                                                    >Sans date d’expiration, revalidation en ligne requise.</span
                                                >
                                            </span>
                                            <CircleCheck v-if="form.type === 'lifetime'" class="absolute top-2.5 right-2.5 h-4 w-4 text-indigo-600" />
                                        </label>

                                        <label
                                            class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                                            :class="
                                                form.type === 'annual'
                                                    ? 'border-indigo-500 bg-indigo-50/50 ring-4 ring-indigo-500/10'
                                                    : 'border-slate-200 hover:border-slate-300'
                                            "
                                        >
                                            <input v-model="form.type" type="radio" value="annual" class="sr-only" />
                                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-600">
                                                <CalendarDays class="h-4 w-4" />
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-slate-900">Annuelle</span>
                                                <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-500"
                                                    >Nécessite une date d’expiration.</span
                                                >
                                            </span>
                                            <CircleCheck v-if="form.type === 'annual'" class="absolute top-2.5 right-2.5 h-4 w-4 text-indigo-600" />
                                        </label>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-slate-700"
                                                >Postes max <span class="text-rose-500">*</span></label
                                            >
                                            <input v-model.number="form.max_devices" type="number" min="1" max="1000" :class="inputClass" required />
                                            <p v-if="form.errors.max_devices" class="mt-1 text-xs text-rose-600">{{ form.errors.max_devices }}</p>
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Statut initial</label>
                                            <div class="relative">
                                                <select v-model="form.status" class="appearance-none pr-9" :class="inputClass">
                                                    <option value="active">Active</option>
                                                    <option value="pending">En attente</option>
                                                    <option value="suspended">Suspendue</option>
                                                </select>
                                                <ChevronDown
                                                    class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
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
                                                :class="[inputClass, form.type === 'lifetime' ? 'cursor-not-allowed bg-slate-50 text-slate-400' : '']"
                                                :disabled="form.type === 'lifetime'"
                                                :required="form.type === 'annual'"
                                            />
                                            <p v-if="form.errors.expires_at" class="mt-1 text-xs text-rose-600">{{ form.errors.expires_at }}</p>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section>
                                <div class="mb-3 flex items-center gap-2">
                                    <Building2 class="h-4 w-4 text-indigo-500" />
                                    <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Notes internes</h3>
                                </div>
                                <textarea
                                    v-model="form.notes"
                                    rows="3"
                                    :class="inputClass"
                                    placeholder="Informations complémentaires sur le client ou la vente…"
                                ></textarea>
                            </section>

                            <div
                                v-if="Object.keys(form.errors).length > 0"
                                class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700"
                            >
                                <p class="mb-1 font-semibold">Merci de corriger les erreurs suivantes :</p>
                                <ul class="list-inside list-disc space-y-0.5">
                                    <li v-for="(err, key) in form.errors" :key="key">{{ err }}</li>
                                </ul>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-white/95 px-5 py-4 sm:px-6">
                            <button
                                type="button"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                                :disabled="form.processing"
                                @click="closeCreate"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition hover:from-indigo-500 hover:to-violet-500 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <RefreshCw v-if="form.processing" class="h-4 w-4 animate-spin" />
                                <Plus v-else class="h-4 w-4" />
                                {{ form.processing ? 'Création…' : 'Créer la licence' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
    </RadumaShell>
</template>

<style scoped>
@keyframes raduma-drawer-in {
    from {
        transform: translateX(28px);
        opacity: 0.5;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.drawer-panel {
    animation: raduma-drawer-in 260ms cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
