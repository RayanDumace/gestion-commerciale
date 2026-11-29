<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');
    creerSchemaLivraisonEndpoints();
});

function creerSchemaLivraisonEndpoints(): void
{
    $tables = ['livraison_points', 'livraisons', 'bordereaux_livraison', 'facture_vente_directs', 'clients', 'transporteurs', 'user_roles', 'roles', 'agences', 'parametre_societes', 'users'];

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
        $table->timestamps();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('acheteur')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('numero_bordereau')->nullable();
        $table->date('date_bordereau')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('facture_normale_id')->nullable();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->integer('total_articles')->default(0);
        $table->decimal('montant_ttc', 15, 2)->default(0);
        $table->string('type_document')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('livraisons', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('bordereau_id')->nullable();
        $table->string('code_livraison')->nullable();
        $table->date('date_livraison')->nullable();
        $table->date('date_prevue')->nullable();
        $table->string('type_livraison')->nullable();
        $table->string('mode_livraison')->default('directe');
        $table->boolean('geolocalisation')->default(false);
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('livraison_points', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_id');
        $table->unsignedInteger('ordre')->default(1);
        $table->string('libelle');
        $table->string('statut', 20)->default('en_attente');
        $table->timestamp('date_validation')->nullable();
        $table->timestamps();
    });
}

function creerUtilisateurLivraisonEndpoints(): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Utilisateur Livraison',
        'email' => 'livraison-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

it('renvoie une liste compacte des transporteurs', function (): void {
    $utilisateur = creerUtilisateurLivraisonEndpoints();

    DB::table('transporteurs')->insert([
        ['nom' => 'Transporteur B', 'created_at' => now(), 'updated_at' => now()],
        ['nom' => 'Transporteur A', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $response = $this->actingAs($utilisateur)->getJson('/transporteurs?compact=1');

    $response->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.nom', 'Transporteur A')
        ->assertJsonPath('1.nom', 'Transporteur B');

    expect($response->json('0'))->toHaveKeys(['id', 'nom'])->not->toHaveKey('adresse');
});

it('agrège les statistiques des bordereaux en conservant les clés attendues', function (): void {
    $utilisateur = creerUtilisateurLivraisonEndpoints();
    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-LIV',
        'libelle' => 'Agence Livraison',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $creerBordereau = function (string $numero, string $statut) use ($agenceId): int {
        return DB::table('bordereaux_livraison')->insertGetId([
            'numero_bordereau' => $numero,
            'date_bordereau' => '2026-01-01',
            'agence_id' => $agenceId,
            'statut' => $statut,
            'type_document' => 'facture_vente_directe',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    };

    $creerBordereau('BL-VALIDE', 'valide');
    $bordereauEnCours = $creerBordereau('BL-ENCOURS', 'valide');
    $creerBordereau('BL-ANNULE', 'annule');
    $bordereauTermine = $creerBordereau('BL-TERMINE', 'livre');

    DB::table('livraisons')->insert([
        ['bordereau_id' => $bordereauEnCours, 'code_livraison' => 'LI-1', 'statut' => 'en_cours', 'created_at' => now(), 'updated_at' => now()],
        ['bordereau_id' => $bordereauTermine, 'code_livraison' => 'LI-2', 'statut' => 'terminee', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $response = $this->actingAs($utilisateur)->getJson('/bordereaux-livraison/statistiques');

    $response->assertOk()
        ->assertJsonPath('total_bordereaux', 4)
        ->assertJsonPath('bordereaux_valides', 1)
        ->assertJsonPath('bordereaux_en_attente', 0)
        ->assertJsonPath('bordereaux_en_preparation', 0)
        ->assertJsonPath('bordereaux_annules', 1)
        ->assertJsonPath('bordereaux_livres', 1)
        ->assertJsonPath('bordereaux_avec_livraisons_en_cours', 1)
        ->assertJsonPath('bordereaux_avec_livraisons_terminees', 1);
});

it('agrège les statistiques des livraisons par statut', function (): void {
    $utilisateur = creerUtilisateurLivraisonEndpoints();
    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-LIV-2',
        'libelle' => 'Agence Livraison 2',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'numero_bordereau' => 'BL-STATS',
        'date_bordereau' => '2026-01-01',
        'agence_id' => $agenceId,
        'statut' => 'valide',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach (['en_preparation', 'en_cours', 'terminee', 'annulee'] as $index => $statut) {
        DB::table('livraisons')->insert([
            'bordereau_id' => $bordereauId,
            'code_livraison' => 'LI-STATS-'.$index,
            'statut' => $statut,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $response = $this->actingAs($utilisateur)->getJson('/livraisons/statistiques');

    $response->assertOk()
        ->assertJsonPath('total_livraisons', 4)
        ->assertJsonPath('livraisons_en_preparation', 1)
        ->assertJsonPath('livraisons_en_cours', 1)
        ->assertJsonPath('livraisons_terminees', 1)
        ->assertJsonPath('livraisons_annulees', 1);
});

it('pagine les bordereaux par pages de 10', function (): void {
    $utilisateur = creerUtilisateurLivraisonEndpoints();
    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-PAGE',
        'libelle' => 'Agence Pagination',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach (range(1, 12) as $index) {
        DB::table('bordereaux_livraison')->insert([
            'numero_bordereau' => 'BL-PAGE-'.$index,
            'date_bordereau' => '2026-01-01',
            'agence_id' => $agenceId,
            'type_document' => 'facture_vente_directe',
            'statut' => 'valide',
            'total_articles' => 1,
            'montant_ttc' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->actingAs($utilisateur)
        ->getJson('/bordereaux-livraison?paginate=1')
        ->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('per_page', 10)
        ->assertJsonPath('last_page', 2)
        ->assertJsonPath('total', 12)
        ->assertJsonCount(10, 'data');

    $this->actingAs($utilisateur)
        ->getJson('/bordereaux-livraison?paginate=1&page=2')
        ->assertOk()
        ->assertJsonPath('current_page', 2)
        ->assertJsonCount(2, 'data');
});

it('conserve une reponse en tableau quand la pagination n\'est pas demandee', function (): void {
    $utilisateur = creerUtilisateurLivraisonEndpoints();
    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-ARRAY',
        'libelle' => 'Agence Tableau',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach (range(1, 3) as $index) {
        DB::table('bordereaux_livraison')->insert([
            'numero_bordereau' => 'BL-ARRAY-'.$index,
            'date_bordereau' => '2026-01-01',
            'agence_id' => $agenceId,
            'statut' => 'valide',
            'total_articles' => 1,
            'montant_ttc' => 500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $response = $this->actingAs($utilisateur)->getJson('/bordereaux-livraison');

    $response->assertOk()->assertJsonCount(3);
    expect($response->json())->toBeArray();
});

it('pagine les livraisons avec une taille de page personnalisee', function (): void {
    $utilisateur = creerUtilisateurLivraisonEndpoints();
    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-LIV-PAGE',
        'libelle' => 'Agence Livraison Pagination',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'numero_bordereau' => 'BL-LIV-PAGE',
        'date_bordereau' => '2026-01-01',
        'agence_id' => $agenceId,
        'statut' => 'valide',
        'total_articles' => 1,
        'montant_ttc' => 500,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach (range(1, 7) as $index) {
        DB::table('livraisons')->insert([
            'bordereau_id' => $bordereauId,
            'code_livraison' => 'LI-PAGE-'.$index,
            'date_livraison' => '2026-01-01',
            'date_prevue' => '2026-01-02',
            'type_livraison' => 'complete',
            'statut' => 'en_preparation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->actingAs($utilisateur)
        ->getJson('/livraisons?paginate=1&per_page=5')
        ->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('per_page', 5)
        ->assertJsonPath('last_page', 2)
        ->assertJsonPath('total', 7)
        ->assertJsonCount(5, 'data');
});
