<?php

test('les suggestions du bon de commande passent au-dessus des sections suivantes', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/BonCommande.vue');

    expect(substr_count($component, 'overflow-visible'))->toBeGreaterThanOrEqual(3)
        ->and(substr_count($component, 'compact'))->toBeGreaterThanOrEqual(7)
        ->and($component)->toContain('title="Document de référence"')
        ->and($component)->toContain('class="relative z-[60]')
        ->and($component)->toContain('title="Client & commercial"')
        ->and($component)->toContain('class="relative z-50')
        ->and($component)->toContain('title="Articles commandés"')
        ->and($component)->toContain('class="relative z-40')
        ->and($component)->toContain('Rechercher un article…')
        ->and($component)->toContain('articleSuggestionsPosition')
        ->and($component)->toContain('class="fixed z-[2000] overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-2xl ring-1 ring-slate-900/10"')
        ->and($component)->not->toContain('class="absolute top-full left-0 z-30 mt-1 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"')
        ->and($component)->toContain('class="grid grid-cols-12 items-end gap-2"')
        ->and($component)->not->toContain('class="mb-3 flex items-center justify-between gap-3"')
        ->and($component)->not->toContain('<label class="mb-1 block text-xs font-medium text-slate-600">Quantité</label>')
        ->and($component)->not->toContain('description="')
        ->and($component)->not->toContain('subtitle=')
        ->and($component)->not->toContain('Si vous saisissez un numéro de proforma')
        ->and($component)->not->toContain("La sélection d'une agence est obligatoire")
        ->and(substr_count($component, 'class="grid grid-cols-12 items-center gap-2"'))->toBe(2)
        ->and($component)->not->toContain('class="grid grid-cols-1 gap-5 md:grid-cols-2"')
        ->and($component)->toContain('aria-label="Type de client"')
        ->and($component)->toContain('aria-label="Client"')
        ->and($component)->toContain('client(s) disponible(s)')
        ->and($component)->toContain('title="Changer de client"')
        ->and($component)->toContain('aria-label="Agence"')
        ->and($component)->toContain('aria-label="Mode de paiement"')
        ->and($component)->toContain('aria-label="Date de livraison souhaitée"');
});

test('le bon de commande présente des résumés et des formulaires en modales', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/BonCommande.vue');

    expect($component)
        ->toContain('title="Informations, client & agence"')
        ->toContain('title="Articles, taxes & commentaire"')
        ->toContain('ouvrirModal(\'informations\')')
        ->toContain('ouvrirModal(\'articles-taxes\')')
        ->toContain("activeModal === 'informations'")
        ->toContain("activeModal === 'articles-taxes'")
        ->toContain('function annulerModal()')
        ->toContain('function validerModal()')
        ->toContain('function uniteLigne(ligne)')
        ->toContain('unite: uniteLigne(article)');
});

test('le bon de commande aligne unités et sous-conditionnements sur les autres documents', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/BonCommande.vue');

    expect($component)
        ->toContain('function conditionnementLigne(ligne)')
        ->toContain('function uniteLigne(ligne)')
        ->toContain('sous_conditionnement_nom:')
        ->toContain('sous_conditionnement_libelle:')
        ->toContain('sous_conditionnement_multiplicateur:')
        ->toContain('ligne.unite = uniteLigne(ligne)')
        ->toContain('{{ ligne.unite || uniteLigne(ligne) || \'unité\' }}')
        ->not->toContain('v-if="ligne.prix_pour === \'pack\' && ligne.unite"');
});
