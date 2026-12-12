<?php

use App\Models\Agence;
use App\Models\Client;
use App\Models\Proforma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerAgenceProformaAcheteur(string $suffixe): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-PRO-ACH-'.$suffixe,
        'libelle' => 'AGENCE PROFORMA ACHETEUR '.$suffixe,
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-PRO-ACH-'.$suffixe,
        'tel_1' => '600000177',
        'responsable' => 'Responsable test',
        'type_agence' => 'agence',
        'statut' => 'active',
    ]);
}

it('enregistre l acheteur saisi lors de la creation du proforma', function (): void {
    $client = Client::factory()->create();
    $agence = creerAgenceProformaAcheteur('A');
    $utilisateur = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);

    $reponse = $this->actingAs($utilisateur)->postJson('/proforma', [
        'client_type' => 'client',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'acheteur' => 'Jean Acheteur Test',
        'mode_paiement' => 'APRES_VALIDATION',
        'tva_global' => 0,
        'articles' => [
            [
                'nom' => 'Article libre proforma',
                'quantite' => 2,
                'unite' => 'Piece',
                'prix_pour' => 'piece',
                'type_unite' => 'piece',
                'prix_vente_ht' => 1000,
                'remise' => 0,
                'taux_tva' => 0,
                'multiplicateur' => 1,
            ],
        ],
    ])->assertOk();

    $proforma = Proforma::query()->latest('id')->first();

    expect($proforma)->not->toBeNull()
        ->and($proforma->acheteur)->toBe('Jean Acheteur Test')
        ->and($proforma->lignes)->toHaveCount(1)
        ->and($reponse->json('proforma.acheteur'))->toBe('Jean Acheteur Test');
});

it('renvoie l acheteur enregistre lors de la consultation du proforma', function (): void {
    $client = Client::factory()->create();
    $agence = creerAgenceProformaAcheteur('B');

    $proforma = Proforma::query()->create([
        'code_proforma' => 'PR-ACH-B',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'acheteur' => 'Marie Acheteur Test',
        'statut' => 'en_attente',
        'converti' => false,
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'montant_ttc' => 1180,
        'total_ttc' => 1180,
        'date_proforma' => '2026-12-11',
    ]);

    $this->actingAs(User::factory()->create())
        ->getJson('/proforma/'.$proforma->id)
        ->assertOk()
        ->assertJsonPath('acheteur', 'Marie Acheteur Test');
});
