<?php

function proformaSource(): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');
}

test('proforma groups client, commercial and agency in one compact section', function (): void {
    $source = proformaSource();

    expect($source)
        ->toContain('title="Client, commercial & agence"')
        ->toContain('overflow-visible')
        ->toContain('class="relative z-40"')
        ->toContain('ref="champAgenceRef"')
        ->not->toContain('title="Agence / dépôt / entrepôt"')
        ->toContain('step="2"')
        ->toContain('step="3"')
        ->not->toContain('step="4"');
});

test('proforma selected client is displayed as a compact strip', function (): void {
    $source = proformaSource();

    expect($source)
        ->toContain('max-w-[180px] truncate')
        ->toContain('gap-x-3 gap-y-1 rounded-lg border border-emerald-200')
        ->not->toContain('grid grid-cols-1 gap-1.5 text-xs text-slate-600 md:grid-cols-2');
});

test('proforma service lines fill the row instead of leaving empty columns', function (): void {
    $source = proformaSource();

    expect($source)
        ->toContain('<div v-if="ligne.type !== \'service\'" class="w-20 shrink-0">')
        ->toContain('<div v-if="ligne.type !== \'service\'" class="w-28 shrink-0">')
        ->toContain("ligne.type === 'service' ? 'Service' :");
});

test('proforma discounts and taxes use one grid without duplicated panels', function (): void {
    $source = proformaSource();

    expect($source)
        ->not->toContain('min-h-[60px]')
        ->not->toContain('Détails de la remise')
        ->not->toContain('Solde à payer :</span> À définir')
        ->toContain('<SummaryPanel title="Récapitulatif">')
        ->not->toContain('<SummaryRow label="Numéro"')
        ->not->toContain('<SummaryRow label="Date"')
        ->not->toContain('<SummaryRow label="Articles"');
});
