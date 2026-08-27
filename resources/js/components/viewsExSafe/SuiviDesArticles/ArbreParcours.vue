<template>
    <div class="arbre-parcours flex flex-col gap-2">
        <template v-for="node in nodes" :key="node.id">
            <div class="flex items-stretch gap-0">
                <div
                    v-if="depth > 0"
                    class="flex shrink-0 flex-col items-center"
                    :style="{ width: '20px' }"
                >
                    <div class="h-3 w-px shrink-0 bg-green-400" />
                    <div class="h-px w-3 shrink-0 bg-green-400" />
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-1">
                    <div
                        class="node-movement flex flex-wrap items-center gap-x-3 gap-y-1 rounded-md border px-3 py-2 text-sm shadow-sm"
                        :class="nodeClass(node.type)"
                    >
                        <span class="font-medium text-gray-800">{{ formatDate(node.date) }}</span>
                        <span class="rounded px-1.5 py-0.5 text-xs font-medium" :class="badgeClass(node.type)">
                            {{ node.type_label ?? node.type }}
                        </span>
                        <span class="text-gray-600">{{ node.agency_name ?? '-' }}</span>
                        <span v-if="node.source_agency_name" class="text-gray-500 text-xs">
                            ← {{ node.source_agency_name }}
                        </span>
                        <span v-if="node.destination_agency_name && node.type !== 'IN'" class="text-gray-500 text-xs">
                            → {{ node.destination_agency_name }}
                        </span>
                        <span class="ml-auto font-medium text-gray-900">{{ formatNum(node.quantity) }}</span>
                        <span v-if="node.reference" class="text-gray-500 text-xs">{{ node.reference }}</span>
                    </div>
                    <div v-if="(node.children ?? []).length" class="pl-4">
                        <ArbreParcours :nodes="node.children" :depth="depth + 1" />
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ nodes: any[]; depth?: number }>(), { depth: 0 })

function formatDate (d: string | null | undefined): string {
    if (!d) return '-'
    const s = typeof d === 'string' ? d.slice(0, 19).replace('T', ' ') : ''
    if (!s) return '-'
    const [datePart, timePart] = s.split(' ')
    if (!datePart) return s
    const [y, m, day] = datePart.split('-')
    return [day, m, y].filter(Boolean).join('/') + (timePart ? ' ' + timePart.slice(0, 5) : '')
}

function formatNum (v: unknown): string {
    if (v == null) return '0'
    return Number(v).toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 3 })
}

function nodeClass (type: string): string {
    if (type === 'IN') return 'border-green-300 bg-green-50'
    if (type === 'TRANSFER') return 'border-amber-300 bg-amber-50'
    return 'border-red-300 bg-red-50'
}

function badgeClass (type: string): string {
    if (type === 'IN') return 'bg-green-200 text-green-800'
    if (type === 'TRANSFER') return 'bg-amber-200 text-amber-800'
    return 'bg-red-200 text-red-800'
}
</script>

<style scoped>
.arbre-parcours .node-movement {
    border-left-width: 3px;
}
</style>
