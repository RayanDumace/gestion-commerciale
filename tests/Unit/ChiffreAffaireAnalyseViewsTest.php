<?php

function contenuComposantChiffreAffaire(string $nomFichier): string
{
    $chemin = dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/'.$nomFichier;

    expect(file_exists($chemin))->toBeTrue("Le composant {$nomFichier} doit exister.");

    return (string) file_get_contents($chemin);
}

it('fournit à la vue principale tous les filtres, graphiques, classements et exports', function (): void {
    $contenu = contenuComposantChiffreAffaire('ChiffreAffaire.vue');

    expect($contenu)
        ->toContain('/rapports/chiffre-affaire/analyse')
        ->toContain('/rapports/chiffre-affaire/exporter/')
        ->toContain("from '@/composables/useChiffreAffaireAnalyse'")
        ->toContain('date_debut')
        ->toContain('date_fin')
        ->toContain('agence_id')
        ->toContain('commercial_id')
        ->toContain('vendeur_id')
        ->toContain('client_id')
        ->toContain('categorie_id')
        ->toContain('produit_id')
        ->toContain('mode_paiement')
        ->toContain('type_facture')
        ->toContain('rapport.periode?.libelle')
        ->toContain('📈 Analyse')
        ->toContain('🏆 Classements')
        ->toContain('📊 Graphiques')
        ->toContain('📒 Écritures')
        ->toContain('ca_net_ttc')
        ->toContain('encaissements')
        ->toContain('creances')
        ->toContain('creances_recouvrees')
        ->toContain('Créances recouvrées')
        ->toContain('synthese')
        ->toContain('exporter(\'pdf\')')
        ->toContain('exporter(\'xlsx\')')
        ->toContain('exporter(\'csv\')')
        ->and(substr_count($contenu, '<canvas'))->toBeGreaterThanOrEqual(3)
        ->and($contenu)->not->toContain('TODO')
        ->not->toContain("alert('Fonctionnalité");
});

it('fournit à la vue mensuelle le filtre mois/année, les KPIs et les mêmes analyses', function (): void {
    $contenu = contenuComposantChiffreAffaire('ChiffreMensuelComptable.vue');

    expect($contenu)
        ->toContain('/rapports/chiffre-affaire/analyse')
        ->toContain('/rapports/chiffre-affaire/exporter/')
        ->toContain("from '@/composables/useChiffreAffaireAnalyse'")
        ->toContain('filtres.mois')
        ->toContain('filtres.annee')
        ->toContain('filtres.agence_id')
        ->toContain('filtres.commercial_id')
        ->toContain('filtres.vendeur_id')
        ->toContain('filtres.client_id')
        ->toContain('filtres.categorie_id')
        ->toContain('filtres.produit_id')
        ->toContain('filtres.mode_paiement')
        ->toContain('filtres.type_facture')
        ->toContain('rapport.periode?.libelle')
        ->toContain('Indicateurs clés')
        ->toContain('Synthèse automatique')
        ->toContain('Classements')
        ->toContain('Écritures comptables')
        ->toContain('ca_net_ttc')
        ->toContain('encaissements')
        ->toContain('creances')
        ->toContain('creances_recouvrees')
        ->toContain('Créances recouvrées')
        ->toContain('exporter(\'pdf\')')
        ->toContain('exporter(\'xlsx\')')
        ->toContain('exporter(\'csv\')')
        ->and(substr_count($contenu, '<canvas'))->toBeGreaterThanOrEqual(2)
        ->and($contenu)->not->toContain('TODO')
        ->not->toContain("alert('Fonctionnalité");
});

it('partage la logique de formatage et de graphiques entre les deux vues', function (): void {
    $chemin = dirname(__DIR__, 2).'/resources/js/composables/useChiffreAffaireAnalyse.js';

    expect(file_exists($chemin))->toBeTrue();

    $contenu = (string) file_get_contents($chemin);

    expect($contenu)
        ->toContain("from 'chart.js'")
        ->toContain('export const formatMontant')
        ->toContain('export const parametresAnalyse')
        ->toContain('export const creerGraphiqueEvolution')
        ->toContain('export const creerGraphiqueRepartition');
});
