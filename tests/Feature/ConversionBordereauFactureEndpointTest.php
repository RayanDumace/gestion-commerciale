<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');

    creerSchemaConversionBordereauFacture();
});

afterEach(function (): void {
    DB::disableQueryLog();
});

function creerSchemaConversionBordereauFacture(): void
{
    $tables = [
        'conversions_bordereau_factures',
        'paiements',
        'factures',
        'facture_vente_directs',
        'bordereaux_livraison',
        'clients',
        'agences',
        'parametre_societes',
        'activity_logs',
        'user_roles',
        'roles',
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
        $table->string('libelle')->nullable();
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
        $table->string('role')->nullable();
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

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('code_facture')->nullable();
        $table->date('date_facture')->nullable();
        $table->string('acheteur')->nullable();
        $table->decimal('acompte', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('code_facture')->nullable();
        $table->date('date_facture')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->decimal('acompte', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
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
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('conversions_bordereau_factures', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('bordereau_id')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('vendeur_id')->nullable();
        $table->unsignedBigInteger('mode_paiement_id')->nullable();
        $table->date('date_conversion')->nullable();
        $table->date('date_facture')->nullable();
        $table->date('date_echeance')->nullable();
        $table->decimal('montant_ht', 14, 2)->default(0);
        $table->decimal('montant_tva', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->decimal('remise', 8, 2)->default(0);
        $table->text('conditions_paiement')->nullable();
        $table->text('observations')->nullable();
        $table->string('statut')->default('reussie');
        $table->timestamps();
    });

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('action')->nullable();
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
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

function creerUtilisateurConversionBordereauFacture(): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Utilisateur Conversion',
        'email' => 'conversion-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

function creerConversionBordereauFacture(int $index, int $agenceId): void
{
    $clientId = DB::table('clients')->insertGetId([
        'code' => 'CLI-'.$index,
        'nom' => 'Client '.$index,
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    $factureId = DB::table('factures')->insertGetId([
        'code_facture' => 'FA-'.$index,
        'date_facture' => '2026-01-02',
        'client_id' => $clientId,
        'agence_id' => $agenceId,
        'acompte' => 5000,
        'montant_ttc' => 20000,
        'created_at' => '2026-01-02 00:00:00',
        'updated_at' => '2026-01-02 00:00:00',
    ]);

    DB::table('paiements')->insert([
        'facture_id' => $factureId,
        'montant' => 5000,
        'created_at' => '2026-01-03 00:00:00',
        'updated_at' => '2026-01-03 00:00:00',
    ]);

    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'numero_bordereau' => 'BL-'.$index,
        'date_bordereau' => '2026-01-01',
        'client_id' => $clientId,
        'agence_id' => $agenceId,
        'facture_normale_id' => $factureId,
        'montant_ttc' => 20000,
        'statut' => 'livre',
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    DB::table('conversions_bordereau_factures')->insert([
        'bordereau_id' => $bordereauId,
        'facture_id' => $factureId,
        'agence_id' => $agenceId,
        'date_conversion' => '2026-01-02',
        'montant_ttc' => 20000,
        'statut' => 'reussie',
        'created_at' => sprintf('2026-01-02 00:%02d:00', $index),
        'updated_at' => sprintf('2026-01-02 00:%02d:00', $index),
    ]);
}

it('retourne les conversions sans requêtes N+1', function (): void {
    $utilisateur = creerUtilisateurConversionBordereauFacture();

    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-TEST',
        'libelle' => 'Agence test',
        'statut' => 'active',
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    creerConversionBordereauFacture(1, $agenceId);
    creerConversionBordereauFacture(2, $agenceId);

    DB::enableQueryLog();
    DB::flushQueryLog();

    $premiereReponse = $this->actingAs($utilisateur)->getJson('/conversions-bordereau-facture');
    $requetesAvecDeuxConversions = count(DB::getQueryLog());

    for ($index = 3; $index <= 12; $index++) {
        creerConversionBordereauFacture($index, $agenceId);
    }

    DB::flushQueryLog();

    $secondeReponse = $this->actingAs($utilisateur)->getJson('/conversions-bordereau-facture');
    $requetesAvecDouzeConversions = count(DB::getQueryLog());

    $premiereReponse->assertOk();
    $secondeReponse->assertOk();

    $premiereReponse->assertJsonCount(2);
    $secondeReponse->assertJsonCount(12);

    expect($secondeReponse->json()[0]['client'])->toBe('Client 12');
    expect($secondeReponse->json()[0]['facture_creee'])->toBe('FA-12');
    expect($secondeReponse->json()[0]['montant_paye'])->toBe('10 000');

    expect($requetesAvecDouzeConversions)->toBeLessThanOrEqual($requetesAvecDeuxConversions + 1);
});

it('pagine les conversions 10 par 10', function (): void {
    $utilisateur = creerUtilisateurConversionBordereauFacture();

    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-TEST',
        'libelle' => 'Agence test',
        'statut' => 'active',
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    for ($index = 1; $index <= 12; $index++) {
        creerConversionBordereauFacture($index, $agenceId);
    }

    $premierePage = $this->actingAs($utilisateur)->getJson('/conversions-bordereau-facture?paginate=1&page=1');
    $premierePage->assertOk();
    $premierePage->assertJsonCount(10, 'data');

    expect($premierePage->json('total'))->toBe(12)
        ->and($premierePage->json('per_page'))->toBe(10)
        ->and($premierePage->json('last_page'))->toBe(2)
        ->and($premierePage->json('from'))->toBe(1)
        ->and($premierePage->json('to'))->toBe(10);

    $secondePage = $this->actingAs($utilisateur)->getJson('/conversions-bordereau-facture?paginate=1&page=2');
    $secondePage->assertOk();
    $secondePage->assertJsonCount(2, 'data');

    expect($secondePage->json('from'))->toBe(11)
        ->and($secondePage->json('to'))->toBe(12);
});
