<?php

use App\Http\Controllers\BonCommandeController;
use App\Models\BonCommande;

test('le filtre annule retrouve les bons de commande enregistres avec annulee', function (): void {
    expect(BonCommandeController::statutsPourFiltre('annule'))
        ->toContain('annulee')
        ->and(BonCommandeController::statutsPourFiltre('annulé'))
        ->toContain('annulee')
        ->and(BonCommandeController::statutsPourFiltre('annulee'))
        ->toContain('annulee');
});

test('le filtre valide retrouve les bons de commande enregistres avec validee', function (): void {
    expect(BonCommandeController::statutsPourFiltre('valide'))
        ->toContain('validee')
        ->and(BonCommandeController::statutsPourFiltre('validé'))
        ->toContain('validee');
});

test('les statuts simples restent inchanges', function (): void {
    expect(BonCommandeController::statutsPourFiltre('brouillon'))->toBe(['brouillon'])
        ->and(BonCommandeController::statutsPourFiltre('en_attente'))->toBe(['en_attente']);
});

test('le modele reconnait les differents formats de statut annule', function (): void {
    $bonCommande = new BonCommande(['statut' => 'annulee']);

    expect($bonCommande->isAnnule())->toBeTrue()
        ->and((new BonCommande(['statut' => 'annule']))->isAnnule())->toBeTrue()
        ->and((new BonCommande(['statut' => 'validee']))->isValide())->toBeTrue();
});
