<script setup lang="ts">
import { Dialog, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import axiosInstance from '@/lib/axios';
import { Users, X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogOverlay, DialogPortal, DialogTrigger } from 'reka-ui';
import { onMounted, onUnmounted, ref } from 'vue';

interface OnlineUser {
    id: number;
    name: string;
    role: string;
    connected_at: string;
    is_self: boolean;
}

const open = ref(false);
const users = ref<OnlineUser[]>([]);
const count = ref<number | null>(null);
const loading = ref(false);
const error = ref('');
let timer: ReturnType<typeof setInterval> | undefined;
let request: AbortController | undefined;

async function refresh() {
    if (request) return;
    const controller = new AbortController();
    request = controller;
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/online-users', {
            signal: controller.signal,
            timeout: 10000,
            headers: { Accept: 'application/json' },
        });
        users.value = response.data.users;
        count.value = response.data.count;
        error.value = '';
    } catch (failure: any) {
        if (!controller.signal.aborted) {
            error.value = 'Impossible d’actualiser les connexions. Réessayez.';
            count.value = null;
            if ([401, 403].includes(failure.response?.status)) {
                users.value = [];
                open.value = false;
                clearInterval(timer);
            }
        }
    } finally {
        request = undefined;
        loading.value = false;
    }
}

function connectionTime(value: string) {
    return new Intl.DateTimeFormat('fr-FR', {
        timeZone: 'Africa/Douala',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }).format(new Date(value));
}

onMounted(() => {
    void refresh();
    timer = setInterval(refresh, 30000);
});
onUnmounted(() => {
    clearInterval(timer);
    request?.abort();
});
</script>

<template>
    <Dialog
        v-model:open="open"
        @update:open="
            (value) => {
                if (value) refresh();
            }
        "
    >
        <DialogTrigger as-child>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full bg-green-700 px-2.5 py-1 text-xs font-bold text-white transition-colors hover:bg-green-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700"
                :aria-label="
                    count === null
                        ? 'Afficher les personnes connectées'
                        : `${count} personne${count > 1 ? 's' : ''} connectée${count > 1 ? 's' : ''}, afficher la liste`
                "
                title="Personnes connectées"
            >
                <Users class="h-3.5 w-3.5" aria-hidden="true" />
                <span aria-live="polite">{{ count ?? '—' }}</span>
            </button>
        </DialogTrigger>
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-[1100] bg-black/40" />
            <DialogContent
                class="fixed top-1/2 left-1/2 z-[1101] w-[calc(100%-2rem)] max-w-2xl -translate-x-1/2 -translate-y-1/2 rounded-xl bg-white p-6 shadow-xl"
            >
                <DialogHeader class="pr-8">
                    <DialogTitle class="text-lg font-bold text-green-800"
                        >Personnes connectées <span v-if="count !== null">({{ count }})</span></DialogTitle
                    >
                    <DialogDescription class="text-sm text-gray-500">
                        Vous êtes inclus dans cette liste. Les connexions fermées disparaissent sous deux minutes.
                    </DialogDescription>
                </DialogHeader>
                <p v-if="error" role="alert" class="mt-4 text-sm text-red-700">{{ error }}</p>
                <p v-if="loading && count === null && !error" role="status" class="mt-4 animate-pulse text-sm text-gray-500">
                    Chargement des connexions…
                </p>
                <div v-if="!error && count !== null" class="mt-4 max-h-[60vh] overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 bg-green-50 text-green-900">
                            <tr>
                                <th scope="col" class="px-3 py-3 font-semibold">Nom</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Rôle</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Connecté depuis (Douala)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="person in users" :key="person.id">
                                <td class="px-3 py-3 font-medium text-gray-800">
                                    {{ person.name }} <span v-if="person.is_self" class="text-xs text-green-700">(vous)</span>
                                </td>
                                <td class="px-3 py-3 text-gray-600">{{ person.role }}</td>
                                <td class="px-3 py-3 whitespace-nowrap text-gray-600">
                                    <time :datetime="person.connected_at">{{ connectionTime(person.connected_at) }}</time>
                                </td>
                            </tr>
                            <tr v-if="users.length === 0">
                                <td colspan="3" class="px-3 py-6 text-center text-gray-500">Aucune personne connectée.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex justify-end">
                    <button
                        type="button"
                        :disabled="loading"
                        class="rounded-lg border border-green-200 px-3 py-2 text-sm font-semibold text-green-800 hover:bg-green-50 disabled:opacity-50"
                        @click="refresh"
                    >
                        {{ loading ? 'Actualisation…' : 'Actualiser' }}
                    </button>
                </div>
                <DialogClose class="absolute top-4 right-4 rounded p-1 text-gray-500 hover:bg-gray-100" aria-label="Fermer">
                    <X class="h-5 w-5" />
                </DialogClose>
            </DialogContent>
        </DialogPortal>
    </Dialog>
</template>
