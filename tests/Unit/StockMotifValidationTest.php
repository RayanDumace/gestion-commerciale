<?php

use App\Models\EntreeStock;
use App\Models\SortieStock;
use Tests\TestCase;

uses(TestCase::class);

it('expose tous les motifs d’entrée attendus', function () {
    expect(EntreeStock::MOTIFS)
        ->toContain('Retour de Marchandise')
        ->toContain('Erreur de Comptage')
        ->toContain('Correction d\'Inventaire')
        ->toContain('Approvisionnement');
});

it('valide les champs obligatoires d’un retour de marchandise en entrée', function () {
    $entree = new EntreeStock([
        'motif' => 'Retour de Marchandise',
    ]);

    $rules = $entree->getValidationRules();

    expect($rules['motif_retour'])->toContain('required')
        ->and($rules['etat_produit'])->toContain('required')
        ->and($rules['remise_stock_possible'])->toContain('required')
        ->and($entree->validateMotifSpecificFields())->not->toBeEmpty();
});

it('accepte un retour de marchandise en entrée correctement renseigné', function () {
    $entree = new EntreeStock([
        'motif' => 'Retour de Marchandise',
        'motif_retour' => 'retour_client',
        'etat_produit' => 'bon_etat',
        'remise_stock_possible' => 'oui',
    ]);

    expect($entree->validateMotifSpecificFields())->toBe([]);
});

it('exige les stocks et le responsable pour une erreur de comptage en entrée', function () {
    $entree = new EntreeStock([
        'motif' => 'Erreur de Comptage',
    ]);

    $rules = $entree->getValidationRules();

    expect($rules['stock_theorique'])->toContain('required')
        ->and($rules['stock_physique'])->toContain('required')
        ->and($rules['responsable_inventaire'])->toContain('required')
        ->and($rules['date_inventaire'])->toContain('required')
        ->and($rules['detail_motif'])->toContain('required')
        ->and($entree->validateMotifSpecificFields())->toHaveCount(5);
});

it('accepte une erreur de comptage en entrée correctement renseignée', function () {
    $entree = new EntreeStock([
        'motif' => 'Erreur de Comptage',
        'stock_theorique' => 10,
        'stock_physique' => 12,
        'responsable_inventaire' => 'Jean',
        'date_inventaire' => '2026-11-08',
        'detail_motif' => 'Écart constaté lors du comptage mensuel',
    ]);

    expect($entree->validateMotifSpecificFields())->toBe([]);
});

it('expose tous les motifs de sortie attendus', function () {
    expect(SortieStock::MOTIFS)
        ->toContain('Approvisionnement')
        ->toContain('Erreur de Comptage')
        ->toContain('Retour fournisseur')
        ->toContain('Dépréciation');
});

it('valide les champs obligatoires d’un retour fournisseur en sortie', function () {
    $sortie = new SortieStock([
        'motif' => 'Retour fournisseur',
    ]);

    $rules = $sortie->getValidationRules();

    expect($rules['fournisseur'])->toContain('required')
        ->and($rules['numero_bon_retour'])->toContain('required')
        ->and($rules['motif_retour_fournisseur'])->toContain('required')
        ->and($rules['etat_produit'])->toContain('required')
        ->and($rules['date_constat'])->toContain('required')
        ->and($sortie->validateMotifSpecificFields())->toHaveCount(5);
});

it('accepte un retour fournisseur en sortie correctement renseigné', function () {
    $sortie = new SortieStock([
        'motif' => 'Retour fournisseur',
        'fournisseur' => 'Fournisseur ABC',
        'numero_bon_retour' => 'BR-001',
        'motif_retour_fournisseur' => 'Produit défectueux',
        'etat_produit' => 'Inutilisable',
        'date_constat' => '2026-11-08',
    ]);

    expect($sortie->validateMotifSpecificFields())->toBe([]);
});

it('exige les stocks et le commentaire pour une erreur de comptage en sortie', function () {
    $sortie = new SortieStock([
        'motif' => 'Erreur de Comptage',
    ]);

    $rules = $sortie->getValidationRules();

    expect($rules['stock_theorique'])->toContain('required')
        ->and($rules['stock_physique'])->toContain('required')
        ->and($rules['responsable_comptage'])->toContain('required')
        ->and($rules['date_comptage'])->toContain('required')
        ->and($rules['commentaire'])->toContain('required')
        ->and($sortie->validateMotifSpecificFields())->toHaveCount(5);
});

it('accepte une erreur de comptage en sortie correctement renseignée', function () {
    $sortie = new SortieStock([
        'motif' => 'Erreur de Comptage',
        'stock_theorique' => 20,
        'stock_physique' => 18,
        'responsable_comptage' => 'Marie',
        'date_comptage' => '2026-11-08',
        'commentaire' => 'Deux unités manquantes lors du comptage',
    ]);

    expect($sortie->validateMotifSpecificFields())->toBe([]);
});

it('applique les règles de livraison client à la vente commerciale', function () {
    $sortie = new SortieStock([
        'motif' => 'Vente commerciale',
    ]);

    $rules = $sortie->getValidationRules();

    expect($rules['client'])->toContain('required')
        ->and($rules['numero_commande'])->toContain('required')
        ->and($rules['date_commande'])->toContain('required')
        ->and($rules['mode_livraison'])->toContain('required');
});
