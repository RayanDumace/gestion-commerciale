<script setup lang="ts">
type NouveauteItem = {
    icon: string;
    titre: string;
    badge: string;
    badgeClass: string;
    iconClass: string;
    hoverClass: string;
    dotClass: string;
    footerClass: string;
    description: string;
    points: string[];
    acces: string;
};

defineProps<{ item: NouveauteItem }>();
</script>

<template>
    <article
        :class="[
            'group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl',
            item.hoverClass,
        ]"
    >
        <div class="mb-4 flex items-start justify-between gap-3">
            <div :class="['flex h-11 w-11 items-center justify-center rounded-xl text-xl shadow-sm', item.iconClass]">
                {{ item.icon }}
            </div>
            <span :class="['rounded-full px-2.5 py-1 text-[10px] font-bold tracking-wide uppercase', item.badgeClass]">
                {{ item.badge }}
            </span>
        </div>

        <h3 class="text-sm font-black text-slate-900">{{ item.titre }}</h3>
        <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ item.description }}</p>

        <ul class="mt-4 flex-1 space-y-2">
            <li v-for="point in item.points" :key="point" class="flex items-start gap-2 text-xs text-slate-600">
                <span :class="['mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full', item.dotClass]"></span>
                <span>{{ point }}</span>
            </li>
        </ul>

        <div :class="['mt-5 border-t border-slate-100 pt-3 text-[11px] font-bold', item.footerClass]">
            {{ item.acces }}
        </div>
    </article>
</template>
