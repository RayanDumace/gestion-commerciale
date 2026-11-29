<?php

use App\Models\Agence;
use App\Models\BonCommande;
use App\Models\Client;
use App\Models\FactureVenteDirect;
use App\Models\Role;
use App\Models\SuiviCreance;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function creerUtilisateurUuidCleanup(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::query()->firstOrCreate([
        'name' => 'super_admin',
    ], [
        'display_name' => 'Super administrateur',
    ]));

    return $user;
}

function creerAgenceUuidCleanup(): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-CLEAN-UUID',
        'libelle' => 'Agence cleanup UUID',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Depot principal',
        'tel_1' => '690000123',
        'responsable' => 'Responsable',
        'email' => 'agence-cleanup-uuid@test.local',
        'statut' => 'active',
    ]);
}

function supprimerColonnesUuidCleanup(string $table, array $columns): void
{
    foreach (DB::select('PRAGMA index_list('.$table.')') as $index) {
        $indexColumns = collect(DB::select('PRAGMA index_info('.$index->name.')'))->pluck('name');
        if ($indexColumns->intersect($columns)->isNotEmpty()) {
            DB::statement('DROP INDEX IF EXISTS '.$index->name);
        }
    }

    Schema::table($table, function (Blueprint $table) use ($columns): void {
        foreach ($columns as $column) {
            try {
                $table->dropForeign([$column]);
            } catch (Throwable) {
                // La contrainte n'existe pas sur toutes les versions du schéma.
            }
        }

        $table->dropColumn($columns);
    });
}

it('filters bons de commande by agency UUID when the integer agency column is dropped', function (): void {
    $user = creerUtilisateurUuidCleanup();
    $agence = creerAgenceUuidCleanup();
    $client = Client::factory()->create();

    BonCommande::query()->create([
        'code_bon_commande' => 'BC-CLEAN-UUID',
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'acheteur' => $client->nom,
        'date_bon_commande' => '2026-11-26',
        'statut' => 'validee',
    ]);

    supprimerColonnesUuidCleanup('bons_commande', ['agence_id']);

    $this->actingAs($user)->getJson('/api/bons-commande')
        ->assertSuccessful()
        ->assertJsonPath('data.0.code_bon_commande', 'BC-CLEAN-UUID');

    $this->actingAs($user)->getJson('/api/bons-commande/statistiques?agence_id='.$agence->uuid)
        ->assertSuccessful()
        ->assertJsonPath('total_bons_commande', 1);
});

it('filters factures vente direct by client and agency UUIDs when integer keys are dropped', function (): void {
    $user = creerUtilisateurUuidCleanup();
    $agence = creerAgenceUuidCleanup();
    $client = Client::factory()->create();

    FactureVenteDirect::query()->create([
        'code_facture' => 'FVD-CLEAN-UUID',
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'acheteur' => $client->nom,
        'vendeur' => 'Vendeur test',
        'mode_paiement' => 'Crédit',
        'date_facture' => '2026-11-26',
        'date_echeance' => '2026-12-26',
        'statut' => 'validée',
        'total_ht' => 1000,
        'total_ttc' => 1193,
        'montant_ht' => 1000,
        'montant_ttc' => 1193,
    ]);

    supprimerColonnesUuidCleanup('facture_vente_directs', ['client_id', 'agence_id']);

    $this->actingAs($user)->getJson('/factures-vente-direct/creances?client_id='.$client->uuid.'&agence_id='.$agence->uuid)
        ->assertSuccessful()
        ->assertJsonFragment(['numero_facture' => 'FVD-CLEAN-UUID']);
});

it('filters suivi creances by UUIDs when integer agency and client keys are dropped', function (): void {
    $user = creerUtilisateurUuidCleanup();
    $agence = creerAgenceUuidCleanup();
    $client = Client::factory()->create();

    supprimerColonnesUuidCleanup('facture_vente_directs', ['agence_id']);
    supprimerColonnesUuidCleanup('suivi_creances', ['client_id']);

    $facture = FactureVenteDirect::query()->create([
        'code_facture' => 'FVD-SUIVI-CLEAN',
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'acheteur' => $client->nom,
        'vendeur' => 'Vendeur test',
        'mode_paiement' => 'Crédit',
        'date_facture' => '2026-11-26',
        'date_echeance' => '2026-12-26',
        'statut' => 'validée',
        'total_ht' => 1000,
        'total_ttc' => 1193,
        'montant_ht' => 1000,
        'montant_ttc' => 1193,
    ]);

    SuiviCreance::query()->create([
        'reference' => 'SC-CLEAN-UUID',
        'facture_uuid' => $facture->uuid,
        'client_uuid' => $client->uuid,
        'montant_initial' => 1193,
        'acompte_initial' => 0,
        'montant_restant' => 1193,
        'statut_suivi' => 'actif',
    ]);

    $this->actingAs($user)->getJson('/api/suivi-creances')
        ->assertSuccessful()
        ->assertJsonPath('data.0.reference', 'SC-CLEAN-UUID');

    $this->actingAs($user)->getJson('/api/suivi-creances?client_id='.$client->uuid)
        ->assertSuccessful()
        ->assertJsonPath('data.0.reference', 'SC-CLEAN-UUID');

    $this->actingAs($user)->getJson('/api/suivi-creances?agence_id='.$agence->uuid)
        ->assertSuccessful()
        ->assertJsonPath('data.0.reference', 'SC-CLEAN-UUID');

    $this->actingAs($user)->getJson('/api/suivi-creances?client_id='.$client->uuid.'&agence_id='.$agence->uuid)
        ->assertSuccessful()
        ->assertJsonPath('data.0.reference', 'SC-CLEAN-UUID');
});
