<?php

test('mapping correction page collapses tables and mapping categories behind accordions', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/ImportMapping.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain("import { ChevronDown } from 'lucide-vue-next'")
        ->toContain('const expandedTables = ref<Set<string>>(new Set());')
        ->toContain('const expandedFields = ref<Set<string>>(new Set());')
        ->toContain('const fieldExpansionKey = (tableName: string, fieldName: string): string => `${tableName}_${fieldName}`;')
        ->toContain('const toggleTable = (tableName: string): void => {')
        ->toContain('const toggleField = (tableName: string, fieldName: string): void => {')
        ->toContain('@click="toggleTable(table.table)"')
        ->toContain('@click="toggleField(table.table, field.field)"')
        ->toContain(':aria-expanded="expandedTables.has(table.table)"')
        ->toContain(':aria-expanded="expandedFields.has(fieldExpansionKey(table.table, field.field))"')
        ->toContain('v-show="expandedTables.has(table.table)"')
        ->toContain('v-show="expandedFields.has(fieldExpansionKey(table.table, field.field))"');
});

test('mapping correction page opens the first table while keeping mapping categories closed', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/ImportMapping.vue');

    expect($source)
        ->toContain('if (expandedTables.value.size === 0 && unmappedTables.value.length > 0)')
        ->toContain('expandedTables.value = new Set([unmappedTables.value[0].table]);')
        ->not->toContain('expandedFields.value = new Set(');
});
