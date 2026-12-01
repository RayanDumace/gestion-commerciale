<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Location;
use App\Models\ModePaiement;
use App\Models\StockParEntrepot;
use App\Models\User;
use App\Models\Vendeur;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createFiltresDependencies(): array
{
    $user = User::factory()->create();

    $agenceA = Agence::query()->create([
        'libelle' => 'Agence Filtre A',
        'identifiant' => 'AFA',
        'ville' => 'Douala',
        'localisation' => 'Akwa',
        'depot' => 'Depot A',
        'tel_1' => '690000010',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);
    $agenceB = Agence::query()->create([
        'libelle' => 'Agence Filtre B',
        'identifiant' => 'AFB',
        'ville' => 'Yaoundé',
        'localisation' => 'Centre',
        'depot' => 'Depot B',
        'tel_1' => '690000011',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);

    $client = Client::query()->create([
        'code' => 'CLI-FILTRE',
        'nom' => 'Client Filtre',
        'type' => 'comptoire',
        'adresse' => 'Douala',
        'telephone' => '690000012',
    ]);
    $article = Article::query()->create([
        'code' => 'ART-FILTRE',
        'nom' => 'Table filtre',
        'prix_vente_ht' => 2000,
        'prix_vente' => 2000,
        'unite' => 'piece',
        'actif' => true,
    ]);
    foreach ([$agenceA, $agenceB] as $agence) {
        StockParEntrepot::query()->create([
            'article_id' => $article->id,
            'entrepot_id' => $agence->id,
            'stock_actuel' => 20,
            'stock_min' => 0,
            'stock_max' => 100,
            'seuil_alerte' => 0,
        ]);
    }

    $modeA = ModePaiement::query()->create(['libelle' => 'Espèces filtre']);
    $modeB = ModePaiement::query()->create(['libelle' => 'Virement filtre']);
    $commercialA = Commercial::query()->create(['code' => 'COM-F-A', 'nom' => 'Commercial A']);
    $commercialB = Commercial::query()->create(['code' => 'COM-F-B', 'nom' => 'Commercial B']);
    $vendeurA = Vendeur::withoutEvents(fn () => Vendeur::query()->create(['code' => 'VEN-F-A', 'nom' => 'Vendeur', 'prenom' => 'A']));
    $vendeurB = Vendeur::withoutEvents(fn () => Vendeur::query()->create(['code' => 'VEN-F-B', 'nom' => 'Vendeur', 'prenom' => 'B']));

    return compact(
        'user',
        'agenceA',
        'agenceB',
        'client',
        'article',
        'modeA',
        'modeB',
        'commercialA',
        'commercialB',
        'vendeurA',
        'vendeurB'
    );
}

function payloadFiltre(array $deps, array $overrides = []): array
{
    return array_merge([
        'client_type' => 'client',
        'client_id' => $deps['client']->id,
        'agence_id' => $deps['agenceA']->id,
        'mode_paiement_id' => $deps['modeA']->id,
        'commercial_id' => $deps['commercialA']->id,
        'vendeur_id' => $deps['vendeurA']->id,
        'date_location' => '2026-06-01',
        'date_debut' => '2026-06-01 09:00:00',
        'date_fin_prevue' => '2026-06-05 18:00:00',
        'duree_valeur' => 4,
        'duree_unite' => 'jour',
        'mode_facturation' => 'par_article',
        'prorata_actif' => false,
        'tarif_journalier_ht' => 15000,
        'caution_active' => true,
        'montant_caution' => 10000,
        'type_caution' => 'espece',
        'statut_caution' => 'a_encaisser',
        'lignes' => [
            [
                'article_id' => $deps['article']->id,
                'nom' => 'Table filtre',
                'quantite' => 1,
                'type_unite' => 'piece',
                'multiplicateur' => 1,
                'type_article_location' => 'retournable',
                'base_facturation' => 'article',
                'duree_facturee' => 4,
                'prix_unitaire_ht' => 2000,
            ],
        ],
    ], $overrides);
}

function creerLocationsPourFiltres($test, array $deps): void
{
    $user = $deps['user'];

    $test->actingAs($user)->postJson('/api/locations', payloadFiltre($deps))->assertCreated();

    $test->actingAs($user)->postJson('/api/locations', payloadFiltre($deps, [
        'agence_id' => $deps['agenceB']->id,
        'mode_paiement_id' => $deps['modeB']->id,
        'mode_facturation' => 'journee',
        'commercial_id' => $deps['commercialB']->id,
        'vendeur_id' => $deps['vendeurB']->id,
        'date_location' => '2026-07-10',
        'date_debut' => '2026-07-10 09:00:00',
        'date_fin_prevue' => '2026-07-12 18:00:00',
        'caution_active' => false,
        'statut_caution' => 'non_requise',
        'prorata_actif' => true,
        'statut' => 'en_attente',
    ]))->assertCreated();

    $test->actingAs($user)->postJson('/api/locations', payloadFiltre($deps, [
        'date_location' => '2026-08-01',
        'date_debut' => '2026-08-01 09:00:00',
        'date_fin_prevue' => '2026-08-03 18:00:00',
        'mode_facturation' => 'globale',
        'tarif_global_ht' => 25000,
        'statut_caution' => 'encaissee',
        'statut' => 'validee',
    ]))->assertCreated();
}

it('filtre les locations par statut, agence, mode de paiement et mode de facturation', function () {
    $deps = createFiltresDependencies();
    creerLocationsPourFiltres($this, $deps);

    $user = $deps['user'];

    $this->actingAs($user)->getJson('/api/locations?statut=validee')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?agence_id='.$deps['agenceB']->id)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?mode_paiement_id='.$deps['modeB']->id)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?mode_facturation=journee')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?commercial_id='.$deps['commercialB']->id)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?vendeur_id='.$deps['vendeurB']->id)
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('filtre les locations par caution et prorata', function () {
    $deps = createFiltresDependencies();
    creerLocationsPourFiltres($this, $deps);

    $user = $deps['user'];

    $this->actingAs($user)->getJson('/api/locations?caution=avec')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->actingAs($user)->getJson('/api/locations?caution=sans')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?statut_caution=encaissee')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?prorata=true')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?prorata=false')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filtre les locations sur la période de location ou de création', function () {
    $deps = createFiltresDependencies();
    creerLocationsPourFiltres($this, $deps);

    $user = $deps['user'];

    $this->actingAs($user)->getJson('/api/locations?date_debut=2026-07-01&date_fin=2026-07-31')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)->getJson('/api/locations?periode_champ=creation&date_debut=2026-08-01')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect(Location::query()->count())->toBe(3);
});
