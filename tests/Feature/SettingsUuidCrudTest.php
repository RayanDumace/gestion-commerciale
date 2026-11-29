<?php

use App\Models\Agence;
use App\Models\ParametreSociete;
use App\Models\User;
use App\Models\Ville;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function supprimerColonnesEntierParametres(string $table, array $columns): void
{
    foreach ($columns as $column) {
        try {
            Schema::table($table, function (Blueprint $table) use ($column): void {
                $table->dropForeign([$column]);
            });
        } catch (Throwable) {
            // La contrainte n'existe pas sur toutes les versions du schéma.
        }

        if (Schema::hasIndex($table, [$column])) {
            Schema::table($table, function (Blueprint $table) use ($column): void {
                $table->dropIndex([$column]);
            });
        }
    }

    Schema::table($table, function (Blueprint $table) use ($columns): void {
        $table->dropColumn($columns);
    });

    Agence::flushUuidForeignKeyColumnCache();
    Ville::flushUuidForeignKeyColumnCache();
}

function creerVilleParametres(string $nom, string $code): Ville
{
    return Ville::query()->create([
        'code' => $code,
        'nom' => $nom,
        'pays' => 'Cameroun',
    ]);
}

it('gère les villes par UUID lorsque les colonnes d audit entières sont supprimées', function (): void {
    $ville = creerVilleParametres('Douala', 'VILLE-PARAM-UUID');

    supprimerColonnesEntierParametres('villes', ['created_by', 'updated_by']);

    $this->getJson('/api/villes/'.$ville->uuid)
        ->assertSuccessful()
        ->assertJsonPath('uuid', $ville->uuid);

    $response = $this->putJson('/api/villes/'.$ville->uuid, [
        'code' => $ville->code,
        'nom' => 'Douala UUID',
        'pays' => 'Cameroun',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('uuid', $ville->uuid)
        ->assertJsonPath('nom', 'Douala UUID');

    $this->getJson('/api/villes/autocomplete?recherche=Douala%20UUID')
        ->assertSuccessful()
        ->assertJsonPath('0.uuid', $ville->uuid);
});

it('gère les agences par UUID et par ville UUID lorsque la clé étrangère entière est supprimée', function (): void {
    $ville = creerVilleParametres('Yaoundé', 'VILLE-AGENCE-UUID');
    $agence = Agence::query()->create([
        'identifiant' => 'AG-PARAM-UUID',
        'libelle' => 'Agence paramètres UUID',
        'ville' => $ville->nom,
        'ville_uuid' => $ville->uuid,
        'localisation' => 'Centre-ville',
        'depot' => 'Dépôt principal',
        'tel_1' => '690000099',
        'responsable' => 'Responsable test',
        'type_agence' => 'agence',
        'statut' => 'active',
    ]);

    supprimerColonnesEntierParametres('agences', ['ville_id']);

    $response = $this->putJson('/agences/'.$agence->uuid, [
        'identifiant' => $agence->identifiant,
        'libelle' => 'Agence paramètres UUID modifiée',
        'ville' => $ville->nom,
        'ville_uuid' => $ville->uuid,
        'localisation' => 'Centre-ville',
        'depot' => 'Dépôt principal',
        'tel_1' => '690000099',
        'responsable' => 'Responsable test',
        'type_agence' => 'agence',
        'statut' => 'active',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('agence.uuid', $agence->uuid)
        ->assertJsonPath('agence.ville_uuid', $ville->uuid);

    $this->getJson('/agences/'.$agence->uuid)
        ->assertSuccessful()
        ->assertJsonPath('agence.uuid', $agence->uuid);
});

it('met à jour et active une société en utilisant son UUID', function (): void {
    $societe = ParametreSociete::query()->create([
        'nom' => 'Société UUID',
        'nom_court' => 'SUUID',
        'activite' => 'Commerce',
        'num_contribuable' => 'NUI-UUID-001',
        'tel_1' => '690000099',
        'devise' => 'XAF',
        'tva' => 19.25,
    ]);

    $response = $this->putJson('/entreprise', [
        'uuid' => $societe->uuid,
        'societe_uuid' => $societe->uuid,
        'nom' => 'Société UUID modifiée',
        'nom_court' => 'SUUID',
        'activite' => 'Commerce',
        'num_contribuable' => 'NUI-UUID-001',
        'tel_1' => '690000099',
        'devise' => 'XAF',
        'tva' => 19.25,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('data.uuid', $societe->uuid)
        ->assertJsonPath('data.nom', 'Société UUID modifiée');

    $this->actingAs(User::factory()->create())
        ->postJson('/entreprise/'.$societe->uuid.'/activer')
        ->assertSuccessful()
        ->assertJsonPath('active.uuid', $societe->uuid);
});
