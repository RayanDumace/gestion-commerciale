<?php

function sourceModalPaiement(): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/GestionCreances.vue');

    expect($source)->not->toBeFalse();

    return $source;
}

test('le modal de paiement adopte une mise en page fluide avec résumé latéral', function (): void {
    $source = sourceModalPaiement();

    expect($source)
        ->toContain('bg-slate-950/70 p-4 backdrop-blur-md')
        ->toContain('rounded-[28px] border border-white/70 bg-white')
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('lg:grid-cols-[minmax(0,1fr)_320px]')
        ->toContain('modal-scrollable min-h-0 flex-1 overflow-y-auto')
        ->toContain('bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900')
        ->toContain('from-indigo-500 via-violet-500 to-fuchsia-500')
        ->toContain('<CreditCard class="h-5 w-5" />')
        ->toContain('lg:sticky lg:top-2')
        ->toContain('Montant à enregistrer')
        ->not->toContain('from-blue-500 via-indigo-500 to-purple-500')
        ->not->toContain('📊 Résumé du paiement');
});

test('le modal de paiement conserve tous les champs et le suivi du solde', function (): void {
    $source = sourceModalPaiement();

    expect($source)
        ->toContain('v-model.number="paiement.montant"')
        ->toContain('v-model="paiement.type_paiement"')
        ->toContain('v-model="paiement.mode_paiement"')
        ->toContain('v-model="paiement.date_paiement"')
        ->toContain('v-model="paiement.caisse_id"')
        ->toContain('v-model="paiement.reference"')
        ->toContain('v-model="paiement.numero_cheque"')
        ->toContain('v-model="paiement.banque_emetteur"')
        ->toContain('v-model="paiement.observations"')
        ->toContain('v-model="paiement.valide_par"')
        ->toContain('v-model="paiement.date_validation"')
        ->toContain('@click="paiement.validation_automatique = !paiement.validation_automatique"')
        ->toContain('role="switch"')
        ->toContain('const toMontantPaiement = (valeur: unknown): number =>')
        ->toContain('const caisseSelectionnee = computed(')
        ->toContain('const libelleModePaiement = computed(')
        ->toContain('const resteApresPaiement = computed(')
        ->toContain('const pourcentagePaiement = computed(')
        ->toContain('@click="paiement.montant = toMontantPaiement(paiement.reste_a_payer)"')
        ->toContain(':disabled="enregistrementPaiementEnCours"')
        ->toContain('@submit.prevent="confirmerPaiement"');
});
