<?php

use App\Http\Controllers\FactureController;
use App\Models\Agence;
use App\Models\Caissier;
use App\Models\Client;
use App\Models\EcritureComptable;
use App\Models\Facture;
use App\Models\LigneEcriture;
use App\Models\ModePaiement;
use App\Models\Paiement;
use App\Models\SuiviCreance;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * Simule le schéma MySQL migré où les colonnes de clés étrangères entières
 * ont été supprimées au profit des colonnes UUID.
 */
function dropFactureCleanupLegacyForeignKeys(): void
{
    $columns = [
        'factures' => ['agence_id', 'client_id'],
        'suivi_creances' => ['client_id', 'facture_id'],
        'paiements' => ['facture_id', 'facture_vente_direct_id'],
    ];

    foreach ($columns as $table => $tableColumns) {
        foreach ($tableColumns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            Schema::table($table, static function (Blueprint $blueprint) use ($column): void {
                $blueprint->renameColumn($column, 'legacy_'.$column);
            });
        }
    }

    foreach ([Agence::class, Caissier::class, Client::class, EcritureComptable::class, Facture::class, LigneEcriture::class, Paiement::class, SuiviCreance::class] as $modelClass) {
        $modelClass::flushUuidForeignKeyColumnCache();
    }
}

it('normalise les colonnes de clés étrangères sur les modèles de facturation', function (): void {
    foreach ([Caissier::class, EcritureComptable::class, LigneEcriture::class, Paiement::class, SuiviCreance::class] as $modelClass) {
        expect(class_uses_recursive($modelClass))
            ->toContain(\App\Models\Concerns\NormalizesSyncColumns::class);
    }
});

it('ne laisse pas de filtres bruts de clés étrangères dans FactureController', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/FactureController.php');

    foreach ([
        "where('agence_id'",
        "whereIn('agence_id'",
        "where('client_id'",
        "whereNotNull('client_id'",
        "where('facture_id'",
        "where('facture_vente_direct_id'",
        "where('mode_paiement_id'",
    ] as $rawFilter) {
        expect($source)->not->toContain($rawFilter);
    }

    expect(FactureController::class)->toBeString();
});

it('filtre les factures avec des identifiants UUID quand les colonnes entières ont été supprimées', function (): void {
    dropFactureCleanupLegacyForeignKeys();

    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'identifiant' => 'AG-UUID-CLEAN-1',
        'libelle' => 'Agence UUID',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Depot UUID',
        'tel_1' => '690000100',
        'responsable' => 'Responsable',
        'email' => 'agence-uuid-clean@test.local',
        'statut' => 'active',
    ]);
    $autreAgence = Agence::query()->create([
        'identifiant' => 'AG-UUID-CLEAN-2',
        'libelle' => 'Autre agence UUID',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Autre depot UUID',
        'tel_1' => '690000101',
        'responsable' => 'Responsable',
        'email' => 'autre-agence-uuid-clean@test.local',
        'statut' => 'active',
    ]);
    $client = Client::factory()->create();
    $autreClient = Client::factory()->create();

    $facture = Facture::query()->create([
        'code_facture' => 'F-UUID-CLEAN-1',
        'agence_uuid' => $agence->uuid,
        'client_uuid' => $client->uuid,
        'statut' => 'validee',
        'date_facture' => now()->toDateString(),
        'date_echeance' => now()->addDays(10)->toDateString(),
        'total_ttc' => 1000,
        'montant_ttc' => 1000,
    ]);
    Facture::query()->create([
        'code_facture' => 'F-UUID-CLEAN-2',
        'agence_uuid' => $autreAgence->uuid,
        'client_uuid' => $autreClient->uuid,
        'statut' => 'validee',
        'date_facture' => now()->toDateString(),
        'date_echeance' => now()->addDays(10)->toDateString(),
        'total_ttc' => 2000,
        'montant_ttc' => 2000,
    ]);

    $modePaiement = ModePaiement::query()->create([
        'libelle' => 'Espèces',
        'code' => 'ESP-CLEAN',
    ]);
    $paiement = Paiement::query()->create([
        'facture_uuid' => $facture->uuid,
        'mode_paiement_uuid' => $modePaiement->uuid,
        'montant' => 100,
        'date_paiement' => now()->toDateString(),
        'type_paiement' => 'acompte',
    ]);

    $this->actingAs($user)
        ->getJson('/api/factures?agence_id='.$agence->uuid)
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.code_facture', 'F-UUID-CLEAN-1');

    $this->actingAs($user)
        ->getJson('/api/factures/creances/liste?client_id='.$client->uuid)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.numero_facture', 'F-UUID-CLEAN-1');

    $this->actingAs($user)
        ->getJson('/api/factures/statistiques?agence_id='.$agence->uuid)
        ->assertOk()
        ->assertJsonPath('total_factures', 1);

    $clients = $this->actingAs($user)
        ->getJson('/api/factures/creances/clients?agence_id='.$agence->uuid)
        ->assertOk()
        ->json();

    expect(collect($clients)->pluck('id')->all())
        ->toContain($client->id)
        ->not->toContain($autreClient->id);

    $this->actingAs($user)
        ->getJson('/api/factures/'.$facture->id.'/historique-paiements')
        ->assertOk()
        ->assertJsonFragment(['reference' => $paiement->reference]);
});
