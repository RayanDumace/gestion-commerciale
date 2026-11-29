<?php

use App\Models\Agence;
use App\Models\Caisse;
use App\Models\FactureVenteDirect;
use App\Models\ModePaiement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('accepts uuid foreign keys when registering a facture paiement', function (): void {
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'identifiant' => 'AG-010',
        'libelle' => 'Agence Paiement',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Depot 1',
        'tel_1' => '690000010',
        'responsable' => 'Responsable',
        'email' => 'agence-paiement@test.local',
    ]);
    $caisse = Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'Caisse Test',
        'statut' => 'active',
    ]);
    $caissier = \App\Models\Caissier::query()->create([
        'nom' => 'Test',
        'prenom' => 'Caissier',
        'email' => 'caissier@test.local',
        'telephone' => '690000011',
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'date_affectation' => now()->toDateString(),
    ]);
    $caisse->caissiers()->attach($caissier->uuid);
    $modePaiement = ModePaiement::query()->create([
        'libelle' => 'Espèces',
        'code' => 'ESP2',
    ]);
    $facture = FactureVenteDirect::query()->create([
        'code_facture' => 'FVD-PAY-001',
        'type_facture' => 'proforma',
        'type_document' => 'proforma',
        'agence_id' => $agence->id,
        'acheteur' => 'Acheteur',
        'vendeur' => 'Vendeur',
        'mode_paiement' => 'Crédit',
        'date_facture' => now(),
        'date_echeance' => now()->addDays(30),
        'statut' => 'validée',
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'total_ttc' => 1000,
        'montant_ttc' => 1000,
        'acompte' => 0,
        'remise' => 0,
        'escompte' => 0,
        'tva' => 0,
        'precompte' => 0,
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/api/factures/creances/paiement', [
            'facture_uuid' => $facture->uuid,
            'type_creance' => 'facture_vente_direct',
            'montant' => 500,
            'mode_paiement_uuid' => $modePaiement->uuid,
            'caisse_uuid' => $caisse->uuid,
            'date_paiement' => now()->toDateString(),
        ]);

    $response->assertSuccessful();
});
