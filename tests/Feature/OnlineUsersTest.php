<?php

use App\Models\ParametreSociete;
use App\Models\Role;
use App\Models\User;
use App\Models\UserPresence;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;

beforeEach(function () {
    URL::forceRootUrl('http://localhost');
    $this->withoutVite();
    $this->withCredentials();
    $this->withCookie(config('session.cookie'), session()->getId());

    foreach ([
        '0001_01_01_000000_create_users_table.php',
        '2025_01_01_000001_create_roles_table.php',
        '2025_01_01_000004_create_user_roles_table.php',
        '2025_01_01_000005_create_activity_logs_table.php',
        '2025_01_15_add_code_to_activity_logs.php',
        '2026_09_18_090643_create_user_presences_table.php',
        '2026_11_24_000002_add_uuid_to_sync_tables.php',
        '2026_11_27_194300_backfill_uuid_in_user_presences_table.php',
    ] as $migration) {
        (require database_path('migrations/'.$migration))->up();
    }

    Schema::table('user_presences', function (Blueprint $table): void {
        $table->uuid('user_uuid')->nullable();
    });

    Schema::create('sync_outbox', function (Blueprint $table): void {
        $table->id();
        $table->string('table_name')->index();
        $table->string('record_uuid')->index();
        $table->string('operation', 20);
        $table->json('payload')->nullable();
        $table->timestamp('occurred_at')->index();
        $table->timestamp('synced_at')->nullable();
        $table->unsignedInteger('attempts')->default(0);
        $table->text('last_error')->nullable();
        $table->timestamps();
    });

    Schema::table('users', function (Blueprint $table): void {
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->string('role')->nullable();
    });

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->string('nom_court')->nullable();
        $table->string('activite')->nullable();
        $table->string('num_contribuable')->nullable();
        $table->string('tel_1')->nullable();
        $table->string('devise')->default('XAF');
        $table->decimal('tva', 5, 2)->default(0);
        $table->boolean('afficher_agences_construction')->default(false);
        $table->json('presence_visible_roles')->nullable();
        $table->boolean('is_active')->default(false);
        $table->string('logo_path')->nullable();
        $table->timestamps();
    });

    Route::middleware('web')->get('/presence-test', fn () => Inertia::render('Accueil'));
    $this->freezeSecond();
});

function presenceUser(array $attributes = []): User
{
    return User::withoutEvents(fn () => User::factory()->create(array_merge([
        'uuid' => (string) Str::uuid(),
    ], $attributes)));
}

function presenceSession(User $user, string $session, int $seenSecondsAgo = 0, int $connectedMinutesAgo = 10): UserPresence
{
    return UserPresence::query()->create([
        'session_hash' => hash('sha256', $session),
        'user_id' => $user->id,
        'user_uuid' => $user->uuid,
        'connected_at' => now()->subMinutes($connectedMinutesAgo),
        'last_seen_at' => now()->subSeconds($seenSecondsAgo),
    ]);
}

it('refuse la liste aux visiteurs et aux utilisateurs ordinaires', function () {
    $this->getJson('/api/online-users')->assertUnauthorized();
    $this->postJson('/api/presence')->assertUnauthorized();

    $user = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);
    $this->actingAs($user)->getJson('/api/online-users')->assertForbidden();
    $this->postJson('/api/presence')->assertNoContent();
    expect(UserPresence::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('compte chaque personne une seule fois et inclut le super utilisateur', function () {
    $admin = presenceUser(['name' => 'Administrateur']);
    $other = presenceUser(['name' => 'Autre personne']);
    $offline = presenceUser();
    $firstConnection = presenceSession($other, 'first', connectedMinutesAgo: 20)->connected_at->toIso8601String();
    presenceSession($other, 'second', connectedMinutesAgo: 5);
    presenceSession($offline, 'expired', seenSecondsAgo: 120);

    $response = $this->actingAs($admin)->getJson('/api/online-users')
        ->assertSuccessful()
        ->assertJsonPath('count', 2)
        ->assertJsonCount(2, 'users');

    $people = collect($response->json('users'))->keyBy('id');
    expect($people[$admin->id]['is_self'])->toBeTrue()
        ->and($people[$other->id]['connected_at'])->toBe($firstConnection)
        ->and($people[$other->id]['is_self'])->toBeFalse()
        ->and(array_keys($people[$admin->id]))->toBe(['id', 'name', 'role', 'connected_at', 'is_self']);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('résout les présences dont le user_uuid est absent ou obsolète', function () {
    $admin = presenceUser(['name' => 'Admin']);
    $legacy = presenceUser(['name' => 'Legacy']);

    DB::table('user_presences')->insert([
        [
            'session_hash' => hash('sha256', 'sans-user-uuid'),
            'uuid' => (string) Str::uuid(),
            'user_id' => $legacy->id,
            'user_uuid' => null,
            'connected_at' => now()->subMinutes(10),
            'last_seen_at' => now(),
        ],
        [
            'session_hash' => hash('sha256', 'user-uuid-obsolète'),
            'uuid' => (string) Str::uuid(),
            'user_id' => $legacy->id,
            'user_uuid' => (string) Str::uuid(),
            'connected_at' => now()->subMinutes(5),
            'last_seen_at' => now(),
        ],
    ]);

    $this->actingAs($admin)->getJson('/api/online-users')
        ->assertSuccessful()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('users.1.id', $legacy->id);
});

it('autorise aussi le rôle super_admin et affiche les rôles actifs', function () {
    $admin = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);
    $superRole = Role::query()->create(['name' => 'super_admin', 'display_name' => 'Super administrateur']);
    $admin->assignRole($superRole);
    $seller = presenceUser(['name' => 'Vendeur', 'authenticatable_type' => App\Models\Vendeur::class]);
    $sellerRole = Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur']);
    $seller->assignRole($sellerRole);
    $expiredRole = Role::query()->create(['name' => 'ancien', 'display_name' => 'Ancien rôle']);
    $seller->roles()->attach($expiredRole, ['is_active' => true, 'expires_at' => now()->subMinute()]);
    presenceSession($seller, 'seller');

    $response = $this->actingAs($admin)->getJson('/api/online-users')->assertSuccessful();
    expect(collect($response->json('users'))->firstWhere('id', $seller->id)['role'])->toBe('Vendeur');
});

it('retire les personnes sans signal après deux minutes', function () {
    $admin = presenceUser();
    $other = presenceUser();
    presenceSession($other, 'other');
    $this->actingAs($admin)->getJson('/api/online-users')->assertJsonPath('count', 2);
    $this->travel(121)->seconds();
    $this->getJson('/api/online-users')->assertJsonPath('count', 1)->assertJsonPath('users.0.id', $admin->id);
});

it('conserve l’heure de connexion entre les signaux de présence', function () {
    $user = presenceUser();
    $this->actingAs($user)->postJson('/api/presence')->assertNoContent();
    $connectedAt = UserPresence::query()->firstOrFail()->connected_at->toIso8601String();
    $this->travel(30)->seconds();
    $this->postJson('/api/presence')->assertNoContent();
    expect(UserPresence::query()->count())->toBe(1)
        ->and(UserPresence::query()->firstOrFail()->connected_at->toIso8601String())->toBe($connectedAt)
        ->and(UserPresence::query()->firstOrFail()->last_seen_at->equalTo(now()))->toBeTrue();
});

it('génère un uuid dès le premier signal de présence et le conserve ensuite', function () {
    $user = presenceUser();
    $this->actingAs($user)->postJson('/api/presence')->assertNoContent();

    $uuid = UserPresence::query()->firstOrFail()->uuid;
    expect(Str::isUuid($uuid))->toBeTrue();

    $this->travel(30)->seconds();
    $this->postJson('/api/presence')->assertNoContent();

    expect(UserPresence::query()->firstOrFail()->uuid)->toBe($uuid);
});

it('remplit les uuid de présence manquants lors de la migration de rattrapage', function () {
    $user = presenceUser();
    $uuidExistant = (string) Str::uuid();
    $hashExistant = hash('sha256', 'session-deja-uuid');
    $hashAReparer = hash('sha256', 'session-sans-uuid');

    DB::table('user_presences')->insert([
        [
            'session_hash' => $hashExistant,
            'uuid' => $uuidExistant,
            'user_id' => $user->id,
            'connected_at' => now()->subMinutes(10),
            'last_seen_at' => now(),
        ],
        [
            'session_hash' => $hashAReparer,
            'uuid' => null,
            'user_id' => $user->id,
            'connected_at' => now()->subMinutes(5),
            'last_seen_at' => now(),
        ],
    ]);

    (require database_path('migrations/2026_11_27_194300_backfill_uuid_in_user_presences_table.php'))->up();

    $presences = UserPresence::query()->get()->keyBy('session_hash');

    expect($presences->get($hashExistant)->uuid)->toBe($uuidExistant)
        ->and(Str::isUuid($presences->get($hashAReparer)->uuid))->toBeTrue()
        ->and($presences->get($hashAReparer)->uuid)->not->toBe($uuidExistant);
});

it('enregistre la connexion et retire uniquement la session déconnectée', function () {
    $user = presenceUser();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $this->withCookie(config('session.cookie'), session()->getId());
    expect(UserPresence::query()->where('user_id', $user->id)->count())->toBe(1);
    expect(UserPresence::query()->firstOrFail()->connected_at->equalTo(now()))->toBeTrue();
    presenceSession($user, 'another-browser');
    $this->post('/logout')->assertRedirect();
    expect(UserPresence::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and(UserPresence::query()->firstOrFail()->session_hash)->toBe(hash('sha256', 'another-browser'));
});

it('partage la visibilité du badge selon les droits', function (bool $isSuperAdmin) {
    $user = presenceUser(['authenticatable_type' => $isSuperAdmin ? null : App\Models\Vendeur::class]);
    $this->actingAs($user)->get('/presence-test')
        ->assertSuccessful()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->where('auth.can_view_online_users', $isSuperAdmin));
})->with([true, false]);

it('exclut les présences des tables importables', function () {
    expect(app(App\Services\ImportCatalogService::class)->isImportable('user_presences'))->toBeFalse();
});

function presenceSociete(array $roles, bool $active = true): ParametreSociete
{
    return ParametreSociete::query()->create([
        'nom' => 'Société test',
        'nom_court' => 'ST',
        'activite' => 'Test',
        'num_contribuable' => 'M0001',
        'tel_1' => '+237600000000',
        'devise' => 'XAF',
        'tva' => 19.25,
        'is_active' => $active,
        'presence_visible_roles' => $roles,
    ]);
}

it('autorise les rôles choisis par le super administrateur à voir les connexions', function () {
    presenceSociete(['vendeur']);

    $role = Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur']);
    $allowed = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);
    $allowed->assignRole($role);
    $denied = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);

    $this->actingAs($allowed)->getJson('/api/online-users')->assertSuccessful();
    $this->actingAs($denied)->getJson('/api/online-users')->assertForbidden();
});

it('partage la visibilité du badge avec les rôles autorisés', function () {
    presenceSociete(['superviseur_ventes']);

    $role = Role::query()->create(['name' => 'superviseur_ventes', 'display_name' => 'Superviseur ventes']);
    $allowed = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);
    $allowed->assignRole($role);
    $denied = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);

    $this->actingAs($allowed)
        ->get('/presence-test')
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->where('auth.can_view_online_users', true));

    $this->actingAs($denied)
        ->get('/presence-test')
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->where('auth.can_view_online_users', false));
});

it('garde l’accès du super administrateur même si son rôle n’est pas autorisé', function () {
    presenceSociete(['vendeur']);

    $admin = presenceUser();

    $this->actingAs($admin)->getJson('/api/online-users')->assertSuccessful();
});

it('applique les rôles de la première société lorsque aucune n’est active', function () {
    presenceSociete(['vendeur'], active: false);

    $role = Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur']);
    $allowed = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);
    $allowed->assignRole($role);

    $this->actingAs($allowed)->getJson('/api/online-users')->assertSuccessful();
});

it('enregistre les rôles autorisés depuis les paramètres de la société', function () {
    Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur']);
    Role::query()->create(['name' => 'comptable', 'display_name' => 'Comptable']);

    $this->putJson('/entreprise', [
        'nom' => 'Société test',
        'nom_court' => 'ST',
        'activite' => 'Test',
        'num_contribuable' => 'M0001',
        'tel_1' => '+237600000000',
        'devise' => 'XAF',
        'tva' => 19.25,
        'presence_visible_roles' => ['vendeur', 'comptable', 'vendeur'],
    ])->assertSuccessful();

    expect(ParametreSociete::query()->firstOrFail()->presence_visible_roles)->toBe(['vendeur', 'comptable']);
});

it('liste les rôles actifs pour le super administrateur uniquement', function () {
    $admin = presenceUser();
    Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur', 'is_active' => true]);
    Role::query()->create(['name' => 'archive', 'display_name' => 'Archivé', 'is_active' => false]);
    $other = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);

    $this->actingAs($other)->getJson('/api/online-users/roles')->assertForbidden();

    $this->actingAs($admin)
        ->getJson('/api/online-users/roles')
        ->assertSuccessful()
        ->assertJsonCount(1, 'roles')
        ->assertJsonPath('roles.0.name', 'vendeur');
});

it('expose la sélection actuelle des rôles au super administrateur', function () {
    presenceSociete(['vendeur']);
    $admin = presenceUser();
    Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur', 'is_active' => true]);

    $this->actingAs($admin)
        ->getJson('/api/online-users/roles')
        ->assertSuccessful()
        ->assertJsonPath('selected', ['vendeur'])
        ->assertJsonPath('societe.nom', 'Société test');
});

it('permet au super administrateur d’enregistrer les rôles autorisés', function () {
    $societe = presenceSociete([]);
    Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur', 'is_active' => true]);
    Role::query()->create(['name' => 'comptable', 'display_name' => 'Comptable', 'is_active' => true]);
    $admin = presenceUser();

    $this->actingAs($admin)
        ->putJson('/api/online-users/roles', ['roles' => ['vendeur', 'comptable', 'vendeur']])
        ->assertSuccessful()
        ->assertJsonPath('selected', ['vendeur', 'comptable']);

    expect($societe->fresh()->presence_visible_roles)->toBe(['vendeur', 'comptable']);
});

it('refuse la modification de la visibilité aux autres utilisateurs', function () {
    presenceSociete([]);
    Role::query()->create(['name' => 'vendeur', 'display_name' => 'Vendeur', 'is_active' => true]);
    $other = presenceUser(['authenticatable_type' => App\Models\Vendeur::class]);

    $this->actingAs($other)
        ->putJson('/api/online-users/roles', ['roles' => ['vendeur']])
        ->assertForbidden();
});

it('rejette un rôle inconnu lors de l’enregistrement', function () {
    presenceSociete([]);
    $admin = presenceUser();

    $this->actingAs($admin)
        ->putJson('/api/online-users/roles', ['roles' => ['inconnu']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('roles.0');
});
