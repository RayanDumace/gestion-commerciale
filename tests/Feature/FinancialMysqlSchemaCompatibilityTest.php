<?php

use App\Models\Agence;
use App\Models\Banque;
use App\Models\BonCommande;
use App\Models\BordereauLivraison;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\Client;
use App\Models\CompteBancaire;
use App\Models\Facture;
use App\Models\MouvementCaisse;
use App\Models\Proforma;
use App\Models\Role;
use App\Models\SuiviCreance;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function creerSchemaFinancierMysqlLike(): void
{
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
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
        $table->string('assigned_by_uuid')->nullable();
        $table->timestamp('assigned_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->boolean('is_active')->default(true);
        $table->text('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('identifiant');
        $table->string('libelle');
        $table->string('statut')->default('active');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code');
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('caissiers', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->string('statut')->default('actif');
        $table->string('role')->nullable();
        $table->timestamps();
    });

    Schema::create('caisses', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('agence_uuid')->nullable();
        $table->string('caissier_uuid')->nullable();
        $table->string('nom_caisse');
        $table->decimal('solde_initial', 15, 2)->default(0);
        $table->decimal('solde_actuel', 15, 2)->default(0);
        $table->string('statut')->default('active');
        $table->string('type')->default('principale');
        $table->string('description')->nullable();
        $table->decimal('limite_journaliere', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('caissier_caisse', function (Blueprint $table): void {
        $table->id();
        $table->string('caisse_uuid');
        $table->string('caissier_uuid');
        $table->boolean('is_principale')->default(false);
        $table->timestamps();
    });

    Schema::create('mouvements_caisse', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('caisse_uuid')->nullable();
        $table->string('type_mouvement')->nullable();
        $table->decimal('montant', 15, 2)->default(0);
        $table->string('description')->nullable();
        $table->string('caissier_uuid')->nullable();
        $table->dateTime('date_operation')->nullable();
        $table->string('reference')->nullable();
        $table->string('statut')->default('valide');
        $table->string('caisse_destination_uuid')->nullable();
        $table->string('motif')->nullable();
        $table->string('document')->nullable();
        $table->string('modified_by_uuid')->nullable();
        $table->dateTime('modified_at')->nullable();
        $table->timestamps();
    });

    Schema::create('suivi_creances', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('reference')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->string('client_uuid')->nullable();
        $table->decimal('montant_initial', 15, 2)->default(0);
        $table->decimal('acompte_initial', 15, 2)->default(0);
        $table->decimal('montant_restant', 15, 2)->default(0);
        $table->decimal('pourcentage_paye', 5, 2)->default(0);
        $table->string('statut_suivi')->nullable();
        $table->date('date_dernier_paiement')->nullable();
        $table->date('date_derniere_relance')->nullable();
        $table->integer('nombre_relances')->default(0);
        $table->integer('nombre_rappel')->default(0);
        $table->text('commentaires_suivi')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code_bon_commande');
        $table->string('client_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->decimal('total_ttc', 15, 2)->nullable();
        $table->date('date_bon_commande')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('facture_uuid')->nullable();
        $table->decimal('montant', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('facture_reference')->nullable();
        $table->string('statut')->nullable();
        $table->decimal('montant_ttc', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code_facture');
        $table->string('client_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->decimal('acompte', 15, 2)->default(0);
        $table->decimal('total_ttc', 15, 2)->default(0);
        $table->date('date_facture')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code_proforma');
        $table->string('client_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->decimal('total_ttc', 15, 2)->default(0);
        $table->date('date_proforma')->nullable();
        $table->boolean('converti')->default(false);
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('numero_bordereau');
        $table->string('client_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->decimal('total_ttc', 15, 2)->default(0);
        $table->date('date_livraison_prevue')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('banques', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code');
        $table->string('libelle');
        $table->string('code_journal')->nullable();
        $table->string('compte')->nullable();
        $table->string('classe')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('comptes_bancaires', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('banque_uuid')->nullable();
        $table->string('numero_compte')->nullable();
        $table->string('intitule')->nullable();
        $table->string('type_compte')->nullable();
        $table->string('devise')->nullable();
        $table->string('statut')->nullable();
        $table->decimal('solde', 15, 2)->default(0);
        $table->timestamps();
        $table->softDeletes();
    });

    foreach ([
        User::class, Role::class, Agence::class, Client::class, Caissier::class,
        Caisse::class, MouvementCaisse::class, SuiviCreance::class, BonCommande::class,
        Facture::class, Proforma::class, BordereauLivraison::class, Banque::class,
        CompteBancaire::class,
    ] as $modelClass) {
        if (method_exists($modelClass, 'flushUuidForeignKeyColumnCache')) {
            $modelClass::flushUuidForeignKeyColumnCache();
        }
    }
}

beforeEach(function (): void {
    creerSchemaFinancierMysqlLike();

    $roleUuid = (string) Str::uuid();
    DB::table('roles')->insert([
        'uuid' => $roleUuid,
        'name' => 'super_admin',
        'guard_name' => 'web',
        'level' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $userUuid = (string) Str::uuid();
    $userId = DB::table('users')->insertGetId([
        'uuid' => $userUuid,
        'name' => 'Testeur financier',
        'email' => 'financier@example.test',
        'password' => bcrypt('secret'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('user_roles')->insert([
        'user_uuid' => $userUuid,
        'role_uuid' => $roleUuid,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Auth::loginUsingId($userId);
});

it('calcule les statistiques des creances sans colonne client_id', function (): void {
    $clientUuid = (string) Str::uuid();
    DB::table('clients')->insert([
        'uuid' => $clientUuid, 'code' => 'CLI-FIN', 'nom' => 'Client finance',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    DB::table('suivi_creances')->insert([
        'uuid' => (string) Str::uuid(),
        'client_uuid' => $clientUuid,
        'montant_initial' => 100000,
        'montant_restant' => 40000,
        'pourcentage_paye' => 60,
        'statut_suivi' => 'en_cours',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->getJson('/api/suivi-creances/statistiques/export');

    $response->assertOk()->assertJsonPath('success', true);
    expect($response->json('stats_par_client'))->toHaveCount(1)
        ->and($response->json('stats_par_client.0.client_id'))->toBe($clientUuid)
        ->and((float) $response->json('stats_par_client.0.nombre_creances'))->toBe(1.0);
});

it('charge les caissiers et le detail caisse sans colonnes agence_id ni caissier_id', function (): void {
    $agenceUuid = (string) Str::uuid();
    $caissierUuid = (string) Str::uuid();
    $caisseUuid = (string) Str::uuid();

    DB::table('agences')->insert([
        'uuid' => $agenceUuid, 'identifiant' => 'AG-FIN', 'libelle' => 'Agence finance',
        'statut' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('caissiers')->insert([
        'uuid' => $caissierUuid,
        'nom' => 'Caissier',
        'prenom' => 'Principal',
        'agence_uuid' => $agenceUuid,
        'statut' => 'actif',
        'role' => 'caissier',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('caisses')->insert([
        'uuid' => $caisseUuid,
        'agence_uuid' => $agenceUuid,
        'caissier_uuid' => $caissierUuid,
        'nom_caisse' => 'Caisse principale',
        'solde_initial' => 100000,
        'solde_actuel' => 100000,
        'statut' => 'active',
        'type' => 'principale',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('caissier_caisse')->insert([
        'caisse_uuid' => $caisseUuid,
        'caissier_uuid' => $caissierUuid,
        'is_principale' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $caissiers = $this->getJson('/caisses/caissiers');
    $caissiers->assertOk()->assertJsonPath('0.agence_uuid', $agenceUuid);

    $caisse = $this->getJson('/caisses/'.$caisseUuid);
    $caisse->assertOk()
        ->assertJsonPath('agence_uuid', $agenceUuid)
        ->assertJsonPath('caissier_uuid', $caissierUuid)
        ->assertJsonPath('caissiers.0.is_principale', true);
});

it('charge un mouvement par uuid et les documents avec date_livraison_prevue', function (): void {
    $agenceUuid = (string) Str::uuid();
    $caisseUuid = (string) Str::uuid();
    $mouvementUuid = (string) Str::uuid();

    DB::table('agences')->insert([
        'uuid' => $agenceUuid, 'identifiant' => 'AG-MVT', 'libelle' => 'Agence mouvement',
        'statut' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('caisses')->insert([
        'uuid' => $caisseUuid,
        'agence_uuid' => $agenceUuid,
        'nom_caisse' => 'Caisse mouvement',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('mouvements_caisse')->insert([
        'uuid' => $mouvementUuid,
        'caisse_uuid' => $caisseUuid,
        'type_mouvement' => 'encaissement',
        'montant' => 5000,
        'date_operation' => now(),
        'reference' => 'MV-FIN-001',
        'statut' => 'valide',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('bordereaux_livraison')->insert([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL-FIN-001',
        'agence_uuid' => $agenceUuid,
        'total_ttc' => 5000,
        'date_livraison_prevue' => '2026-11-27',
        'statut' => 'valide',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $mouvement = $this->getJson('/mouvements-caisse/'.$mouvementUuid);
    $mouvement->assertOk()
        ->assertJsonPath('caisse_uuid', $caisseUuid)
        ->assertJsonPath('reference', 'MV-FIN-001');

    $documents = $this->getJson('/mouvements-caisse/documents-disponibles');
    $documents->assertOk()->assertJsonPath('success', true);
    expect($documents->json('documents.bordereaux_livraison'))->toHaveCount(1)
        ->and($documents->json('documents.bordereaux_livraison.0.code'))->toBe('BL-FIN-001')
        ->and($documents->json('documents.bordereaux_livraison.0.date'))->toBe('27/11/2026');
});

it('filtre les banques sans colonnes actif pays ni devise', function (): void {
    $banqueUuid = (string) Str::uuid();
    DB::table('banques')->insert([
        'uuid' => $banqueUuid,
        'code' => 'BNA',
        'libelle' => 'Banque nationale',
        'code_journal' => 'BNA',
        'compte' => '100000',
        'classe' => '4',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(Banque::actif()->count())->toBe(1);

    $response = $this->getJson('/api/bancaire/banques?search=BNA&pays=CM&devise=XAF&statut=actif&sort_by=libelle');

    $response->assertOk();
    expect(collect($response->json('data'))->pluck('uuid'))->toContain($banqueUuid);
});

it('utilise le guard web pour les routes bancaires api', function (): void {
    $route = collect(Route::getRoutes())
        ->first(fn ($route): bool => $route->uri() === 'api/bancaire/banques' && in_array('GET', $route->methods(), true));

    expect($route)->not->toBeNull()
        ->and($route->gatherMiddleware())->toContain('auth')->not->toContain('auth:sanctum');
});

it('resout les routes types et classes avant la route resource', function (): void {
    $this->getJson('/comptes-comptables-tresorerie/types')->assertOk()->assertJsonIsArray();
    $this->getJson('/comptes-comptables-tresorerie/classes')->assertOk()->assertJsonIsArray();
});
