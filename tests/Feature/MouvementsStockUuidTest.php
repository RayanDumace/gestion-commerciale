<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\EntreeStock;
use App\Models\LigneEntreeStock;
use App\Models\MouvementStock;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('lists mouvements de stock when integer foreign keys have been dropped', function (): void {
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'identifiant' => 'AG-MOUV-1',
        'libelle' => 'Agence Mouvements',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Dépôt principal',
        'tel_1' => '690000099',
        'responsable' => 'Responsable',
        'email' => 'agence-mouv@test.local',
    ]);
    $article = Article::query()->create([
        'code' => 'ART-MOUV-1',
        'nom' => 'Article mouvements',
        'unite' => 'Pièce',
        'prix_achat' => 100,
        'prix_vente_ht' => 150,
    ]);

    // Recréer la table comme en production MySQL : seules les colonnes UUID subsistent.
    Schema::drop('lignes_entree_stock');
    Schema::create('lignes_entree_stock', function (Blueprint $table): void {
        $table->id();
        $table->uuid('uuid')->nullable()->unique();
        $table->uuid('entree_stock_uuid')->nullable()->index();
        $table->uuid('article_uuid')->nullable()->index();
        $table->uuid('categorie_uuid')->nullable();
        $table->uuid('entrepot_uuid')->nullable();
        $table->uuid('production_uuid')->nullable();
        $table->decimal('quantite', 12, 2);
        $table->string('unite');
        $table->string('type_saisie', 10)->nullable();
        $table->decimal('multiplicateur', 12, 4)->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('montant_total_ht', 14, 2)->nullable();
        $table->date('date_peremption')->nullable();
        $table->timestamps();
    });

    $entree = EntreeStock::query()->create([
        'numero' => 'BE-MOUV-1',
        'date_entree' => '2026-11-26',
        'motif' => 'Achat Fournisseur',
        'entrepot_uuid' => $agence->uuid,
        'statut' => 'validee',
    ]);

    LigneEntreeStock::query()->create([
        'entree_stock_uuid' => $entree->uuid,
        'article_uuid' => $article->uuid,
        'quantite' => 5,
        'unite' => 'Pièce',
        'type_saisie' => 'piece',
        'multiplicateur' => 1,
        'prix_achat' => 100,
        'montant_total_ht' => 500,
    ]);

    MouvementStock::query()->create([
        'type' => 'entrée',
        'date' => '2026-11-26',
        'numero' => $entree->numero,
        'article_uuid' => $article->uuid,
        'agence_uuid' => $agence->uuid,
        'quantite' => 5,
        'prix_unitaire' => 100,
        'montant_total_ht' => 500,
    ]);

    $response = $this->actingAs($user)->getJson('/mouvements-stock?page=1&per_page=10&sort_by=date&sort_direction=desc')
        ->assertSuccessful();

    $response->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.numero', 'BE-MOUV-1')
        ->assertJsonPath('data.0.article_uuid', $article->uuid)
        ->assertJsonPath('data.0.entrepot_uuid', $agence->uuid);

    expect($response->json('stats.entrees'))->toBe(1)
        ->and($response->json('stats.qte_entrees'))->toBe(5);
});

it('resolves uuids from a query builder without producing a scalar subquery', function (): void {
    $agence = Agence::query()->create([
        'identifiant' => 'AG-RESOLVER-1',
        'libelle' => 'Agence Resolver',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Dépôt',
        'tel_1' => '690000099',
        'responsable' => 'Responsable',
        'email' => 'agence-resolver@test.local',
    ]);

    $entree = EntreeStock::query()->create([
        'numero' => 'BE-RESOLVER-1',
        'date_entree' => '2026-11-26',
        'motif' => 'Achat Fournisseur',
        'entrepot_uuid' => $agence->uuid,
        'statut' => 'en_attente',
    ]);

    $uuids = \App\Services\UuidForeignKeyResolver::uuidsForIds(
        'entrees_stock',
        EntreeStock::query()->select('entrees_stock.id'),
    );

    expect($uuids)->toBe([$entree->uuid]);
});
