<?php

use App\Models\EcritureComptableProduction;
use App\Models\LigneOrdreProductionMarchandise;
use App\Models\MarchandiseProduite;
use App\Models\MatierePremiereProduite;
use App\Models\OrdreProduction;
use App\Models\OrdreProductionMarchandise;
use App\Models\OrdreProductionMP;
use App\Models\ParametreComptableGespro;
use App\Models\Production;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function creerSchemaProductionMysqlLike(): void
{
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->timestamps();
    });

    Schema::create('sync_state', function (Blueprint $table): void {
        $table->id();
        $table->string('key')->unique();
        $table->text('value')->nullable();
        $table->timestamps();
    });

    Schema::create('sync_outbox', function (Blueprint $table): void {
        $table->id();
        $table->string('table_name')->index();
        $table->string('record_uuid')->index();
        $table->string('operation', 20);
        $table->json('payload')->nullable();
        $table->timestamp('occurred_at')->index();
        $table->timestamp('synced_at')->nullable()->index();
        $table->unsignedInteger('attempts')->default(0);
        $table->text('last_error')->nullable();
        $table->timestamps();
    });

    Schema::create('sync_tombstones', function (Blueprint $table): void {
        $table->id();
        $table->string('table_name')->index();
        $table->string('record_uuid')->index();
        $table->timestamp('deleted_at')->index();
        $table->timestamp('synced_at')->nullable()->index();
        $table->timestamps();
    });

    Schema::create('sync_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('direction', 10);
        $table->string('status', 20);
        $table->timestamp('started_at');
        $table->timestamp('finished_at')->nullable();
        $table->unsignedInteger('pushed_count')->default(0);
        $table->unsignedInteger('pulled_count')->default(0);
        $table->unsignedInteger('conflict_count')->default(0);
        $table->text('error')->nullable();
        $table->json('meta')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->string('role')->nullable();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('name');
        $table->string('guard_name')->nullable();
        $table->integer('level')->default(0);
        $table->timestamps();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->string('user_uuid');
        $table->string('role_uuid');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code');
        $table->string('nom');
        $table->boolean('actif')->default(true);
        $table->decimal('stock_actuel', 15, 2)->default(0);
        $table->decimal('prix_achat', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('matieres_premieres', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code');
        $table->string('nom');
        $table->string('unite')->nullable();
        $table->decimal('stock_actuel', 15, 2)->default(0);
        $table->decimal('valeur_stock', 15, 2)->default(0);
        $table->decimal('prix_achat_moyen', 15, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('marchandises', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code');
        $table->string('libelle');
        $table->string('unite_mesure')->nullable();
        $table->decimal('stock_actuel', 15, 2)->default(0);
        $table->decimal('valeur_stock', 15, 2)->default(0);
        $table->decimal('prix_achat_moyen', 15, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('ordres_production', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero_ordre');
        $table->string('article_produit_uuid')->nullable();
        $table->decimal('quantite_a_produire', 15, 2)->default(0);
        $table->decimal('quantite_produite', 15, 2)->default(0);
        $table->dateTime('date_debut')->nullable();
        $table->dateTime('date_fin_prevue')->nullable();
        $table->string('statut')->default('en_attente');
        $table->string('priorite')->default('normale');
        $table->string('responsable_uuid')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('productions', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero');
        $table->string('ordre_production_uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->decimal('quantite_produite', 15, 3)->default(0);
        $table->dateTime('date_production')->nullable();
        $table->decimal('cout_materiaux', 15, 2)->default(0);
        $table->decimal('cout_main_oeuvre', 15, 2)->default(0);
        $table->decimal('cout_indirect', 15, 2)->default(0);
        $table->decimal('cout_total', 15, 2)->default(0);
        $table->decimal('cout_unitaire', 15, 2)->default(0);
        $table->string('statut')->default('termine');
        $table->unsignedBigInteger('entrepot_id')->nullable();
        $table->string('responsable_uuid')->nullable();
        $table->text('notes')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('ordre_production_m_p_s', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero');
        $table->string('matiere_premiere_uuid')->nullable();
        $table->decimal('quantite_a_produire', 15, 2)->default(0);
        $table->decimal('quantite_produite', 15, 2)->default(0);
        $table->dateTime('date_debut')->nullable();
        $table->dateTime('date_fin_prevue')->nullable();
        $table->string('statut')->default('en_attente');
        $table->string('priorite')->default('normale');
        $table->string('responsable_uuid')->nullable();
        $table->decimal('cout_estime', 15, 2)->default(0);
        $table->decimal('cout_reel', 15, 2)->default(0);
        $table->decimal('temps_estime_heures', 15, 2)->default(0);
        $table->decimal('temps_reel_heures', 15, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('ordre_production_marchandises', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero')->unique();
        $table->string('marchandise_uuid')->nullable();
        $table->decimal('quantite_a_produire', 15, 2)->default(0);
        $table->decimal('quantite_produite', 15, 2)->default(0);
        $table->dateTime('date_debut')->nullable();
        $table->dateTime('date_fin_prevue')->nullable();
        $table->dateTime('date_debut_reelle')->nullable();
        $table->dateTime('date_fin_reelle')->nullable();
        $table->decimal('cout_prevue', 15, 2)->default(0);
        $table->decimal('cout_reel', 15, 2)->default(0);
        $table->decimal('cout_total', 15, 2)->default(0);
        $table->decimal('temps_prevue_heures', 15, 2)->default(0);
        $table->decimal('temps_reel_heures', 15, 2)->default(0);
        $table->decimal('qualite_prevue', 5, 2)->default(0);
        $table->decimal('qualite_reelle', 5, 2)->default(0);
        $table->string('statut')->default('en_attente');
        $table->string('priorite')->default('normale');
        $table->text('instructions')->nullable();
        $table->text('observations')->nullable();
        $table->string('responsable_uuid')->nullable();
        $table->string('created_by_uuid')->nullable();
        $table->string('updated_by_uuid')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('lignes_ordre_production', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('ordre_production_uuid')->nullable();
        $table->string('matiere_premiere_uuid')->nullable();
        $table->decimal('quantite_requise', 15, 2)->default(0);
        $table->decimal('quantite_consommee', 15, 2)->default(0);
        $table->string('unite')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_ordre_production_m_p_s', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('ordre_production_m_p_uuid')->nullable();
        $table->unsignedBigInteger('composant_id')->nullable();
        $table->string('composant_uuid')->nullable();
        $table->string('composant_type')->nullable();
        $table->decimal('quantite_requise', 15, 2)->default(0);
        $table->decimal('quantite_consommee', 15, 2)->default(0);
        $table->string('unite')->nullable();
        $table->decimal('prix_unitaire', 15, 2)->default(0);
        $table->decimal('cout_total', 15, 2)->default(0);
        $table->text('notes')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_ordre_production_marchandises', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('ordre_production_marchandise_uuid')->nullable();
        $table->unsignedBigInteger('composant_id')->nullable();
        $table->string('composant_uuid')->nullable();
        $table->string('composant_type')->nullable();
        $table->decimal('quantite_requise', 15, 2)->default(0);
        $table->decimal('quantite_consommee', 15, 2)->default(0);
        $table->string('unite')->nullable();
        $table->decimal('cout_prevue', 15, 2)->default(0);
        $table->decimal('cout_reel', 15, 2)->default(0);
        $table->text('notes')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('composants_ordre_production', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('ordre_production_uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->decimal('quantite_requise', 15, 2)->default(0);
        $table->decimal('quantite_consommee', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('composants_production', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('production_uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->decimal('quantite_consommee', 15, 2)->default(0);
        $table->decimal('cout_unitaire', 15, 2)->default(0);
        $table->decimal('cout_total', 15, 2)->default(0);
        $table->text('notes')->nullable();
        $table->timestamps();
    });

    Schema::create('matieres_premieres_produites', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero_production');
        $table->string('ordre_production_m_p_uuid')->nullable();
        $table->string('matiere_premiere_uuid')->nullable();
        $table->decimal('quantite_produite', 15, 2)->default(0);
        $table->decimal('quantite_prevue', 15, 2)->default(0);
        $table->decimal('ecart_quantite', 15, 2)->default(0);
        $table->decimal('rendement', 15, 2)->default(0);
        $table->decimal('cout_unitaire', 15, 2)->default(0);
        $table->decimal('cout_total', 15, 2)->default(0);
        $table->decimal('temps_production_heures', 15, 2)->default(0);
        $table->decimal('temps_prevue_heures', 15, 2)->default(0);
        $table->decimal('ecart_temps', 15, 2)->default(0);
        $table->decimal('qualite', 5, 2)->default(0);
        $table->text('observations')->nullable();
        $table->text('problemes_rencontres')->nullable();
        $table->string('operateur')->nullable();
        $table->string('atelier')->nullable();
        $table->string('machine')->nullable();
        $table->string('statut_qualite')->nullable();
        $table->text('notes_qualite')->nullable();
        $table->dateTime('date_production')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('marchandises_produites', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero');
        $table->string('ordre_production_uuid')->nullable();
        $table->string('marchandise_uuid')->nullable();
        $table->decimal('quantite_prevue', 15, 2)->default(0);
        $table->decimal('quantite_produite', 15, 2)->default(0);
        $table->decimal('cout_prevue', 15, 2)->default(0);
        $table->decimal('cout_reel', 15, 2)->default(0);
        $table->decimal('cout_total', 15, 2)->default(0);
        $table->decimal('temps_prevue_heures', 15, 2)->default(0);
        $table->decimal('temps_reel_heures', 15, 2)->default(0);
        $table->decimal('qualite_prevue', 5, 2)->default(0);
        $table->decimal('qualite_reelle', 5, 2)->default(0);
        $table->dateTime('date_production')->nullable();
        $table->string('operateur_uuid')->nullable();
        $table->text('notes')->nullable();
        $table->string('created_by_uuid')->nullable();
        $table->string('updated_by_uuid')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('ecriture_comptable_productions', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero_ecriture')->nullable()->unique();
        $table->date('date_ecriture');
        $table->string('libelle');
        $table->text('description')->nullable();
        $table->string('matiere_premiere_produite_uuid')->nullable();
        $table->string('marchandise_produite_uuid')->nullable();
        $table->string('ordre_production_m_p_uuid')->nullable();
        $table->string('ordre_production_uuid')->nullable();
        $table->string('compte_debit');
        $table->string('compte_credit');
        $table->decimal('montant_debit', 15, 2)->default(0);
        $table->decimal('montant_credit', 15, 2)->default(0);
        $table->decimal('montant_ht', 15, 2)->default(0);
        $table->decimal('montant_tva', 15, 2)->default(0);
        $table->decimal('montant_ttc', 15, 2)->default(0);
        $table->string('type_ecriture');
        $table->string('type_production')->nullable();
        $table->string('statut')->default('brouillon');
        $table->string('piece_jointe')->nullable();
        $table->text('notes')->nullable();
        $table->string('responsable_uuid')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('parametres_comptables_gespro', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('cle')->unique();
        $table->string('valeur');
        $table->text('description')->nullable();
        $table->string('categorie')->default('general');
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    foreach ([
        Production::class, OrdreProduction::class, OrdreProductionMP::class,
        OrdreProductionMarchandise::class, MatierePremiereProduite::class,
        MarchandiseProduite::class, EcritureComptableProduction::class,
        LigneOrdreProductionMarchandise::class, ParametreComptableGespro::class,
        \App\Models\User::class,
    ] as $modelClass) {
        if (method_exists($modelClass, 'flushUuidForeignKeyColumnCache')) {
            $modelClass::flushUuidForeignKeyColumnCache();
        }
    }
}

/**
 * @return array{id: int, uuid: string}
 */
function insererUtilisateurProduction(string $email, string $name = 'Testeur production'): array
{
    $uuid = (string) Str::uuid();
    $id = DB::table('users')->insertGetId([
        'uuid' => $uuid,
        'name' => $name,
        'email' => $email,
        'password' => bcrypt('secret'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $id, 'uuid' => $uuid];
}

/**
 * @return array{id: int, uuid: string}
 */
function insererMarchandiseProduction(string $code, string $libelle, float $stock = 0): array
{
    $uuid = (string) Str::uuid();
    $id = DB::table('marchandises')->insertGetId([
        'uuid' => $uuid,
        'code' => $code,
        'libelle' => $libelle,
        'unite_mesure' => 'kg',
        'stock_actuel' => $stock,
        'valeur_stock' => $stock * 10,
        'prix_achat_moyen' => 10,
        'actif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $id, 'uuid' => $uuid];
}

/**
 * @return array{id: int, uuid: string}
 */
function insererMatierePremiereProduction(string $code, string $nom, float $stock = 0): array
{
    $uuid = (string) Str::uuid();
    $id = DB::table('matieres_premieres')->insertGetId([
        'uuid' => $uuid,
        'code' => $code,
        'nom' => $nom,
        'unite' => 'kg',
        'stock_actuel' => $stock,
        'valeur_stock' => $stock * 5,
        'prix_achat_moyen' => 5,
        'actif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $id, 'uuid' => $uuid];
}

beforeEach(function (): void {
    creerSchemaProductionMysqlLike();
});

it('crée filtre trie et supprime un ordre de production marchandise sans colonnes id étrangères', function (): void {
    $utilisateur = insererUtilisateurProduction('responsable.opm@example.test');
    $marchandise = insererMarchandiseProduction('MARCH-OPM', 'Savon OPM', 100);

    $creation = $this->postJson('/api/ordres-production-marchandise', [
        'numero' => 'OPM-TEST-001',
        'marchandise_uuid' => $marchandise['uuid'],
        'quantite_a_produire' => 100,
        'date_debut' => '2026-11-01 08:00:00',
        'date_fin_prevue' => '2026-11-05 08:00:00',
        'responsable_uuid' => $utilisateur['uuid'],
        'statut' => 'en_cours',
        'priorite' => 'haute',
        'lignes' => [],
    ]);

    $creation->assertCreated()->assertJsonPath('numero', 'OPM-TEST-001');
    $ordreUuid = $creation->json('uuid');

    expect($ordreUuid)->not->toBeEmpty()
        ->and(Schema::hasColumn('ordre_production_marchandises', 'marchandise_id'))->toBeFalse()
        ->and(DB::table('ordre_production_marchandises')->where('uuid', $ordreUuid)->value('marchandise_uuid'))->toBe($marchandise['uuid']);

    $this->postJson('/api/ordres-production-marchandise', [
        'numero' => 'OPM-TEST-002',
        'marchandise_uuid' => $marchandise['uuid'],
        'quantite_a_produire' => 50,
        'date_debut' => '2026-11-02 08:00:00',
        'date_fin_prevue' => '2026-11-04 08:00:00',
        'statut' => 'en_attente',
        'priorite' => 'normale',
        'lignes' => [],
    ])->assertCreated();

    $filtre = $this->getJson('/api/ordres-production-marchandise?statut=en_cours&responsable_uuid='.$utilisateur['uuid'].'&sort_by=numero&sort_order=asc');
    $filtre->assertOk()->assertJsonCount(1)->assertJsonPath('0.uuid', $ordreUuid);

    $triSecurise = $this->getJson('/api/ordres-production-marchandise?sort_by=colonne_inexistante&sort_order=desc');
    $triSecurise->assertOk();
    expect($triSecurise->json())->toHaveCount(2);

    $detail = $this->getJson('/api/ordres-production-marchandise/'.$ordreUuid);
    $detail->assertOk()->assertJsonPath('marchandise_uuid', $marchandise['uuid']);

    $miseAJour = $this->putJson('/api/ordres-production-marchandise/'.$ordreUuid, [
        'numero' => 'OPM-TEST-001-MOD',
        'quantite_a_produire' => 120,
        'date_debut' => '2026-11-01 08:00:00',
        'date_fin_prevue' => '2026-11-05 08:00:00',
        'lignes' => [],
    ]);
    $miseAJour->assertOk()->assertJsonPath('numero', 'OPM-TEST-001-MOD');
    expect((float) DB::table('ordre_production_marchandises')->where('uuid', $ordreUuid)->value('quantite_a_produire'))->toBe(120.0);

    $ordreAnnulable = DB::table('ordre_production_marchandises')->where('numero', 'OPM-TEST-002')->value('uuid');
    $this->deleteJson('/api/ordres-production-marchandise/'.$ordreAnnulable)->assertOk();
    expect(DB::table('ordre_production_marchandises')->where('uuid', $ordreAnnulable)->whereNull('deleted_at')->exists())->toBeFalse();
});

it('termine un ordre marchandise et génère des écritures avec des UUID et un composant_id entier', function (): void {
    $utilisateur = insererUtilisateurProduction('responsable.terminer@example.test');
    $marchandise = insererMarchandiseProduction('MARCH-TERMINER', 'Savon terminé', 20);
    $matierePremiere = insererMatierePremiereProduction('MP-TERMINER', 'Huile', 40);

    $creation = $this->postJson('/api/ordres-production-marchandise', [
        'numero' => 'OPM-TERMINER-001',
        'marchandise_uuid' => $marchandise['uuid'],
        'quantite_a_produire' => 50,
        'date_debut' => '2026-11-20 08:00:00',
        'date_fin_prevue' => '2026-11-22 08:00:00',
        'responsable_uuid' => $utilisateur['uuid'],
        'statut' => 'en_attente',
        'lignes' => [[
            'composant_id' => $matierePremiere['id'],
            'composant_type' => 'mp',
            'quantite_requise' => 10,
            'unite' => 'kg',
            'cout_prevue' => 50,
        ]],
    ]);
    $creation->assertCreated();
    $ordreUuid = $creation->json('uuid');

    $ligneId = DB::table('ligne_ordre_production_marchandises')
        ->where('ordre_production_marchandise_uuid', $ordreUuid)
        ->value('id');

    expect($ligneId)->not->toBeNull()
        ->and(Schema::hasColumn('ligne_ordre_production_marchandises', 'composant_id'))->toBeTrue()
        ->and(Schema::hasColumn('ligne_ordre_production_marchandises', 'composant_uuid'))->toBeTrue()
        ->and(DB::table('ligne_ordre_production_marchandises')->where('id', $ligneId)->value('composant_id'))->toBe($matierePremiere['id'])
        ->and(DB::table('ligne_ordre_production_marchandises')->where('id', $ligneId)->value('composant_uuid'))->toBe($matierePremiere['uuid']);

    $this->postJson('/api/ordres-production-marchandise/'.$ordreUuid.'/demarrer')->assertOk();

    $finalisation = $this->postJson('/api/ordres-production-marchandise/'.$ordreUuid.'/terminer', [
        'quantite_produite' => 50,
        'cout_reel' => 500,
        'cout_total' => 500,
        'temps_reel_heures' => 8,
        'qualite_reelle' => 96,
        'observations' => 'Production conforme',
        'composants_consommes' => [$ligneId => 12],
    ]);
    $finalisation->assertOk();
    $productionUuid = $finalisation->json('marchandise_produite.uuid');

    expect($productionUuid)->not->toBeEmpty()
        ->and(DB::table('ordre_production_marchandises')->where('uuid', $ordreUuid)->value('statut'))->toBe('termine')
        ->and(DB::table('marchandises_produites')->where('uuid', $productionUuid)->value('ordre_production_uuid'))->toBe($ordreUuid)
        ->and((float) DB::table('marchandises')->where('id', $marchandise['id'])->value('stock_actuel'))->toBe(70.0)
        ->and((float) DB::table('matieres_premieres')->where('id', $matierePremiere['id'])->value('stock_actuel'))->toBe(28.0);

    $ecritures = DB::table('ecriture_comptable_productions')->where('type_production', 'marchandise')->get();
    expect($ecritures)->toHaveCount(2)
        ->and($ecritures->pluck('ordre_production_uuid')->unique()->all())->toBe([$ordreUuid])
        ->and($ecritures->pluck('marchandise_produite_uuid')->unique()->all())->toBe([$productionUuid])
        ->and(Schema::hasColumn('ecriture_comptable_productions', 'ordre_production_id'))->toBeFalse()
        ->and(Schema::hasColumn('marchandises_produites', 'ordre_production_id'))->toBeFalse();
});

it('gère les écritures par UUID et distingue validation comptabilisation et annulation', function (): void {
    $utilisateur = insererUtilisateurProduction('ecriture.production@example.test');

    $creation = $this->postJson('/api/ecritures-comptables-production', [
        'numero_ecriture' => 'ECP-TEST-0001',
        'date_ecriture' => '2026-11-25',
        'libelle' => 'Production test',
        'type_production' => 'marchandise',
        'compte_debit' => '33',
        'compte_credit' => '35',
        'montant_debit' => 1500,
        'montant_credit' => 1500,
        'montant_ht' => 1500,
        'montant_ttc' => 1500,
        'type_ecriture' => 'production_marchandise',
        'responsable_uuid' => $utilisateur['uuid'],
    ]);
    $creation->assertCreated()->assertJsonPath('ecriture.type_production', 'marchandise');
    $ecritureUuid = $creation->json('ecriture.uuid');

    expect($ecritureUuid)->not->toBeEmpty()
        ->and(DB::table('ecriture_comptable_productions')->where('uuid', $ecritureUuid)->value('responsable_uuid'))->toBe($utilisateur['uuid']);

    $this->getJson('/api/ecritures-comptables-production-marchandise/'.$ecritureUuid)
        ->assertOk()
        ->assertJsonPath('uuid', $ecritureUuid);

    $this->postJson('/api/ecritures-comptables-production-marchandise/'.$ecritureUuid.'/valider')
        ->assertOk()
        ->assertJsonPath('ecriture.statut', 'validé');

    $this->postJson('/api/ecritures-comptables-production/'.$ecritureUuid.'/comptabiliser')
        ->assertOk()
        ->assertJsonPath('ecriture.statut', 'comptabilisé');

    $this->postJson('/api/ecritures-comptables-production/'.$ecritureUuid.'/valider')->assertUnprocessable();

    $this->postJson('/api/ecritures-comptables-production/'.$ecritureUuid.'/annuler')
        ->assertOk()
        ->assertJsonPath('ecriture.statut', 'annulé');

    expect(EcritureComptableProduction::query()->where('uuid', $ecritureUuid)->first()?->statut_label)->toBe('Annulé');
});

it('normalise le formulaire GesPro legacy lors de la création MP', function (): void {
    $creation = $this->postJson('/api/ecritures-comptables-production-mp', [
        'numero' => 'ECP-LEGACY-0001',
        'date_ecriture' => '2026-11-24',
        'type_ecriture' => 'consommation_mp',
        'reference' => 'REF-LEGACY',
        'lignes' => [[
            'libelle' => 'Consommation de matières',
            'compte' => '601000',
            'debit' => 900,
            'credit' => 900,
        ]],
    ]);

    $creation->assertCreated()->assertJsonPath('ecriture.type_production', 'mp');

    $ecriture = DB::table('ecriture_comptable_productions')->where('uuid', $creation->json('ecriture.uuid'))->first();

    expect($ecriture->numero_ecriture)->toBe('ECP-LEGACY-0001')
        ->and($ecriture->libelle)->toBe('Consommation de matières')
        ->and((float) $ecriture->montant_debit)->toBe(900.0)
        ->and((float) $ecriture->montant_credit)->toBe(900.0)
        ->and($ecriture->compte_debit)->toBe('601000')
        ->and($ecriture->compte_credit)->toBe('601000')
        ->and($ecriture->notes)->toContain('REF-LEGACY');
});

it('génère les écritures depuis les paramètres canoniques et le payload parametres', function (): void {
    $ordreUuid = (string) Str::uuid();
    $productionUuid = (string) Str::uuid();

    DB::table('ordres_production')->insert([
        'uuid' => $ordreUuid,
        'numero_ordre' => 'OP-GESPRO-001',
        'quantite_a_produire' => 100,
        'statut' => 'termine',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('productions')->insert([
        'uuid' => $productionUuid,
        'numero' => 'PROD-GESPRO-001',
        'ordre_production_uuid' => $ordreUuid,
        'quantite_produite' => 100,
        'date_production' => '2026-11-23 10:00:00',
        'cout_total' => 2500,
        'statut' => 'termine',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->postJson('/api/parametres-comptables-gespro', [
        'compte_stocks_en_cours' => '352000',
        'compte_consommation_mp' => '601000',
        'devise_reporting' => 'XAF',
    ])->assertSuccessful();

    $comptes = $this->getJson('/api/parametres-comptables-gespro/comptes-production');
    $comptes->assertOk()
        ->assertJsonPath('compte_stocks_en_cours', '352000')
        ->assertJsonPath('compte_consommation_mp', '601000')
        ->assertJsonPath('stock_en_cours', '352000');

    $generation = $this->postJson('/api/ecritures-comptables-production/generer', [
        'parametres' => [
            'compte_stocks_en_cours' => '331000',
            'compte_consommation_mp' => '602000',
        ],
    ]);
    $generation->assertSuccessful()->assertJsonPath('nombre_ecritures', 1);

    $ecriture = DB::table('ecriture_comptable_productions')->where('type_production', 'production')->first();
    expect($ecriture)->not->toBeNull()
        ->and($ecriture->compte_debit)->toBe('331000')
        ->and($ecriture->compte_credit)->toBe('602000')
        ->and($ecriture->ordre_production_uuid)->toBe($ordreUuid)
        ->and($ecriture->statut)->toBe('brouillon');

    $this->postJson('/api/ecritures-comptables-production/generer', [
        'parametres' => [
            'compte_stocks_en_cours' => '331000',
            'compte_consommation_mp' => '602000',
        ],
    ])->assertSuccessful()->assertJsonPath('nombre_ecritures', 0);

    expect(EcritureComptableProduction::query()->where('type_production', 'production')->count())->toBe(1)
        ->and(ParametreComptableGespro::query()->where('cle', 'devise_reporting')->value('valeur'))->toBe('XAF');
});

it('expose les statistiques des ordres MP avant la route dynamique', function (): void {
    DB::table('ordre_production_m_p_s')->insert([
        'uuid' => (string) Str::uuid(),
        'numero' => 'OPMP-STATS-001',
        'statut' => 'en_cours',
        'priorite' => 'haute',
        'quantite_a_produire' => 10,
        'quantite_produite' => 5,
        'cout_estime' => 100,
        'cout_reel' => 80,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $statistiques = $this->getJson('/api/ordres-production-mp/statistiques');

    $statistiques->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('en_cours', 1)
        ->assertJsonPath('par_priorite.haute', 1)
        ->assertJsonPath('cout_total_prevu', 100)
        ->assertJsonPath('cout_total_reel', 80)
        ->assertJsonPath('quantite_totale_prevue', 10)
        ->assertJsonPath('quantite_totale_produite', 5);
});
