<?php

use App\Models\Transporteur;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');
    creerSchemaSuiviLivraison();
});

function creerSchemaSuiviLivraison(): void
{
    $tables = [
        'activity_logs',
        'livraison_positions',
        'livraison_point_articles',
        'livraison_points',
        'livraisons',
        'tournees',
        'lignes_livraison',
        'lignes_bordereau_livraison',
        'bon_commandes',
        'bordereaux_livraison',
        'articles',
        'conditionnements',
        'clients',
        'transporteurs',
        'user_permissions',
        'role_permissions',
        'permissions',
        'user_roles',
        'roles',
        'agences',
        'parametre_societes',
        'users',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('identifiant');
        $table->string('libelle');
        $table->string('statut')->default('active');
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('display_name')->nullable();
        $table->string('description')->nullable();
        $table->unsignedBigInteger('parent_id')->nullable();
        $table->integer('level')->default(0);
        $table->boolean('is_system')->default(false);
        $table->boolean('is_active')->default(true);
        $table->json('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('permissions', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('display_name')->nullable();
        $table->string('module')->nullable();
        $table->string('action')->nullable();
        $table->string('resource')->nullable();
        $table->string('description')->nullable();
        $table->boolean('is_system')->default(false);
        $table->boolean('is_active')->default(true);
        $table->json('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('assigned_by')->nullable();
        $table->timestamp('assigned_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->boolean('is_active')->default(true);
        $table->json('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('role_permissions', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('permission_id');
        $table->boolean('granted')->default(true);
        $table->timestamps();
    });

    Schema::create('user_permissions', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('permission_id');
        $table->boolean('granted')->default(true);
        $table->unsignedBigInteger('assigned_by')->nullable();
        $table->timestamp('assigned_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->json('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('transporteurs', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->string('email')->nullable();
        $table->string('telephone')->nullable();
        $table->string('pays')->nullable();
        $table->decimal('tarif_base', 10, 2)->default(0);
        $table->decimal('capacite_charge', 10, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('nom')->nullable();
        $table->unsignedBigInteger('categorie_id')->nullable();
        $table->string('conditionnement')->nullable();
        $table->timestamps();
    });

    Schema::create('conditionnements', function (Blueprint $table): void {
        $table->id();
        $table->string('conditionnement');
        $table->string('libelle')->nullable();
        $table->decimal('multiplicateur', 10, 4)->default(1);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('bon_commandes', function (Blueprint $table): void {
        $table->id();
        $table->string('code_bon_commande')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('numero_bordereau')->nullable();
        $table->date('date_bordereau')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_bordereau_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('bordereau_livraison_id')->nullable();
        $table->unsignedBigInteger('article_id')->nullable();
        $table->integer('quantite')->default(0);
        $table->string('type_unite')->nullable();
        $table->timestamps();
    });

    Schema::create('tournees', function (Blueprint $table): void {
        $table->id();
        $table->string('code_tournee')->unique();
        $table->date('date_tournee');
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('statut', 30)->default('brouillon');
        $table->boolean('geolocalisation')->default(false);
        $table->text('observations')->nullable();
        $table->timestamp('date_debut')->nullable();
        $table->timestamp('date_effective')->nullable();
        $table->unsignedBigInteger('commence_par')->nullable();
        $table->unsignedBigInteger('termine_par')->nullable();
        $table->unsignedBigInteger('annule_par')->nullable();
        $table->timestamp('date_annulation')->nullable();
        $table->text('motif_annulation')->nullable();
        $table->timestamps();
    });

    Schema::create('livraisons', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('tournee_id')->nullable();
        $table->unsignedInteger('ordre_tournee')->nullable();
        $table->string('code_livraison')->nullable();
        $table->unsignedBigInteger('bordereau_id')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->date('date_livraison')->nullable();
        $table->date('date_prevue')->nullable();
        $table->string('type_livraison')->nullable();
        $table->string('mode_livraison')->default('directe');
        $table->boolean('geolocalisation')->default(false);
        $table->text('adresse_livraison')->nullable();
        $table->string('contact_livraison')->nullable();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamp('date_debut')->nullable();
        $table->timestamp('date_effective')->nullable();
        $table->timestamp('heure_effective')->nullable();
        $table->unsignedBigInteger('commence_par')->nullable();
        $table->unsignedBigInteger('termine_par')->nullable();
        $table->text('observations')->nullable();
        $table->text('rapport_livraison')->nullable();
        $table->string('receptionnaire')->nullable();
        $table->text('motif_annulation')->nullable();
        $table->unsignedBigInteger('annule_par')->nullable();
        $table->timestamp('date_annulation')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_id');
        $table->unsignedBigInteger('article_id');
        $table->integer('quantite');
        $table->integer('quantite_livree')->nullable();
        $table->string('type_unite')->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('multiplicateur', 10, 4)->nullable();
        $table->string('statut')->default('en_preparation');
        $table->text('remarques')->nullable();
        $table->timestamps();
    });

    Schema::create('livraison_points', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_id');
        $table->unsignedInteger('ordre')->default(1);
        $table->string('libelle');
        $table->text('adresse')->nullable();
        $table->string('contact')->nullable();
        $table->timestamp('date_prevue')->nullable();
        $table->text('notes')->nullable();
        $table->string('statut', 20)->default('en_attente');
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->unsignedInteger('precision_metres')->nullable();
        $table->text('rapport')->nullable();
        $table->string('receptionnaire')->nullable();
        $table->longText('signature_client')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamps();
    });

    Schema::create('livraison_point_articles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_point_id');
        $table->unsignedBigInteger('ligne_livraison_id');
        $table->unsignedBigInteger('article_id');
        $table->integer('quantite');
        $table->integer('quantite_livree')->nullable();
        $table->string('type_unite')->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('multiplicateur', 10, 4)->nullable();
        $table->text('remarques')->nullable();
        $table->timestamps();
    });

    Schema::create('livraison_positions', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_id');
        $table->unsignedBigInteger('livraison_point_id')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('action', 30);
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->unsignedInteger('precision_metres')->nullable();
        $table->boolean('derogation')->default(false);
        $table->text('motif_derogation')->nullable();
        $table->timestamps();
    });

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('action', 50);
        $table->string('model_type', 100)->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->string('resource', 50)->nullable();
        $table->text('description')->nullable();
        $table->json('properties')->nullable();
        $table->string('ip_address')->nullable();
        $table->string('user_agent')->nullable();
        $table->string('route')->nullable();
        $table->string('method')->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->timestamps();
    });
}

function creerLivreurSuivi(int $transporteurId, ?string $email = null): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Livreur '.$transporteurId,
        'email' => $email ?? 'livreur-'.$transporteurId.'-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => Transporteur::class,
        'authenticatable_id' => $transporteurId,
    ]));
}

function creerSuperviseurSuivi(): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Superviseur',
        'email' => 'superviseur-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

/**
 * @return array{livraison: int, lignes: array<int, int>}
 */
function creerLivraisonSuivi(int $transporteurId, string $statut = 'en_preparation', bool $geolocalisation = false): array
{
    $clientId = DB::table('clients')->insertGetId([
        'code' => 'CLI-1',
        'nom' => 'Client Test',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-SUIVI',
        'libelle' => 'Agence Suivi',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $articleId = DB::table('articles')->insertGetId([
        'nom' => 'Article Test',
        'conditionnement' => 'carton de 12',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'numero_bordereau' => 'BL-SUIVI-'.uniqid(),
        'date_bordereau' => '2026-11-07',
        'client_id' => $clientId,
        'agence_id' => $agenceId,
        'facture_vente_direct_id' => 1,
        'statut' => 'valide',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $livraisonId = DB::table('livraisons')->insertGetId([
        'code_livraison' => 'LIV-SUIVI-'.uniqid(),
        'bordereau_id' => $bordereauId,
        'client_id' => $clientId,
        'date_livraison' => '2026-11-07',
        'date_prevue' => '2026-11-07',
        'type_livraison' => 'complete',
        'mode_livraison' => 'directe',
        'geolocalisation' => $geolocalisation,
        'adresse_livraison' => 'Rue 10, Douala',
        'contact_livraison' => '+237 600 000 000',
        'transporteur_id' => $transporteurId,
        'statut' => $statut,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $lignes = [
        DB::table('lignes_livraison')->insertGetId([
            'livraison_id' => $livraisonId,
            'article_id' => $articleId,
            'quantite' => 10,
            'type_unite' => 'piece',
            'statut' => 'en_preparation',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
        DB::table('lignes_livraison')->insertGetId([
            'livraison_id' => $livraisonId,
            'article_id' => $articleId,
            'quantite' => 5,
            'type_unite' => 'pack',
            'statut' => 'en_preparation',
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ];

    return ['livraison' => $livraisonId, 'lignes' => $lignes];
}

it('configure une livraison multi-points et l\'affecte au livreur', function (): void {
    $superviseur = creerSuperviseurSuivi();
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur Suivi',
        'email' => 'transporteur@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    ['livraison' => $livraisonId, 'lignes' => $lignes] = creerLivraisonSuivi($transporteurId);

    $payload = [
        'transporteur_id' => $transporteurId,
        'mode_livraison' => 'multi_points',
        'geolocalisation' => true,
        'points' => [
            [
                'libelle' => 'Point 1',
                'adresse' => 'Adresse 1',
                'contact' => '600000001',
                'articles' => [
                    ['ligne_livraison_id' => $lignes[0], 'quantite' => 6],
                    ['ligne_livraison_id' => $lignes[1], 'quantite' => 2],
                ],
            ],
            [
                'libelle' => 'Point 2',
                'adresse' => 'Adresse 2',
                'contact' => '600000002',
                'articles' => [
                    ['ligne_livraison_id' => $lignes[0], 'quantite' => 4],
                    ['ligne_livraison_id' => $lignes[1], 'quantite' => 3],
                ],
            ],
        ],
    ];

    $this->actingAs($superviseur)
        ->putJson("/livraisons/{$livraisonId}/configurer", $payload)
        ->assertOk()
        ->assertJsonPath('livraison.statut', 'assignee')
        ->assertJsonPath('livraison.mode_livraison', 'multi_points')
        ->assertJsonPath('livraison.geolocalisation', true)
        ->assertJsonCount(2, 'livraison.points');

    expect(DB::table('livraison_points')->where('livraison_id', $livraisonId)->count())->toBe(2)
        ->and(DB::table('livraison_point_articles')->count())->toBe(4);
});

it('refuse une répartition supérieure aux quantités de la livraison', function (): void {
    $superviseur = creerSuperviseurSuivi();
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur Suivi',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    ['livraison' => $livraisonId, 'lignes' => $lignes] = creerLivraisonSuivi($transporteurId);

    $this->actingAs($superviseur)
        ->putJson("/livraisons/{$livraisonId}/configurer", [
            'transporteur_id' => $transporteurId,
            'mode_livraison' => 'multi_points',
            'geolocalisation' => false,
            'points' => [
                ['libelle' => 'P1', 'articles' => [['ligne_livraison_id' => $lignes[0], 'quantite' => 99]]],
                ['libelle' => 'P2', 'articles' => [['ligne_livraison_id' => $lignes[1], 'quantite' => 1]]],
            ],
        ])
        ->assertStatus(422);
});

it('bloque le démarrage sans GPS lorsque la livraison est géolocalisée', function (): void {
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur GPS',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $livreur = creerLivreurSuivi($transporteurId);

    ['livraison' => $livraisonId] = creerLivraisonSuivi($transporteurId, 'assignee', true);

    DB::table('livraison_points')->insert([
        'livraison_id' => $livraisonId,
        'ordre' => 1,
        'libelle' => 'Point unique',
        'statut' => 'en_attente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/demarrer")
        ->assertStatus(422)
        ->assertJsonPath('code', 'gps_required');

    expect(DB::table('livraisons')->where('id', $livraisonId)->value('statut'))->toBe('assignee');
});

it('autorise la dérogation GPS à un superviseur avec motif journalisé', function (): void {
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur GPS',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $livreur = creerLivreurSuivi($transporteurId);
    $superviseur = creerSuperviseurSuivi();

    ['livraison' => $livraisonId] = creerLivraisonSuivi($transporteurId, 'assignee', true);

    DB::table('livraison_points')->insert([
        'livraison_id' => $livraisonId,
        'ordre' => 1,
        'libelle' => 'Point unique',
        'statut' => 'en_attente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/demarrer", [
            'derogation' => true,
            'motif_derogation' => 'GPS indisponible sur le terrain',
        ])
        ->assertStatus(403)
        ->assertJsonPath('code', 'gps_derogation_forbidden');

    $this->actingAs($superviseur)
        ->putJson("/suivi-livraisons/{$livraisonId}/demarrer", [
            'derogation' => true,
            'motif_derogation' => 'GPS indisponible sur le terrain',
        ])
        ->assertOk();

    expect(DB::table('livraisons')->where('id', $livraisonId)->value('statut'))->toBe('en_cours')
        ->and(DB::table('livraison_positions')->where('livraison_id', $livraisonId)->where('derogation', true)->count())->toBe(1)
        ->and(DB::table('livraison_positions')->where('livraison_id', $livraisonId)->value('motif_derogation'))->toBe('GPS indisponible sur le terrain');
});

it('démarre une livraison avec GPS puis interdit la terminaison avant validation des points', function (): void {
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur GPS',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $livreur = creerLivreurSuivi($transporteurId);

    ['livraison' => $livraisonId] = creerLivraisonSuivi($transporteurId, 'assignee', true);

    DB::table('livraison_points')->insert([
        'livraison_id' => $livraisonId,
        'ordre' => 1,
        'libelle' => 'Point unique',
        'statut' => 'en_attente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/demarrer", [
            'latitude' => 4.0511,
            'longitude' => 9.7679,
            'precision_metres' => 12,
        ])
        ->assertOk();

    expect(DB::table('livraisons')->where('id', $livraisonId)->value('statut'))->toBe('en_cours');

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/terminer", [
            'latitude' => 4.0511,
            'longitude' => 9.7679,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'points_incomplete');
});

it('valide un point avec rapport et termine la livraison', function (): void {
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur GPS',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $livreur = creerLivreurSuivi($transporteurId);

    ['livraison' => $livraisonId, 'lignes' => $lignes] = creerLivraisonSuivi($transporteurId, 'assignee', true);

    $pointId = DB::table('livraison_points')->insertGetId([
        'livraison_id' => $livraisonId,
        'ordre' => 1,
        'libelle' => 'Point unique',
        'statut' => 'en_attente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $allocationId = DB::table('livraison_point_articles')->insertGetId([
        'livraison_point_id' => $pointId,
        'ligne_livraison_id' => $lignes[0],
        'article_id' => 1,
        'quantite' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/demarrer", [
            'latitude' => 4.0511,
            'longitude' => 9.7679,
        ])
        ->assertOk();

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/points/{$pointId}/valider", [
            'rapport' => 'Colis remis au réceptionnaire',
            'receptionnaire' => 'M. Dupont',
            'articles' => [
                ['id' => $allocationId, 'quantite_livree' => 10],
            ],
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'gps_required');

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/points/{$pointId}/valider", [
            'rapport' => 'Colis remis au réceptionnaire',
            'receptionnaire' => 'M. Dupont',
            'latitude' => 4.0511,
            'longitude' => 9.7679,
            'articles' => [
                ['id' => $allocationId, 'quantite_livree' => 10],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('point.statut', 'livre')
        ->assertJsonPath('progression', 100);

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/terminer", [
            'latitude' => 4.0511,
            'longitude' => 9.7679,
        ])
        ->assertOk();

    expect(DB::table('livraisons')->where('id', $livraisonId)->value('statut'))->toBe('terminee')
        ->and(DB::table('livraison_points')->where('id', $pointId)->value('rapport'))->toBe('Colis remis au réceptionnaire');
});

it('isole les livraisons par livreur', function (): void {
    $transporteurA = DB::table('transporteurs')->insertGetId(['nom' => 'A', 'created_at' => now(), 'updated_at' => now()]);
    $transporteurB = DB::table('transporteurs')->insertGetId(['nom' => 'B', 'created_at' => now(), 'updated_at' => now()]);

    $livreurA = creerLivreurSuivi($transporteurA);
    $livreurB = creerLivreurSuivi($transporteurB);

    ['livraison' => $livraisonId] = creerLivraisonSuivi($transporteurA, 'assignee');

    $this->actingAs($livreurA)
        ->getJson('/suivi-livraisons')
        ->assertOk()
        ->assertJsonCount(1);

    $this->actingAs($livreurB)
        ->getJson('/suivi-livraisons')
        ->assertOk()
        ->assertJsonCount(0);

    $this->actingAs($livreurB)
        ->getJson("/suivi-livraisons/{$livraisonId}")
        ->assertStatus(403);
});

it('regroupe les livraisons directes et les tournées pour le suivi', function (): void {
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur Groupes',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $livreur = creerLivreurSuivi($transporteurId);

    ['livraison' => $directeId] = creerLivraisonSuivi($transporteurId, 'en_cours');
    ['livraison' => $arret1] = creerLivraisonSuivi($transporteurId, 'assignee');
    ['livraison' => $arret2] = creerLivraisonSuivi($transporteurId, 'assignee');

    $tourneeId = DB::table('tournees')->insertGetId([
        'code_tournee' => 'TRN-SUIVI-0001',
        'date_tournee' => '2026-11-12',
        'transporteur_id' => $transporteurId,
        'statut' => 'planifiee',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('livraisons')->where('id', $arret1)->update([
        'tournee_id' => $tourneeId,
        'ordre_tournee' => 1,
    ]);
    DB::table('livraisons')->where('id', $arret2)->update([
        'tournee_id' => $tourneeId,
        'ordre_tournee' => 2,
    ]);

    $this->actingAs($livreur)
        ->getJson('/suivi-livraisons/groupes')
        ->assertOk()
        ->assertJsonCount(1, 'directes')
        ->assertJsonCount(1, 'tournees')
        ->assertJsonPath('directes.0.id', $directeId)
        ->assertJsonPath('tournees.0.code_tournee', 'TRN-SUIVI-0001')
        ->assertJsonPath('tournees.0.nombre_arrets', 2)
        ->assertJsonCount(2, 'tournees.0.livraisons')
        ->assertJsonPath('tournees.0.livraisons.0.ordre_tournee', 1)
        ->assertJsonPath('tournees.0.livraisons.1.ordre_tournee', 2);

    $this->actingAs($livreur)
        ->getJson('/suivi-livraisons/groupes?recherche=TRN-SUIVI-0001')
        ->assertOk()
        ->assertJsonCount(0, 'directes')
        ->assertJsonCount(1, 'tournees');
});

it('valide une livraison directe avec un rapport de livraison', function (): void {
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur Validation',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $livreur = creerLivreurSuivi($transporteurId);

    ['livraison' => $livraisonId, 'lignes' => $lignes] = creerLivraisonSuivi($transporteurId, 'en_cours');

    $reponse = $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/valider", [
            'rapport' => 'Livraison remise au client',
            'receptionnaire' => 'Mme Martin',
            'resultat' => 'livre',
            'articles' => [
                ['id' => $lignes[0], 'quantite_livree' => 10],
                ['id' => $lignes[1], 'quantite_livree' => 5],
            ],
        ]);

    $reponse->assertOk()
        ->assertJsonPath('livraison.statut', 'terminee')
        ->assertJsonPath('livraison.rapport_livraison', 'Livraison remise au client')
        ->assertJsonPath('livraison.receptionnaire', 'Mme Martin');

    expect(DB::table('livraisons')->where('id', $livraisonId)->value('statut'))->toBe('terminee')
        ->and(DB::table('livraisons')->where('id', $livraisonId)->value('rapport_livraison'))->toBe('Livraison remise au client')
        ->and(DB::table('lignes_livraison')->where('id', $lignes[0])->value('quantite_livree'))->toBe(10)
        ->and(DB::table('lignes_livraison')->where('id', $lignes[1])->value('quantite_livree'))->toBe(5);
});

it('refuse la validation directe d’un arrêt appartenant à une tournée', function (): void {
    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Transporteur Tournée',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $livreur = creerLivreurSuivi($transporteurId);

    ['livraison' => $livraisonId] = creerLivraisonSuivi($transporteurId, 'en_cours');

    $tourneeId = DB::table('tournees')->insertGetId([
        'code_tournee' => 'TRN-SUIVI-0002',
        'date_tournee' => '2026-11-12',
        'transporteur_id' => $transporteurId,
        'statut' => 'en_cours',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('livraisons')->where('id', $livraisonId)->update([
        'tournee_id' => $tourneeId,
        'ordre_tournee' => 1,
    ]);

    $this->actingAs($livreur)
        ->putJson("/suivi-livraisons/{$livraisonId}/valider", [
            'rapport' => 'Tentative directe',
        ])
        ->assertStatus(400);
});

it('crée le compte de connexion du transporteur avec ses rôles et permissions', function (): void {
    $superviseur = creerSuperviseurSuivi();

    $roleId = DB::table('roles')->insertGetId([
        'name' => 'livreur',
        'display_name' => 'Livreur',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $permissionId = DB::table('permissions')->insertGetId([
        'name' => 'view.suivi_livraisons',
        'display_name' => 'Voir le suivi',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($superviseur)
        ->postJson('/transporteurs', [
            'nom' => 'Transporteur Compte',
            'email' => 'compte-transporteur@example.com',
            'password' => 'motdepasse123',
            'roles' => [$roleId],
            'permissions' => [$permissionId],
            'actif' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('transporteur.user.email', 'compte-transporteur@example.com');

    $transporteur = Transporteur::query()->where('nom', 'Transporteur Compte')->firstOrFail();
    $user = $transporteur->user;

    expect($user)->not->toBeNull()
        ->and($user->authenticatable_type)->toBe(Transporteur::class)
        ->and($user->authenticatable_id)->toBe($transporteur->id)
        ->and($user->roles()->where('name', 'livreur')->exists())->toBeTrue()
        ->and($user->permissions()->where('name', 'view.suivi_livraisons')->exists())->toBeTrue();
});
