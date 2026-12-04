<template>
    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <ScrollText class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Logs d'activité</h1>
                        <p class="mt-0.5 text-sm text-slate-500">Historique des actions importantes réalisées dans l'application.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:opacity-50"
                        :disabled="loading"
                        @click="exportLogs"
                    >
                        <Download class="h-4 w-4" />
                        Exporter
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-slate-800"
                        @click="toggleStatistics"
                    >
                        <BarChart3 class="h-4 w-4" />
                        Statistiques
                    </button>
                </div>
            </header>

            <section class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[220px] flex-1">
                        <label class="mb-1.5 block text-xs font-semibold tracking-wide text-slate-500 uppercase">Recherche</label>
                        <div class="relative">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="filters.search"
                                type="text"
                                placeholder="Description, utilisateur, ressource..."
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-3 pl-9 text-sm text-slate-900 transition outline-none focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100"
                                @input="debounceSearch"
                            />
                        </div>
                    </div>

                    <div class="w-44">
                        <label class="mb-1.5 block text-xs font-semibold tracking-wide text-slate-500 uppercase">Utilisateur</label>
                        <select
                            v-model="filters.user_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 transition outline-none focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100"
                            @change="loadLogsFromFirstPage"
                        >
                            <option value="">Tous</option>
                            <option v-for="user in availableFilters.available_users" :key="user.id" :value="user.id">
                                {{ user.name }}
                            </option>
                        </select>
                    </div>

                    <div class="w-40">
                        <label class="mb-1.5 block text-xs font-semibold tracking-wide text-slate-500 uppercase">Action</label>
                        <select
                            v-model="filters.action"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 transition outline-none focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100"
                            @change="loadLogsFromFirstPage"
                        >
                            <option value="">Toutes</option>
                            <option v-for="action in availableFilters.available_actions" :key="action.value" :value="action.value">
                                {{ action.label }}
                            </option>
                        </select>
                    </div>

                    <div class="w-40">
                        <label class="mb-1.5 block text-xs font-semibold tracking-wide text-slate-500 uppercase">Ressource</label>
                        <select
                            v-model="filters.resource"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 transition outline-none focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100"
                            @change="loadLogsFromFirstPage"
                        >
                            <option value="">Toutes</option>
                            <option v-for="resource in availableFilters.available_resources" :key="resource.value" :value="resource.value">
                                {{ resource.label }}
                            </option>
                        </select>
                    </div>

                    <div class="w-36">
                        <label class="mb-1.5 block text-xs font-semibold tracking-wide text-slate-500 uppercase">Du</label>
                        <input
                            v-model="filters.date_from"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 transition outline-none focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100"
                            @change="loadLogsFromFirstPage"
                        />
                    </div>

                    <div class="w-36">
                        <label class="mb-1.5 block text-xs font-semibold tracking-wide text-slate-500 uppercase">Au</label>
                        <input
                            v-model="filters.date_to"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 transition outline-none focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100"
                            @change="loadLogsFromFirstPage"
                        />
                    </div>

                    <button
                        type="button"
                        class="inline-flex h-[38px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                        @click="resetFilters"
                    >
                        <RotateCcw class="h-4 w-4" />
                        Réinitialiser
                    </button>
                </div>
            </section>

            <section v-if="showStatistics" class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Total des logs</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900">{{ statistics?.total_logs ?? '—' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Types d'actions</p>
                    <p class="mt-2 text-2xl font-semibold text-emerald-600">{{ statistics?.logs_by_action?.length ?? '—' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Ressources</p>
                    <p class="mt-2 text-2xl font-semibold text-sky-600">{{ statistics?.logs_by_resource?.length ?? '—' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Utilisateurs actifs</p>
                    <p class="mt-2 text-2xl font-semibold text-violet-600">{{ statistics?.logs_by_user?.length ?? '—' }}</p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <ListFilter class="h-4 w-4" />
                        <span v-if="logsData">
                            <span class="font-semibold text-slate-900">{{ logsData.total }}</span> résultat{{ logsData.total > 1 ? 's' : '' }}
                        </span>
                        <span v-else>Chargement...</span>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-slate-500">
                        Par page
                        <select
                            v-model.number="perPage"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs text-slate-700 outline-none focus:border-emerald-400"
                            @change="loadLogsFromFirstPage"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                    </label>
                </div>

                <div v-if="loading" class="space-y-3 p-4">
                    <div v-for="index in 5" :key="index" class="animate-pulse rounded-2xl border border-slate-100 p-4">
                        <div class="flex items-center gap-3">
                            <div class="h-9 w-9 rounded-full bg-slate-100"></div>
                            <div class="flex-1 space-y-2">
                                <div class="h-3 w-1/3 rounded bg-slate-100"></div>
                                <div class="h-3 w-1/2 rounded bg-slate-100"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else-if="logsData && logsData.data.length > 0" class="divide-y divide-slate-100">
                    <article v-for="log in logsData.data" :key="log.id" class="px-4 py-4 transition hover:bg-slate-50/70">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full" :class="actionBadgeClass(log.action)">
                                <component :is="actionIcon(log.action)" class="h-4 w-4" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-900">
                                            {{ log.description || log.formatted_description }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ log.performed_at_formatted }} · {{ log.performed_at_human }}</p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                            {{ log.action_label }}
                                        </span>
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-700">
                                            {{ log.resource_label }}
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                    <span v-if="log.entity_identifier" class="flex items-center gap-1">
                                        <Hash class="h-3 w-3" />
                                        {{ log.entity_identifier }}
                                    </span>
                                    <span v-if="log.ip_address" class="flex items-center gap-1">
                                        <Globe class="h-3 w-3" />
                                        {{ log.ip_address }}
                                    </span>
                                    <span v-if="log.method" class="flex items-center gap-1">
                                        <Code2 class="h-3 w-3" />
                                        {{ log.method }}
                                    </span>
                                    <span v-if="log.user" class="flex items-center gap-1">
                                        <UserRound class="h-3 w-3" />
                                        {{ log.user.name }}
                                    </span>
                                </div>

                                <button
                                    v-if="hasDetails(log)"
                                    type="button"
                                    class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-emerald-600 transition hover:text-emerald-700"
                                    @click="toggleLogDetails(log.id)"
                                >
                                    <ChevronDown class="h-3.5 w-3.5 transition-transform" :class="{ 'rotate-180': expandedLogs.includes(log.id) }" />
                                    {{ expandedLogs.includes(log.id) ? 'Masquer les détails' : 'Voir les détails' }}
                                </button>

                                <div v-if="expandedLogs.includes(log.id)" class="mt-3 space-y-2 rounded-xl bg-slate-50 p-3">
                                    <div v-for="(value, key) in log.formatted_properties" :key="key">
                                        <p class="mb-1 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">{{ key }}</p>
                                        <pre class="max-h-48 overflow-auto rounded-lg bg-white p-2 text-[11px] text-slate-600">{{
                                            formatValue(value)
                                        }}</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

                <div v-else class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <ScrollText class="h-6 w-6" />
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-700">Aucun log trouvé</p>
                    <p class="mt-1 text-xs text-slate-500">Aucun résultat ne correspond à vos critères.</p>
                </div>

                <div
                    v-if="logsData && logsData.data.length > 0"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3"
                >
                    <p class="text-xs text-slate-500">Affichage de {{ logsData.from }} à {{ logsData.to }} sur {{ logsData.total }}</p>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
                            :disabled="logsData.current_page <= 1"
                            @click="changePage(logsData.current_page - 1)"
                        >
                            Précédent
                        </button>
                        <button
                            v-for="page in pageNumbers"
                            :key="page"
                            type="button"
                            class="min-w-[32px] rounded-lg px-2.5 py-1.5 text-xs font-medium transition"
                            :class="
                                page === logsData.current_page
                                    ? 'bg-slate-900 text-white'
                                    : 'border border-slate-200 text-slate-600 hover:bg-slate-50'
                            "
                            @click="changePage(page)"
                        >
                            {{ page }}
                        </button>
                        <button
                            type="button"
                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
                            :disabled="logsData.current_page >= logsData.last_page"
                            @click="changePage(logsData.current_page + 1)"
                        >
                            Suivant
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import {
    BarChart3,
    ChevronDown,
    Code2,
    Download,
    DownloadCloud,
    Eye,
    Globe,
    Hash,
    ListFilter,
    LockKeyhole,
    Pencil,
    Plus,
    RefreshCw,
    RotateCcw,
    ScrollText,
    Search,
    ShieldCheck,
    Trash2,
    Upload,
    UserRound,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import { computed, onMounted, reactive, ref } from 'vue';

interface ActivityLogUser {
    id: number;
    name: string;
    email?: string | null;
}

interface ActivityLogEntry {
    id: number;
    code: string | null;
    user: ActivityLogUser | null;
    action: string;
    action_label: string;
    resource: string | null;
    resource_label: string;
    model_type: string | null;
    model_uuid: string | null;
    description: string | null;
    formatted_description: string;
    entity_identifier: string | null;
    properties: Record<string, unknown> | null;
    formatted_properties: Record<string, unknown>;
    ip_address: string | null;
    user_agent: string | null;
    route: string | null;
    method: string | null;
    performed_at: string;
    performed_at_human: string;
    performed_at_formatted: string;
}

interface PaginatedLogs {
    data: ActivityLogEntry[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

interface FilterOption {
    value: string;
    label: string;
}

interface FilterUser {
    id: number;
    uuid?: string | null;
    name: string;
    email?: string | null;
}

interface AvailableFilters {
    available_actions: FilterOption[];
    available_resources: FilterOption[];
    available_users: FilterUser[];
}

interface Statistics {
    total_logs: number;
    logs_by_action: { action: string; count: number }[];
    logs_by_resource: { resource: string | null; count: number }[];
    logs_by_user: { user_id: number | null; user_name: string; count: number }[];
    daily_activity: { date: string; count: number }[];
    hourly_activity: { hour: number; count: number }[];
}

const loading = ref(false);
const showStatistics = ref(false);
const logsData = ref<PaginatedLogs | null>(null);
const statistics = ref<Statistics | null>(null);
const availableFilters = ref<AvailableFilters>({
    available_actions: [],
    available_resources: [],
    available_users: [],
});
const filters = reactive({
    search: '',
    user_id: '',
    action: '',
    resource: '',
    date_from: '',
    date_to: '',
});
const perPage = ref(10);
const currentPage = ref(1);
const expandedLogs = ref<number[]>([]);
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const pageNumbers = computed(() => {
    if (!logsData.value) return [];
    const current = logsData.value.current_page;
    const last = logsData.value.last_page;
    const start = Math.max(1, current - 2);
    const end = Math.min(last, start + 4);
    const pages = [];
    for (let page = start; page <= end; page += 1) pages.push(page);
    return pages;
});

const cleanFilters = (): Record<string, string | number> => {
    const params: Record<string, string | number> = { page: currentPage.value, per_page: perPage.value };
    Object.entries(filters).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) params[key] = value;
    });
    return params;
};

const loadLogs = async () => {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/security/activity-logs', { params: cleanFilters() });
        if (response.data.success) {
            logsData.value = response.data.data;
            availableFilters.value = response.data.filters;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des logs:', error);
        window.$toast?.error("Erreur lors du chargement des logs d'activité");
    } finally {
        loading.value = false;
    }
};

const loadLogsFromFirstPage = () => {
    currentPage.value = 1;
    loadLogs();
};

const loadStatistics = async () => {
    try {
        const response = await axiosInstance.get('/api/security/activity-logs/statistics');
        if (response.data.success) statistics.value = response.data.statistics;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
};

const toggleStatistics = () => {
    showStatistics.value = !showStatistics.value;
    if (showStatistics.value && !statistics.value) loadStatistics();
};

const exportLogs = async () => {
    try {
        const params: Record<string, string> = {};
        Object.entries(filters).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) params[key] = value;
        });
        const response = await axiosInstance.get('/api/security/activity-logs/export', {
            params,
            responseType: 'blob',
        });
        const contentDisposition = response.headers['content-disposition'] ?? response.headers['Content-Disposition'];
        let filename = `logs-activite-${new Date().toISOString().slice(0, 10)}.pdf`;
        if (typeof contentDisposition === 'string') {
            const matches = /filename="?([^"]+)"?/i.exec(contentDisposition);
            if (matches?.[1]) filename = matches[1];
        }
        const blob = new Blob([response.data], { type: response.headers['content-type'] ?? 'application/octet-stream' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
        window.$toast?.success('Export des logs généré avec succès');
    } catch (error) {
        console.error("Erreur lors de l'export:", error);
        window.$toast?.error("Erreur lors de l'export des logs");
    }
};

const resetFilters = () => {
    Object.assign(filters, {
        search: '',
        user_id: '',
        action: '',
        resource: '',
        date_from: '',
        date_to: '',
    });
    loadLogsFromFirstPage();
};

const debounceSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadLogsFromFirstPage(), 400);
};

const changePage = (page: number) => {
    if (!logsData.value) return;
    if (page >= 1 && page <= logsData.value.last_page) {
        currentPage.value = page;
        loadLogs();
    }
};

const toggleLogDetails = (logId: number) => {
    const index = expandedLogs.value.indexOf(logId);
    if (index > -1) expandedLogs.value.splice(index, 1);
    else expandedLogs.value.push(logId);
};

const hasDetails = (log: ActivityLogEntry): boolean => Object.keys(log.formatted_properties ?? {}).length > 0;

const formatValue = (value: unknown): string => JSON.stringify(value, null, 2) ?? '';

const actionIcon = (action: string): Component => {
    const icons: Record<string, Component> = {
        created: Plus,
        updated: Pencil,
        deleted: Trash2,
        viewed: Eye,
        exported: Upload,
        imported: DownloadCloud,
        restored: RefreshCw,
        accessed: Eye,
        validated: ShieldCheck,
        approved: ShieldCheck,
        rejected: Trash2,
        archived: Download,
        logged_in: LockKeyhole,
        logged_out: LockKeyhole,
        password_changed: LockKeyhole,
        synced: RefreshCw,
    };
    return icons[action] ?? ScrollText;
};

const actionBadgeClass = (action: string): string => {
    const classes: Record<string, string> = {
        created: 'bg-emerald-50 text-emerald-600',
        updated: 'bg-sky-50 text-sky-600',
        deleted: 'bg-rose-50 text-rose-600',
        viewed: 'bg-slate-100 text-slate-500',
        exported: 'bg-violet-50 text-violet-600',
        imported: 'bg-indigo-50 text-indigo-600',
        restored: 'bg-amber-50 text-amber-600',
        accessed: 'bg-slate-100 text-slate-500',
        synced: 'bg-cyan-50 text-cyan-600',
    };
    return classes[action] ?? 'bg-slate-100 text-slate-500';
};

onMounted(() => {
    loadLogs();
});
</script>
