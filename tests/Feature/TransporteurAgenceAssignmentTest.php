<?php

use App\Models\User;
use App\Services\Sync\SyncContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');
    SyncContext::$recording = false;
    creerSchemaTransporteurAgenceAssignment();
});

afterEach(function (): void {
    SyncContext::$recording = true;
});

function creerSchemaTransporteurAgenceAssignment(): void
{
    $tables = [
        'activity_logs',
        'livraisons',
        'bordereaux_livraison',
        'transporteur_agences',
        'transporteurs',
        'user_permissions',
        'permissions',
        'user_roles',
        'roles',
        'caissiers',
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
        $table->string('uuid')->nullable();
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

    Schema::create('caissiers', function (Blueprint $table): void {
        $table->id();
        $table->string('nom')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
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

    Schema::create('permissions', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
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
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->string('email')->nullable();
        $table->string('telephone')->nullable();
        $table->string('pays')->nullable();
        $table->decimal('tarif_base', 10, 2)->default(0);
        $table->decimal('capacite_charge', 10, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('transporteur_agences', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('transporteur_id');
        $table->string('transporteur_uuid')->nullable();
        $table->unsignedBigInteger('agence_id');
        $table->string('agence_uuid')->nullable();
        $table->timestamps();

        $table->unique(['transporteur_uuid', 'agence_uuid']);
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('livraisons', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('statut')->nullable();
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

function creerAgenceTransporteurAgence(string $uuid, string $libelle): int
{
    return DB::table('agences')->insertGetId([
        'uuid' => $uuid,
        'identifiant' => strtoupper($uuid),
        'libelle' => $libelle,
        'statut' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function creerRoleTransporteurAgence(string $nom): int
{
    return DB::table('roles')->insertGetId([
        'name' => $nom,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function creerPermissionTransporteurAgence(string $nom): int
{
    return DB::table('permissions')->insertGetId([
        'name' => $nom,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function creerSuperAdminTransporteurAgence(): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Super Admin',
        'email' => 'super-admin-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

function creerUtilisateurAgenceTransporteurAgence(int $agenceId): User
{
    $caissierId = DB::table('caissiers')->insertGetId([
        'nom' => 'Caissier Agence',
        'agence_id' => $agenceId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Caissier Agence',
        'email' => 'caissier-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => \App\Models\Caissier::class,
        'authenticatable_id' => $caissierId,
    ]));
}

/**
 * @param  array<int, string>  $agenceUuids
 */
function creerTransporteurAgence(array $agenceUuids, string $nom): int
{
    $uuid = (string) Str::uuid();
    $principale = $agenceUuids[0] ?? null;
    $principaleId = $principale
        ? DB::table('agences')->where('uuid', $principale)->value('id')
        : null;

    $transporteurId = DB::table('transporteurs')->insertGetId([
        'uuid' => $uuid,
        'nom' => $nom,
        'agence_id' => $principaleId,
        'agence_uuid' => $principale,
        'actif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ($agenceUuids as $agenceUuid) {
        DB::table('transporteur_agences')->insert([
            'transporteur_id' => $transporteurId,
            'transporteur_uuid' => $uuid,
            'agence_id' => DB::table('agences')->where('uuid', $agenceUuid)->value('id'),
            'agence_uuid' => $agenceUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return $transporteurId;
}

function uuidsAgencesTransporteur(int $transporteurId): array
{
    return DB::table('transporteur_agences')
        ->where('transporteur_id', $transporteurId)
        ->pluck('agence_uuid')
        ->sort()
        ->values()
        ->all();
}

it('attribue plusieurs agences par UUID à la création d’un transporteur', function (): void {
    $agenceLittoral = creerAgenceTransporteurAgence('uuid-agence-littoral', 'Agence Littoral');
    creerAgenceTransporteurAgence('uuid-agence-ouest', 'Agence Ouest');
    $roleId = creerRoleTransporteurAgence('livreur');
    $permissionId = creerPermissionTransporteurAgence('view.suivi_livraisons');

    $this->actingAs(creerSuperAdminTransporteurAgence())
        ->postJson('/transporteurs', [
            'nom' => 'Trans Express',
            'email' => 'trans-express@example.com',
            'password' => 'motdepasse123',
            'roles' => [$roleId],
            'permissions' => [$permissionId],
            'agence_uuids' => ['uuid-agence-littoral', 'uuid-agence-ouest'],
        ])
        ->assertCreated();

    $transporteur = DB::table('transporteurs')->where('nom', 'Trans Express')->first();

    expect($transporteur)->not->toBeNull()
        ->and($transporteur->agence_uuid)->toBe('uuid-agence-littoral')
        ->and((int) $transporteur->agence_id)->toBe($agenceLittoral)
        ->and(uuidsAgencesTransporteur((int) $transporteur->id))
        ->toBe(['uuid-agence-littoral', 'uuid-agence-ouest']);
});

it('enregistre un transporteur global quand aucune agence n’est fournie', function (): void {
    $roleId = creerRoleTransporteurAgence('livreur');
    $permissionId = creerPermissionTransporteurAgence('view.suivi_livraisons');

    $this->actingAs(creerSuperAdminTransporteurAgence())
        ->postJson('/transporteurs', [
            'nom' => 'Transporteur Global',
            'email' => 'global@example.com',
            'password' => 'motdepasse123',
            'roles' => [$roleId],
            'permissions' => [$permissionId],
            'agence_uuids' => [],
        ])
        ->assertCreated();

    $transporteur = DB::table('transporteurs')->where('nom', 'Transporteur Global')->first();

    expect($transporteur)->not->toBeNull()
        ->and($transporteur->agence_uuid)->toBeNull()
        ->and($transporteur->agence_id)->toBeNull()
        ->and(uuidsAgencesTransporteur((int) $transporteur->id))->toBe([]);
});

it('force l’agence de l’utilisateur non habilité à gérer toutes les agences', function (): void {
    $agenceId = creerAgenceTransporteurAgence('uuid-agence-utilisateur', 'Agence Utilisateur');
    creerAgenceTransporteurAgence('uuid-agence-autre', 'Agence Autre');
    $roleId = creerRoleTransporteurAgence('livreur');
    $permissionId = creerPermissionTransporteurAgence('view.suivi_livraisons');

    $this->actingAs(creerUtilisateurAgenceTransporteurAgence($agenceId))
        ->postJson('/transporteurs', [
            'nom' => 'Transporteur Rattaché',
            'email' => 'rattache@example.com',
            'password' => 'motdepasse123',
            'roles' => [$roleId],
            'permissions' => [$permissionId],
            'agence_uuids' => ['uuid-agence-autre'],
        ])
        ->assertCreated();

    $transporteur = DB::table('transporteurs')->where('nom', 'Transporteur Rattaché')->first();

    expect($transporteur)->not->toBeNull()
        ->and($transporteur->agence_uuid)->toBe('uuid-agence-utilisateur')
        ->and((int) $transporteur->agence_id)->toBe($agenceId)
        ->and(uuidsAgencesTransporteur((int) $transporteur->id))->toBe(['uuid-agence-utilisateur']);
});

it('modifie puis retire les agences d’un transporteur existant', function (): void {
    $agenceInitiale = creerAgenceTransporteurAgence('uuid-agence-initiale', 'Agence Initiale');
    creerAgenceTransporteurAgence('uuid-agence-nouvelle', 'Agence Nouvelle');
    $transporteurId = creerTransporteurAgence(['uuid-agence-initiale'], 'Transporteur Mobile');

    $superAdmin = creerSuperAdminTransporteurAgence();

    $this->actingAs($superAdmin)
        ->putJson("/transporteurs/{$transporteurId}", [
            'nom' => 'Transporteur Mobile',
            'email' => 'mobile@example.com',
            'agence_uuids' => ['uuid-agence-nouvelle', 'uuid-agence-initiale'],
        ])
        ->assertOk();

    $transporteur = DB::table('transporteurs')->where('id', $transporteurId)->first();

    expect($transporteur->agence_uuid)->toBe('uuid-agence-nouvelle')
        ->and((int) $transporteur->agence_id)->toBe((int) DB::table('agences')->where('uuid', 'uuid-agence-nouvelle')->value('id'))
        ->and(uuidsAgencesTransporteur($transporteurId))
        ->toBe(['uuid-agence-initiale', 'uuid-agence-nouvelle']);

    $this->actingAs($superAdmin)
        ->putJson("/transporteurs/{$transporteurId}", [
            'nom' => 'Transporteur Mobile',
            'email' => 'mobile@example.com',
            'agence_uuids' => [],
        ])
        ->assertOk();

    $transporteur = DB::table('transporteurs')->where('id', $transporteurId)->first();

    expect($transporteur->agence_uuid)->toBeNull()
        ->and($transporteur->agence_id)->toBeNull()
        ->and(uuidsAgencesTransporteur($transporteurId))->toBe([]);

    expect((int) $agenceInitiale)->toBeGreaterThan(0);
});

it('filtre les transporteurs par UUID d’agence ou transporteurs globaux', function (): void {
    $agenceA = creerAgenceTransporteurAgence('uuid-agence-a', 'Agence A');
    $agenceB = creerAgenceTransporteurAgence('uuid-agence-b', 'Agence B');

    creerTransporteurAgence(['uuid-agence-a', 'uuid-agence-b'], 'Transporteur Multi');
    creerTransporteurAgence(['uuid-agence-b'], 'Transporteur B');
    creerTransporteurAgence([], 'Transporteur Global');

    $superAdmin = creerSuperAdminTransporteurAgence();

    $this->actingAs($superAdmin)
        ->getJson('/transporteurs?agence_uuid=uuid-agence-a')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nom', 'Transporteur Multi')
        ->assertJsonPath('data.0.agences.0.uuid', 'uuid-agence-a');

    $this->actingAs($superAdmin)
        ->getJson('/transporteurs?sans_agence=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nom', 'Transporteur Global');

    expect($agenceA)->not->toBe($agenceB);
});

it('empêche un utilisateur non habilité de changer les agences d’un transporteur', function (): void {
    $agenceUtilisateur = creerAgenceTransporteurAgence('uuid-agence-utilisateur', 'Agence Utilisateur');
    creerAgenceTransporteurAgence('uuid-agence-interdite', 'Agence Interdite');
    $transporteurId = creerTransporteurAgence(['uuid-agence-utilisateur'], 'Transporteur Verrouillé');

    $this->actingAs(creerUtilisateurAgenceTransporteurAgence($agenceUtilisateur))
        ->putJson("/transporteurs/{$transporteurId}", [
            'nom' => 'Transporteur Renommé',
            'email' => 'renomme@example.com',
            'agence_uuids' => ['uuid-agence-interdite'],
        ])
        ->assertOk();

    expect(uuidsAgencesTransporteur($transporteurId))->toBe(['uuid-agence-utilisateur'])
        ->and(DB::table('transporteurs')->where('id', $transporteurId)->value('agence_uuid'))
        ->toBe('uuid-agence-utilisateur');
});
