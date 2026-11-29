<?php

function contenuTableauBordCommercial(): string
{
    $chemin = dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/TableauBordCommercial.vue';

    expect(file_exists($chemin))->toBeTrue('Le composant TableauBordCommercial.vue doit exister.');

    return (string) file_get_contents($chemin);
}

test('the commercial dashboard consumes real invoiced performance data', function (): void {
    $contenu = contenuTableauBordCommercial();

    expect($contenu)
        ->toContain("axiosInstance.get('/api/dashboard-commercial')")
        ->toContain('documents_recents')
        ->toContain('statistiques.ca_mois')
        ->toContain('commissions.value.commission_totale')
        ->toContain('objectifs.value.realisation_mensuelle')
        ->toContain('classement.rang')
        ->toContain('pipeline.ca_proformas')
        ->toContain('encaissement.taux_encaissement')
        ->toContain('sources.value')
        ->toContain('vente directe + BL convertis');
});

test('the commercial dashboard keeps the modern responsive layout and loading states', function (): void {
    $contenu = contenuTableauBordCommercial();

    expect($contenu)
        ->toContain('bg-gradient-to-br from-slate-50 via-white to-emerald-50/70')
        ->toContain('v-for="indicateur in indicateurs"')
        ->toContain('const indicateurs = computed(() => [')
        ->toContain('animate-pulse')
        ->toContain('v-else-if="erreur"')
        ->toContain('Télécharger le PDF')
        ->toContain("from 'lucide-vue-next'")
        ->toContain("from '@/composables/useChiffreAffaireAnalyse'")
        ->toContain('creerGraphiqueEvolution')
        ->toContain('creerGraphiqueBarres')
        ->toContain('creerGraphiqueRepartition')
        ->toContain('detruireGraphiques');
});

test('the commercial dashboard handles both invoicing sources and safe document links', function (): void {
    $contenu = contenuTableauBordCommercial();

    expect($contenu)
        ->toContain('facture_convertie')
        ->toContain('/api/new-factures/')
        ->toContain('/api/factures-vente-direct/')
        ->toContain('/api/bons-commande/')
        ->toContain('const routePdf = (type, id) =>')
        ->toContain('const type = document.type_document || \'facture\'')
        ->toContain('commercial?.initiales')
        ->toContain('documentDetail?.type_document')
        ->not->toContain('arguments[1]')
        ->not->toContain('TODO');
});

test('the commercial dashboard mounts chart canvases before drawing charts', function (): void {
    $contenu = contenuTableauBordCommercial();

    $chargementPosition = strpos($contenu, 'chargement.value = false');
    $nextTickPosition = strpos($contenu, 'await nextTick()');
    $dessinPosition = strpos($contenu, 'dessinerGraphiques()', $nextTickPosition === false ? 0 : $nextTickPosition);

    expect($contenu)
        ->toContain('ref="evolutionChart"')
        ->toContain('ref="clientsChart"')
        ->toContain('ref="sourcesChart"')
        ->and($chargementPosition)->not->toBeFalse()
        ->and($nextTickPosition)->not->toBeFalse()
        ->and($dessinPosition)->not->toBeFalse()
        ->and($chargementPosition)->toBeLessThan($nextTickPosition)
        ->and($nextTickPosition)->toBeLessThan($dessinPosition);
});

test('large dashboard lists are searchable and paginated by ten', function (): void {
    $contenu = contenuTableauBordCommercial();

    expect($contenu)
        ->toContain('const TAILLE_PAGE = 10')
        ->toContain('v-model="recherchePipeline"')
        ->toContain('v-model="rechercheDocuments"')
        ->toContain('pipelineVisibles')
        ->toContain('documentsVisibles')
        ->toContain('allerPagePipeline')
        ->toContain('allerPageDocuments')
        ->toContain('pagesAffichees')
        ->toContain('aria-label="Page précédente du pipeline"')
        ->toContain('aria-label="Page suivante des documents"')
        ->toContain('Aucun document ne correspond à cette recherche.')
        ->and(substr_count($contenu, 'v-if="pipelinePages > 1"'))->toBe(1)
        ->and(substr_count($contenu, 'v-if="documentsPages > 1"'))->toBe(1)
        ->and($contenu)->not->toContain('v-for="document in pipeline.tous || []"')
        ->not->toContain('v-for="document in documents"');
});
