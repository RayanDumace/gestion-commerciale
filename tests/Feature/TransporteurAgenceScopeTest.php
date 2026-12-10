<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    $tables = ['commerciaux', 'transporteurs', 'user_roles', 'roles', 'agences', 'parametre_societes', 'users'];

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
        $table->string('uuid')->nullable();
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
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('nom')->nullable();
        $table->timestamps();
    });
});

function creerUtilisateurTransporteurTest(int $transporteurId): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Livreur Test',
        'email' => 'livreur-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => \App\Models\Transporteur::class,
        'authenticatable_id' => $transporteurId,
    ]));
}

it('affiche les transporteurs globaux et ceux de l’agence de l’utilisateur', function (): void {
    $agenceId = DB::table('agences')->insertGetId([
        'uuid' => 'agence-a-uuid',
        'libelle' => 'Agence A',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('agences')->insert([
        'uuid' => 'agence-b-uuid',
        'libelle' => 'Agence B',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $utilisateurTransporteurId = DB::table('transporteurs')->insertGetId([
        'uuid' => 'transporteur-utilisateur-uuid',
        'nom' => 'Livreur Agence A',
        'agence_id' => $agenceId,
        'agence_uuid' => 'agence-a-uuid',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('transporteurs')->insert([
        [
            'uuid' => 'transporteur-global-uuid',
            'nom' => 'Transporteur Global',
            'agence_id' => null,
            'agence_uuid' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'uuid' => 'transporteur-agence-a-uuid',
            'nom' => 'Transporteur Agence A',
            'agence_id' => $agenceId,
            'agence_uuid' => 'agence-a-uuid',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'uuid' => 'transporteur-agence-b-uuid',
            'nom' => 'Transporteur Agence B',
            'agence_id' => 2,
            'agence_uuid' => 'agence-b-uuid',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $utilisateur = creerUtilisateurTransporteurTest($utilisateurTransporteurId);

    $response = $this->actingAs($utilisateur)->getJson('/transporteurs?compact=1');

    $response->assertOk()
        ->assertJsonCount(3)
        ->assertJsonFragment(['nom' => 'Transporteur Global'])
        ->assertJsonFragment(['nom' => 'Transporteur Agence A'])
        ->assertJsonFragment(['nom' => 'Livreur Agence A'])
        ->assertJsonMissing(['nom' => 'Transporteur Agence B']);
});

it('affiche les transporteurs globaux à un utilisateur sans agence', function (): void {
    DB::table('agences')->insert([
        'uuid' => 'agence-a-uuid',
        'libelle' => 'Agence A',
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('transporteurs')->insert([
        [
            'uuid' => 'transporteur-global-uuid',
            'nom' => 'Transporteur Global',
            'agence_id' => null,
            'agence_uuid' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'uuid' => 'transporteur-agence-a-uuid',
            'nom' => 'Transporteur Agence A',
            'agence_id' => 1,
            'agence_uuid' => 'agence-a-uuid',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $commercialId = DB::table('commerciaux')->insertGetId([
        'nom' => 'Commercial Sans Agence',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $utilisateur = User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Commercial Test',
        'email' => 'commercial-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => \App\Models\Commercial::class,
        'authenticatable_id' => $commercialId,
    ]));

    $this->actingAs($utilisateur)
        ->getJson('/transporteurs?compact=1')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['nom' => 'Transporteur Global'])
        ->assertJsonMissing(['nom' => 'Transporteur Agence A']);
});
