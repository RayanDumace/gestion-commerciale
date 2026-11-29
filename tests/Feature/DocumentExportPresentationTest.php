<?php

it('exporte les articles sans décimales inutiles ni informations complémentaires', function () {
    $entreprise = new \App\Models\ParametreSociete([
        'nom' => 'Entreprise test', 'modele_header' => 'minimal', 'modele_footer' => 'simple',
    ]);
    $bonCommande = new \App\Models\BonCommande([
        'code_bon_commande' => 'BC-TEST', 'acheteur' => 'CLTS DIVERS',
        'mode_paiement' => 'CREDIT', 'total_ht' => 42000, 'total_ttc' => 42000,
    ]);
    foreach (['client', 'agence', 'modePaiement'] as $relation) {
        $bonCommande->setRelation($relation, null);
    }
    $bonCommande->setRelation('lignes', collect([(object) [
        'quantite' => 1, 'prix_vente_ht' => 42000, 'type_unite' => 'pack',
        'conditionnement' => 'Carton-6', 'conditionnement_libelle' => 'Bouteille',
        'multiplicateur' => 6,
        'article' => (object) ['nom' => 'Camille DE LABRIE ROUGE 2022 (BORDEAUX)', 'code' => 'VIN-CMLAR-0001'],
    ]]));

    $html = view('pdf.bon-commande-detail', compact('bonCommande', 'entreprise'))->render();

    expect($html)->toContain('1 Carton-6', '42 000 FCFA', 'Exceltax&nbsp; X-I', '© '.date('Y'), 'Support : direction@bizgroupsarl.com')
        ->not->toContain('1,00 Carton-6', 'Informations complémentaires', 'Développé');

    expect(\Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->output())->toStartWith('%PDF-');
});

it('utilise la nouvelle signature sur chaque modèle de pied de page', function () {
    $entreprise = new \App\Models\ParametreSociete;

    foreach (glob(resource_path('views/pdf/partials/footers/*.blade.php')) as $path) {
        $view = 'pdf.partials.footers.'.str_replace('.blade.php', '', basename($path));
        $html = view($view, compact('entreprise'))->render();
        expect($html)->toContain('Exceltax&nbsp; X-I', '© '.date('Y'), 'Support : direction@bizgroupsarl.com')->not->toContain('Développé', 'ExcelTax Safe');
    }
});
