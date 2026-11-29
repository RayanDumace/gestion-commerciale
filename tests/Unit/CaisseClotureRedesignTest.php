<?php

function clotureSource(string $chemin): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/'.$chemin);

    expect($source)->not->toBeFalse();

    return $source;
}

it('rebuilds the closure panel around four lossless groups and lazy sections', function () {
    $panneau = clotureSource('resources/js/pages/Caisse/panels/CloturePanel.vue');
    $composable = clotureSource('resources/js/composables/useCaisseWorkspace.ts');

    expect($panneau)
        ->toStartWith('<template>')
        ->toContain('<script setup lang="ts">')
        ->toContain('📅 Clôture Journalière')
        ->toContain('📊 Bilan de la journée')
        ->toContain("const groupes = ['Bilan', 'Détails', 'Contrôle', 'Historique']")
        ->toContain('Date automatique')
        ->toContain('synthese')
        ->toContain('factures')
        ->toContain('encaissements')
        ->toContain('decaissements')
        ->toContain('mouvements')
        ->toContain('arrete')
        ->toContain('rapprochements')
        ->toContain('validation')
        ->toContain('historique')
        ->toContain('PaginationSimple')
        ->toContain('@change="changerPage"')
        ->toContain('chargerSection(1)')
        ->not->toContain('/cloture-journee/statistiques')
        ->not->toContain('console.log(');

    expect($composable)
        ->toContain("getJson<ResumeCloture>('/api/caisse/cloture'")
        ->toContain('chargerSectionCloture')
        ->toContain('cloturePagination')
        ->toContain('clotureTotaux')
        ->toContain('definirDateCloture')
        ->toContain('ouvrirCloture')
        ->toContain('fermerCloture')
        ->toContain('validerCloture')
        ->toContain('reinitialiserSectionsCloture');
});

it('turns the old closure screen into a workspace wrapper', function () {
    $source = clotureSource('resources/js/components/viewsExSafe/ClotureJournaliere.vue');

    expect($source)
        ->toStartWith('<template>')
        ->toContain('onglet-initial="cloture"')
        ->toContain(':compact="true"')
        ->toContain("import Workspace from '@/pages/Caisse/Workspace.vue';")
        ->not->toContain('axiosInstance')
        ->not->toContain('alert(')
        ->not->toContain('console.log(');
});

it('wires the real server-side closure window and lazy section endpoints', function () {
    $routes = clotureSource('routes/exsafe.php');
    $controleur = clotureSource('app/Http/Controllers/CaisseClotureController.php');
    $mouvements = clotureSource('app/Http/Controllers/MouvementCaisseController.php');
    $modele = clotureSource('app/Models/ClotureJournaliere.php');

    expect($routes)
        ->toContain("Route::get('/cloture'")
        ->toContain("Route::get('/cloture/sections/{section}'")
        ->toContain("'synthese|factures|encaissements|decaissements|mouvements|arrete|rapprochements|validation|ecarts|historique'")
        ->toContain("Route::post('/cloture-journaliere/ouvrir'")
        ->toContain("Route::post('/cloture-journaliere/fermer'");

    expect($controleur)
        ->toContain('private const PAR_PAGE = 10')
        ->toContain("'cle' => 'synthese'")
        ->toContain("'cle' => 'factures'")
        ->toContain("'cle' => 'encaissements'")
        ->toContain("'cle' => 'decaissements'")
        ->toContain("'cle' => 'mouvements'")
        ->toContain("'cle' => 'arrete'")
        ->toContain("'cle' => 'rapprochements'")
        ->toContain("'cle' => 'validation'")
        ->toContain("'cle' => 'ecarts'")
        ->toContain("'cle' => 'historique'")
        ->toContain('->forPage($page, self::PAR_PAGE)');

    expect($mouvements)
        ->toContain('private function etatFenetreCloture(')
        ->toContain('private function verifierFenetreCloture(')
        ->toContain('$fenetre->ouverte_le = now();')
        ->toContain('$fenetre->fermee_le = now();')
        ->toContain('423');

    expect($modele)
        ->toContain("'ouverte_le'")
        ->toContain("'fermee_le'")
        ->toContain("'ouvert_par'")
        ->toContain("'ferme_par'");
});
