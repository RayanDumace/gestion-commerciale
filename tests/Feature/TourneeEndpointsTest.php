<?php

use App\Models\User;
use App\Services\ConditionnementResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');
    ConditionnementResolver::forgetCache();
    creerSchemaTourneeEndpoints();
});

function creerSchemaTourneeEndpoints(): void
{
    $tables = [
        'lignes_sorties_stock',
        'sorties_stock',
        'mouvements_stock',
        'stocks_par_agence',
        'lignes_livraison',
        'livraison_points',
        'lignes_bordereau_livraison',
        'livraisons',
        'tournees',
        'bordereaux_livraison',
        'clients',
        'transporteurs',
        'articles',
        'categorie_articles',
        'conditionnements',
        'activity_logs',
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
        $table->string('identifiant')->nullable();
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
        $table->string('guard_name')->nullable();
        $table->timestamps();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('role_id');
        $table->boolean('is_active')->default(true);
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
    });

    Schema::create('transporteurs', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->string('adresse')->nullable();
        $table->timestamps();
    });

    Schema::create('conditionnements', function (Blueprint $table): void {
        $table->id();
        $table->string('conditionnement');
        $table->string('libelle');
        $table->decimal('multiplicateur', 12, 4)->default(1);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('categorie_articles', function (Blueprint $table): void {
        $table->id();
        $table->string('libelle')->nullable();
        $table->string('conditionnement')->nullable();
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->unsignedBigInteger('categorie_id')->nullable();
        $table->string('conditionnement')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('numero_bordereau')->nullable();
        $table->date('date_bordereau')->nullable();
        $table->date('date_livraison_prevue')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->unsignedBigInteger('facture_normale_id')->nullable();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->string('adresse_livraison')->nullable();
        $table->string('contact_livraison')->nullable();
        $table->text('observations')->nullable();
        $table->integer('total_articles')->default(0);
        $table->decimal('montant_ttc', 15, 2)->default(0);
        $table->string('type_document')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_bordereau_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('bordereau_livraison_id');
        $table->unsignedBigInteger('article_id');
        $table->integer('quantite_commande')->default(0);
        $table->integer('quantite_livree')->default(0);
        $table->integer('quantite_partielle')->default(0);
        $table->string('type_unite')->default('piece');
        $table->string('conditionnement')->nullable();
        $table->decimal('multiplicateur', 12, 4)->default(1);
        $table->decimal('prix_unitaire', 15, 2)->default(0);
        $table->decimal('taux_tva', 8, 2)->default(0);
        $table->decimal('montant_ht', 15, 2)->default(0);
        $table->decimal('montant_tva', 15, 2)->default(0);
        $table->decimal('montant_ttc', 15, 2)->default(0);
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
        $table->unsignedBigInteger('bordereau_id')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->string('code_livraison')->nullable();
        $table->date('date_livraison')->nullable();
        $table->date('date_prevue')->nullable();
        $table->timestamp('heure_prevue')->nullable();
        $table->string('type_livraison')->nullable();
        $table->string('mode_livraison')->default('directe');
        $table->boolean('geolocalisation')->default(false);
        $table->string('adresse_livraison')->nullable();
        $table->string('contact_livraison')->nullable();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamp('date_debut')->nullable();
        $table->timestamp('date_effective')->nullable();
        $table->timestamp('heure_effective')->nullable();
        $table->text('observations')->nullable();
        $table->text('remarques_livraison')->nullable();
        $table->text('rapport_livraison')->nullable();
        $table->string('receptionnaire')->nullable();
        $table->text('signature_client')->nullable();
        $table->unsignedBigInteger('commence_par')->nullable();
        $table->unsignedBigInteger('termine_par')->nullable();
        $table->unsignedBigInteger('annule_par')->nullable();
        $table->timestamp('date_annulation')->nullable();
        $table->text('motif_annulation')->nullable();
        $table->timestamps();
    });

    Schema::create('livraison_points', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_id');
        $table->unsignedInteger('ordre')->default(1);
        $table->string('libelle')->nullable();
        $table->string('adresse')->nullable();
        $table->string('contact')->nullable();
        $table->date('date_prevue')->nullable();
        $table->text('notes')->nullable();
        $table->string('statut', 20)->default('en_attente');
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->decimal('precision_metres', 8, 2)->nullable();
        $table->text('rapport')->nullable();
        $table->string('receptionnaire')->nullable();
        $table->text('signature_client')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_id');
        $table->unsignedBigInteger('article_id');
        $table->integer('quantite')->default(0);
        $table->integer('quantite_livree')->nullable();
        $table->string('type_unite')->default('piece');
        $table->string('conditionnement')->nullable();
        $table->decimal('multiplicateur', 12, 4)->default(1);
        $table->string('statut')->default('en_preparation');
        $table->text('remarques')->nullable();
        $table->timestamps();
    });

    Schema::create('stocks_par_agence', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('article_id');
        $table->unsignedBigInteger('entrepot_id');
        $table->integer('stock_actuel')->default(0);
        $table->timestamps();
    });

    Schema::create('sorties_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('numero')->nullable();
        $table->date('date_sortie')->nullable();
        $table->string('motif')->nullable();
        $table->unsignedBigInteger('entrepot_id')->nullable();
        $table->string('client')->nullable();
        $table->string('numero_commande')->nullable();
        $table->date('date_commande')->nullable();
        $table->string('mode_livraison')->nullable();
        $table->text('commentaire')->nullable();
        $table->string('statut')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->unsignedBigInteger('cree_par')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_sorties_stock', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('sortie_stock_id');
        $table->unsignedBigInteger('article_id');
        $table->integer('quantite')->default(0);
        $table->timestamps();
    });

    Schema::create('mouvements_stock', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('article_id');
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->string('type')->nullable();
        $table->decimal('quantite', 15, 3)->default(0);
        $table->date('date')->nullable();
        $table->string('numero')->nullable();
        $table->decimal('prix_unitaire', 15, 2)->default(0);
        $table->decimal('montant_total_ht', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('action')->nullable();
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->string('resource')->nullable();
        $table->text('description')->nullable();
        $table->json('properties')->nullable();
        $table->string('ip_address')->nullable();
        $table->text('user_agent')->nullable();
        $table->string('route')->nullable();
        $table->string('method')->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->timestamps();
    });
}

function creerUtilisateurTourneeEndpoints(): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Utilisateur Tournée',
        'email' => 'tournee-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

/**
 * Crée un bordereau validé avec une ligne d'article.
 *
 * @return array{bordereau_id: int, ligne_id: int, article_id: int, agence_id: int}
 */
function creerBordereauTournee(string $numero, int $quantite = 10, string $statut = 'valide'): array
{
    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-'.uniqid(),
        'libelle' => 'Agence Tournée',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $clientId = DB::table('clients')->insertGetId([
        'code' => 'CLI-'.uniqid(),
        'nom' => 'Client Tournée',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $categorieId = DB::table('categorie_articles')->insertGetId([
        'libelle' => 'Catégorie Tournée',
        'conditionnement' => 'Carton de 12',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $articleId = DB::table('articles')->insertGetId([
        'code' => 'ART-'.uniqid(),
        'nom' => 'Article Tournée',
        'categorie_id' => $categorieId,
        'conditionnement' => 'Carton de 12',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'numero_bordereau' => $numero,
        'date_bordereau' => now()->toDateString(),
        'date_livraison_prevue' => now()->toDateString(),
        'client_id' => $clientId,
        'agence_id' => $agenceId,
        'adresse_livraison' => 'Adresse '.$numero,
        'contact_livraison' => '600000000',
        'statut' => $statut,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('lignes_bordereau_livraison')->insert([
        'bordereau_livraison_id' => $bordereauId,
        'article_id' => $articleId,
        'quantite_commande' => $quantite,
        'quantite_livree' => $quantite,
        'type_unite' => 'piece',
        'conditionnement' => 'Pièce',
        'multiplicateur' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('stocks_par_agence')->insert([
        'article_id' => $articleId,
        'entrepot_id' => $agenceId,
        'stock_actuel' => 1000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return [
        'bordereau_id' => $bordereauId,
        'article_id' => $articleId,
        'agence_id' => $agenceId,
    ];
}

function creerTourneePourTest(User $utilisateur, string $numero = 'BL-TRN-001', int $quantite = 10): array
{
    $bordereau = creerBordereauTournee($numero, $quantite);

    $response = test()->actingAs($utilisateur)->postJson('/tournees', [
        'date_tournee' => now()->toDateString(),
        'arrets' => [
            ['bordereau_id' => $bordereau['bordereau_id']],
        ],
    ]);

    $response->assertCreated();

    return [
        'bordereau' => $bordereau,
        'tournee_id' => $response->json('id'),
        'livraison_id' => $response->json('arrets.0.id'),
    ];
}

it('crée une tournée avec une livraison par bordereau', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $premier = creerBordereauTournee('BL-TOURNEE-001', 10);
    $second = creerBordereauTournee('BL-TOURNEE-002', 5);

    $response = $this->actingAs($utilisateur)->postJson('/tournees', [
        'date_tournee' => now()->toDateString(),
        'observations' => 'Tournée du jour',
        'arrets' => [
            ['bordereau_id' => $premier['bordereau_id']],
            ['bordereau_id' => $second['bordereau_id']],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('nombre_arrets', 2)
        ->assertJsonPath('arrets.0.ordre_tournee', 1)
        ->assertJsonPath('arrets.1.ordre_tournee', 2)
        ->assertJsonPath('arrets.0.code_livraison', 'LI-TOURNEE-001')
        ->assertJsonPath('arrets.1.code_livraison', 'LI-TOURNEE-002');

    expect(DB::table('livraisons')->where('tournee_id', $response->json('id'))->count())->toBe(2)
        ->and(DB::table('bordereaux_livraison')->where('id', $premier['bordereau_id'])->value('statut'))->toBe('en_preparation')
        ->and(DB::table('bordereaux_livraison')->where('id', $second['bordereau_id'])->value('statut'))->toBe('en_preparation');
});

it('refuse un bordereau déjà engagé dans une livraison active', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $bordereau = creerBordereauTournee('BL-DOUBLON-001');

    $this->actingAs($utilisateur)->postJson('/tournees', [
        'date_tournee' => now()->toDateString(),
        'arrets' => [['bordereau_id' => $bordereau['bordereau_id']]],
    ])->assertCreated();

    $this->actingAs($utilisateur)->postJson('/tournees', [
        'date_tournee' => now()->toDateString(),
        'arrets' => [['bordereau_id' => $bordereau['bordereau_id']]],
    ])->assertStatus(422);

    expect(DB::table('tournees')->count())->toBe(1);
});

it('refuse un bordereau non validé', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $bordereau = creerBordereauTournee('BL-BROUILLON-001', 10, 'brouillon');

    $this->actingAs($utilisateur)->postJson('/tournees', [
        'date_tournee' => now()->toDateString(),
        'arrets' => [['bordereau_id' => $bordereau['bordereau_id']]],
    ])->assertStatus(422);
});

it('démarre la tournée et déduit le stock de chaque bordereau', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $tournee = creerTourneePourTest($utilisateur, 'BL-STOCK-001', 10);

    $this->actingAs($utilisateur)
        ->putJson("/tournees/{$tournee['tournee_id']}/commencer")
        ->assertOk()
        ->assertJsonPath('tournee.statut', 'en_cours')
        ->assertJsonPath('tournee.arrets.0.statut', 'en_cours');

    expect(DB::table('stocks_par_agence')
        ->where('article_id', $tournee['bordereau']['article_id'])
        ->value('stock_actuel'))->toBe(990)
        ->and(DB::table('sorties_stock')->count())->toBe(1)
        ->and(DB::table('mouvements_stock')->where('type', 'sortie')->count())->toBe(1);
});

it('clôture un arrêt partiel et laisse le bordereau réutilisable', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $tournee = creerTourneePourTest($utilisateur, 'BL-PARTIEL-001', 10);

    $this->actingAs($utilisateur)
        ->putJson("/tournees/{$tournee['tournee_id']}/commencer")
        ->assertOk();

    $ligne = DB::table('lignes_livraison')->where('livraison_id', $tournee['livraison_id'])->first();

    $this->actingAs($utilisateur)->putJson(
        "/tournees/{$tournee['tournee_id']}/arrets/{$tournee['livraison_id']}/terminer",
        [
            'resultat' => 'partiel',
            'rapport' => 'Le client n\'a accepté que 4 unités.',
            'receptionnaire' => 'Jean Client',
            'articles' => [
                ['id' => $ligne->id, 'quantite_livree' => 4],
            ],
        ]
    )->assertOk()
        ->assertJsonPath('tournee.statut', 'terminee')
        ->assertJsonPath('tournee.arrets.0.statut', 'partielle');

    expect(DB::table('lignes_livraison')->where('id', $ligne->id)->value('quantite_livree'))->toBe(4)
        ->and(DB::table('bordereaux_livraison')->where('id', $tournee['bordereau']['bordereau_id'])->value('statut'))->toBe('partiel')
        ->and(DB::table('livraisons')->where('id', $tournee['livraison_id'])->value('rapport_livraison'))->toBe('Le client n\'a accepté que 4 unités.');
});

it('marque un arrêt en échec, restaure le stock et remet le bordereau en validé', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $tournee = creerTourneePourTest($utilisateur, 'BL-ECHEC-001', 10);

    $this->actingAs($utilisateur)
        ->putJson("/tournees/{$tournee['tournee_id']}/commencer")
        ->assertOk();

    expect(DB::table('stocks_par_agence')->where('article_id', $tournee['bordereau']['article_id'])->value('stock_actuel'))->toBe(990);

    $this->actingAs($utilisateur)->putJson(
        "/tournees/{$tournee['tournee_id']}/arrets/{$tournee['livraison_id']}/terminer",
        [
            'resultat' => 'echec',
            'rapport' => 'Client absent au point de livraison.',
        ]
    )->assertOk()
        ->assertJsonPath('tournee.arrets.0.statut', 'echec');

    expect(DB::table('stocks_par_agence')->where('article_id', $tournee['bordereau']['article_id'])->value('stock_actuel'))->toBe(1000)
        ->and(DB::table('bordereaux_livraison')->where('id', $tournee['bordereau']['bordereau_id'])->value('statut'))->toBe('valide')
        ->and(DB::table('mouvements_stock')->where('type', 'entrée')->count())->toBe(1);
});

it('termine automatiquement la tournée lorsque tous les arrêts sont clôturés', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $premier = creerBordereauTournee('BL-MULTI-001', 5);
    $second = creerBordereauTournee('BL-MULTI-002', 8);

    $creation = $this->actingAs($utilisateur)->postJson('/tournees', [
        'date_tournee' => now()->toDateString(),
        'arrets' => [
            ['bordereau_id' => $premier['bordereau_id']],
            ['bordereau_id' => $second['bordereau_id']],
        ],
    ])->assertCreated();

    $tourneeId = $creation->json('id');
    $premiereLivraison = $creation->json('arrets.0.id');
    $secondeLivraison = $creation->json('arrets.1.id');

    $this->actingAs($utilisateur)->putJson("/tournees/{$tourneeId}/commencer")->assertOk();

    $this->actingAs($utilisateur)->putJson(
        "/tournees/{$tourneeId}/arrets/{$premiereLivraison}/terminer",
        ['rapport' => 'Livraison complète.']
    )->assertOk()
        ->assertJsonPath('tournee.statut', 'en_cours')
        ->assertJsonPath('tournee.progression', 50);

    $this->actingAs($utilisateur)->putJson(
        "/tournees/{$tourneeId}/arrets/{$secondeLivraison}/terminer",
        ['rapport' => 'Deuxième livraison complète.']
    )->assertOk()
        ->assertJsonPath('tournee.statut', 'terminee')
        ->assertJsonPath('tournee.progression', 100);

    expect(DB::table('bordereaux_livraison')->whereIn('id', [$premier['bordereau_id'], $second['bordereau_id']])->pluck('statut')->all())
        ->each->toBe('livre');
});

it('refuse de terminer une tournée qui possède encore des arrêts actifs', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $tournee = creerTourneePourTest($utilisateur, 'BL-ENCOURS-001', 5);

    $this->actingAs($utilisateur)->putJson("/tournees/{$tournee['tournee_id']}/commencer")->assertOk();

    $this->actingAs($utilisateur)
        ->putJson("/tournees/{$tournee['tournee_id']}/terminer")
        ->assertStatus(422)
        ->assertJsonPath('arrets_restants.0', 'LI-ENCOURS-001');
});

it('annule la tournée et remet les bordereaux en validé', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $tournee = creerTourneePourTest($utilisateur, 'BL-ANNULE-001', 5);

    $this->actingAs($utilisateur)->putJson("/tournees/{$tournee['tournee_id']}/commencer")->assertOk();

    $this->actingAs($utilisateur)
        ->putJson("/tournees/{$tournee['tournee_id']}/annuler", ['motif' => 'Camion immobilisé'])
        ->assertOk()
        ->assertJsonPath('tournee.statut', 'annulee');

    expect(DB::table('livraisons')->where('id', $tournee['livraison_id'])->value('statut'))->toBe('annulee')
        ->and(DB::table('bordereaux_livraison')->where('id', $tournee['bordereau']['bordereau_id'])->value('statut'))->toBe('valide')
        ->and(DB::table('stocks_par_agence')->where('article_id', $tournee['bordereau']['article_id'])->value('stock_actuel'))->toBe(1000);
});

it('expose les statistiques des tournées', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    creerTourneePourTest($utilisateur, 'BL-STATS-001', 5);

    $this->actingAs($utilisateur)
        ->getJson('/tournees/statistiques')
        ->assertOk()
        ->assertJsonPath('total_tournees', 1)
        ->assertJsonPath('tournees_planifiees', 1);
});

/**
 * Crée une livraison existante rattachée à un bordereau de test.
 */
function creerLivraisonDepuisBordereau(int $bordereauId, string $code, string $statut = 'en_preparation'): int
{
    $bordereau = DB::table('bordereaux_livraison')->where('id', $bordereauId)->first();

    return DB::table('livraisons')->insertGetId([
        'bordereau_id' => $bordereauId,
        'client_id' => $bordereau?->client_id,
        'code_livraison' => $code,
        'date_livraison' => now()->toDateString(),
        'date_prevue' => now()->toDateString(),
        'type_livraison' => 'complete',
        'mode_livraison' => 'directe',
        'adresse_livraison' => $bordereau?->adresse_livraison,
        'contact_livraison' => $bordereau?->contact_livraison,
        'statut' => $statut,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('crée une tournée à partir de livraisons existantes sans recréer les lignes', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $premier = creerBordereauTournee('BL-DEPUIS-001', 10);
    $second = creerBordereauTournee('BL-DEPUIS-002', 5);

    $premiereLivraison = creerLivraisonDepuisBordereau($premier['bordereau_id'], 'LI-DEPUIS-001');
    $secondeLivraison = creerLivraisonDepuisBordereau($second['bordereau_id'], 'LI-DEPUIS-002');

    foreach ([[$premiereLivraison, $premier['article_id'], 10], [$secondeLivraison, $second['article_id'], 5]] as [$livraisonId, $articleId, $quantite]) {
        DB::table('lignes_livraison')->insert([
            'livraison_id' => $livraisonId,
            'article_id' => $articleId,
            'quantite' => $quantite,
            'quantite_livree' => $quantite,
            'type_unite' => 'piece',
            'conditionnement' => 'Pièce',
            'multiplicateur' => 1,
            'statut' => 'en_preparation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Livreur Tournée',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($utilisateur)->postJson('/tournees/depuis-livraisons', [
        'date_tournee' => now()->toDateString(),
        'transporteur_id' => $transporteurId,
        'geolocalisation' => true,
        'observations' => 'Tournée construite depuis les livraisons en préparation.',
        'livraison_ids' => [$premiereLivraison, $secondeLivraison],
    ]);

    $response->assertCreated()
        ->assertJsonPath('nombre_arrets', 2)
        ->assertJsonPath('transporteur_id', $transporteurId)
        ->assertJsonPath('arrets.0.id', $premiereLivraison)
        ->assertJsonPath('arrets.0.ordre_tournee', 1)
        ->assertJsonPath('arrets.1.id', $secondeLivraison)
        ->assertJsonPath('arrets.1.ordre_tournee', 2);

    $tourneeId = $response->json('id');

    expect(DB::table('livraisons')->where('tournee_id', $tourneeId)->count())->toBe(2)
        ->and(DB::table('livraisons')->where('id', $premiereLivraison)->value('transporteur_id'))->toBe($transporteurId)
        ->and(DB::table('livraisons')->where('id', $premiereLivraison)->value('statut'))->toBe('assignee')
        ->and(DB::table('lignes_livraison')->where('livraison_id', $premiereLivraison)->count())->toBe(1)
        ->and(DB::table('lignes_livraison')->where('livraison_id', $premiereLivraison)->value('quantite'))->toBe(10);
});

it('applique le lieu et le contact de livraison de chaque point', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $premier = creerBordereauTournee('BL-COORD-001', 4);
    $second = creerBordereauTournee('BL-COORD-002', 6);

    $premiereLivraison = creerLivraisonDepuisBordereau($premier['bordereau_id'], 'LI-COORD-001');
    $secondeLivraison = creerLivraisonDepuisBordereau($second['bordereau_id'], 'LI-COORD-002');

    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Livreur Coordonnées',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($utilisateur)->postJson('/tournees/depuis-livraisons', [
        'date_tournee' => now()->toDateString(),
        'transporteur_id' => $transporteurId,
        'livraison_ids' => [$premiereLivraison, $secondeLivraison],
        'points' => [
            [
                'livraison_id' => $premiereLivraison,
                'adresse_livraison' => 'Marché Central, Douala',
                'contact_livraison' => 'Mme Awa — 690000001',
            ],
            [
                'livraison_id' => $secondeLivraison,
                'adresse_livraison' => 'Bonapriso, Rue 12',
                'contact_livraison' => 'M. Bello — 690000002',
            ],
        ],
    ])->assertCreated();

    expect(DB::table('livraisons')->where('id', $premiereLivraison)->value('adresse_livraison'))->toBe('Marché Central, Douala')
        ->and(DB::table('livraisons')->where('id', $premiereLivraison)->value('contact_livraison'))->toBe('Mme Awa — 690000001')
        ->and(DB::table('livraisons')->where('id', $secondeLivraison)->value('adresse_livraison'))->toBe('Bonapriso, Rue 12')
        ->and(DB::table('livraisons')->where('id', $secondeLivraison)->value('contact_livraison'))->toBe('M. Bello — 690000002');
});

it('exige le lieu et le contact de livraison pour chaque point', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $premier = creerBordereauTournee('BL-COORD-MANQUANTE-001', 4);
    $second = creerBordereauTournee('BL-COORD-MANQUANTE-002', 6);

    $premiereLivraison = creerLivraisonDepuisBordereau($premier['bordereau_id'], 'LI-COORD-MANQUANTE-001');
    $secondeLivraison = creerLivraisonDepuisBordereau($second['bordereau_id'], 'LI-COORD-MANQUANTE-002');

    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Livreur Coordonnées Manquantes',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($utilisateur)->postJson('/tournees/depuis-livraisons', [
        'date_tournee' => now()->toDateString(),
        'transporteur_id' => $transporteurId,
        'livraison_ids' => [$premiereLivraison, $secondeLivraison],
        'points' => [
            [
                'livraison_id' => $premiereLivraison,
                'adresse_livraison' => 'Marché Central, Douala',
                'contact_livraison' => '',
            ],
            [
                'livraison_id' => $secondeLivraison,
                'adresse_livraison' => 'Bonapriso, Rue 12',
                'contact_livraison' => 'M. Bello — 690000002',
            ],
        ],
    ]);

    $response->assertStatus(422);

    expect($response->json('errors')['points.0.contact_livraison'][0] ?? null)
        ->toBe('Précisez le contact de livraison de chaque point.')
        ->and(DB::table('tournees')->count())->toBe(0);
});

it('refuse une livraison déjà rattachée à une tournée', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $tournee = creerTourneePourTest($utilisateur, 'BL-DEPUIS-DOUBLON', 5);

    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Livreur Doublon',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($utilisateur)->postJson('/tournees/depuis-livraisons', [
        'date_tournee' => now()->toDateString(),
        'transporteur_id' => $transporteurId,
        'livraison_ids' => [$tournee['livraison_id']],
    ])->assertStatus(422);

    expect($response->json('details.livraison_ids.0'))->toContain('appartient déjà à une tournée')
        ->and(DB::table('tournees')->count())->toBe(1);
});

it('refuse une livraison qui n\'est plus en préparation', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $bordereau = creerBordereauTournee('BL-DEPUIS-STATUT', 5);
    $livraisonId = creerLivraisonDepuisBordereau($bordereau['bordereau_id'], 'LI-DEPUIS-STATUT', 'terminee');

    $transporteurId = DB::table('transporteurs')->insertGetId([
        'nom' => 'Livreur Statut',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($utilisateur)->postJson('/tournees/depuis-livraisons', [
        'date_tournee' => now()->toDateString(),
        'transporteur_id' => $transporteurId,
        'livraison_ids' => [$livraisonId],
    ])->assertStatus(422)
        ->assertJsonPath('details.livraison_ids.0', 'La livraison LI-DEPUIS-STATUT n\'est plus en préparation.');

    expect(DB::table('tournees')->count())->toBe(0);
});

it('filtre les livraisons qui ne sont pas encore dans une tournée', function (): void {
    $utilisateur = creerUtilisateurTourneeEndpoints();
    $bordereau = creerBordereauTournee('BL-SANS-TOURNEE', 5);
    $disponible = creerLivraisonDepuisBordereau($bordereau['bordereau_id'], 'LI-SANS-TOURNEE');
    $dansTournee = creerLivraisonDepuisBordereau($bordereau['bordereau_id'], 'LI-AVEC-TOURNEE');

    $tourneeId = DB::table('tournees')->insertGetId([
        'code_tournee' => 'TRN-SANS-TOURNEE',
        'date_tournee' => now()->toDateString(),
        'statut' => 'planifiee',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('livraisons')->where('id', $dansTournee)->update(['tournee_id' => $tourneeId, 'ordre_tournee' => 1]);

    $response = $this->actingAs($utilisateur)
        ->getJson('/livraisons?statut=en_preparation&sans_tournee=1');

    $response->assertOk()->assertJsonCount(1);
    expect($response->json('0.id'))->toBe($disponible);
});
