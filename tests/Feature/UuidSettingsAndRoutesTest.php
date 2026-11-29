<?php

use App\Models\Agence;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\Client;
use App\Models\Conditionnement;
use App\Models\Magasinier;
use App\Models\Permission;
use App\Models\Role;
use App\Models\TauxTva;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function uuidTestAgence(string $identifiant): Agence
{
    return Agence::query()->create([
        'identifiant' => $identifiant,
        'libelle' => 'Agence '.$identifiant,
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-'.$identifiant,
        'tel_1' => '600000000',
        'responsable' => 'Responsable',
        'statut' => 'active',
    ]);
}

function uuidTestAdmin(): User
{
    return User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
}

it('résout un UUID dans la liaison implicite et accepte des UUID dans les permissions', function (): void {
    $admin = uuidTestAdmin();
    $role = Role::query()->create([
        'name' => 'role-'.Str::lower(Str::random(8)),
        'display_name' => 'Rôle UUID',
        'level' => 0,
    ]);
    $permission = Permission::query()->create([
        'name' => 'permission.'.Str::lower(Str::random(8)),
        'display_name' => 'Permission UUID',
        'module' => 'test',
        'action' => 'view',
        'resource' => 'test',
    ]);

    $response = $this->actingAs($admin)
        ->putJson("/api/security/roles/{$role->uuid}/permissions", [
            'permissions' => [$permission->uuid],
        ]);

    $response->assertOk()
        ->assertJsonPath('role.uuid', $role->uuid);

    expect($role->fresh()->permissions()->pluck('permissions.uuid')->all())->toContain($permission->uuid);
});

it('accepte un UUID pour la route utilisateur et les rôles assignés', function (): void {
    $admin = uuidTestAdmin();
    $user = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
    $role = Role::query()->create([
        'name' => 'role-'.Str::lower(Str::random(8)),
        'display_name' => 'Rôle utilisateur UUID',
        'level' => 0,
    ]);

    $this->actingAs($admin)
        ->putJson("/api/security/users/{$user->uuid}/roles", [
            'roles' => [$role->uuid],
        ])
        ->assertOk()
        ->assertJsonPath('user.uuid', $user->uuid);

    expect($user->fresh()->roles()->pluck('roles.uuid')->all())->toContain($role->uuid);
});

it('met à jour un caissier par UUID avec des identifiants de caisses UUID', function (): void {
    $admin = uuidTestAdmin();
    $agence = uuidTestAgence('AG-UUID-1');
    $caisse = Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'Caisse UUID',
        'solde_initial' => 0,
        'solde_actuel' => 0,
        'statut' => 'active',
        'type' => 'principale',
    ]);
    $caissier = Caissier::query()->create([
        'nom' => 'DOE',
        'prenom' => 'Jane',
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'role' => 'caissier',
        'date_affectation' => now()->toDateString(),
    ]);

    $response = $this->actingAs($admin)->putJson("/caissiers/{$caissier->uuid}", [
        'nom' => 'DOE',
        'prenom' => 'Jane',
        'agence_uuid' => $agence->uuid,
        'statut' => 'actif',
        'role' => 'caissier',
        'date_affectation' => now()->toDateString(),
        'caisse_uuids' => [$caisse->uuid],
        'caisse_principale_uuid' => $caisse->uuid,
    ]);

    $response->assertOk()
        ->assertJsonPath('caissier.uuid', $caissier->uuid)
        ->assertJsonPath('caissier.caisse_uuids.0', $caisse->uuid)
        ->assertJsonPath('caissier.caisse_principale_uuid', $caisse->uuid);

    expect($caissier->fresh()->caisses()->pluck('caisses.uuid')->all())->toContain($caisse->uuid);
});

it('met à jour un magasinier par UUID avec une agence UUID', function (): void {
    $admin = uuidTestAdmin();
    $agence = uuidTestAgence('AG-UUID-2');
    $magasinier = Magasinier::query()->create([
        'nom' => 'DOE',
        'prenom' => 'John',
        'email' => 'magasinier-uuid@test.test',
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'role' => 'magasinier',
        'date_affectation' => now()->toDateString(),
    ]);

    $this->actingAs($admin)
        ->putJson("/magasiniers/{$magasinier->uuid}", [
            'nom' => 'DOE',
            'prenom' => 'John',
            'email' => $magasinier->email,
            'agence_uuid' => $agence->uuid,
            'statut' => 'actif',
            'role' => 'magasinier',
            'date_affectation' => now()->toDateString(),
        ])
        ->assertOk()
        ->assertJsonPath('magasinier.uuid', $magasinier->uuid);

    expect($magasinier->fresh()->agence_uuid)->toBe($agence->uuid);
});

it('crée un conditionnement avec un sous-conditionnement UUID', function (): void {
    $parent = Conditionnement::query()->create([
        'conditionnement' => 'Palette-24',
        'libelle' => 'Palette',
        'multiplicateur' => 24,
    ]);

    $this->postJson('/api/conditionnements', [
        'conditionnement' => 'Carton-12',
        'libelle' => 'Carton',
        'multiplicateur' => 12,
        'sous_conditionnement_uuid' => $parent->uuid,
    ])->assertCreated()
        ->assertJsonPath('data.sous_conditionnement_uuid', $parent->uuid);

    $child = Conditionnement::query()->where('conditionnement', 'Carton-12')->firstOrFail();
    expect($child->sous_conditionnement_uuid)->toBe($parent->uuid);
});

it('gère un taux de TVA par UUID même sans colonnes d’audit entières', function (): void {
    $admin = uuidTestAdmin();

    foreach (['created_by', 'updated_by'] as $column) {
        try {
            Schema::table('taux_tvas', function (Blueprint $table) use ($column): void {
                $table->dropForeign([$column]);
            });
        } catch (Throwable) {
            // La contrainte n'existe pas sur toutes les versions du schéma.
        }

        if (Schema::hasIndex('taux_tvas', [$column])) {
            Schema::table('taux_tvas', function (Blueprint $table) use ($column): void {
                $table->dropIndex([$column]);
            });
        }
    }

    Schema::table('taux_tvas', function (Blueprint $table): void {
        $table->dropColumn(['created_by', 'updated_by']);
    });
    TauxTva::flushUuidForeignKeyColumnCache();

    $this->actingAs($admin)
        ->postJson('/taux', [
            'code' => 'TV-UUID',
            'libelle' => 'TVA UUID',
            'taux_tva' => 19.25,
            'type_tva' => 'standard',
            'actif' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('created_by_uuid', $admin->uuid);

    $taux = TauxTva::query()->where('code', 'TV-UUID')->firstOrFail();

    expect(Schema::hasColumn('taux_tvas', 'created_by'))->toBeFalse();

    $this->actingAs($admin)
        ->putJson("/taux/{$taux->uuid}", [
            'code' => 'TV-UUID',
            'libelle' => 'TVA UUID modifiée',
            'taux_tva' => 19.25,
            'type_tva' => 'standard',
            'actif' => true,
        ])
        ->assertOk()
        ->assertJsonPath('updated_by_uuid', $admin->uuid);

    $client = Client::factory()->create([
        'taux_tva_uuid' => $taux->uuid,
    ]);

    $this->actingAs($admin)
        ->deleteJson("/taux/{$taux->uuid}")
        ->assertStatus(400)
        ->assertJsonPath('error', 'Impossible de supprimer ce taux de TVA car il est utilisé par 1 client(s)');

    $client->delete();

    $supprimable = TauxTva::query()->create([
        'code' => 'TV-SUP',
        'libelle' => 'TVA supprimable',
        'taux_tva' => 5,
        'type_tva' => 'reduit',
        'actif' => true,
    ]);

    $this->actingAs($admin)
        ->deleteJson("/taux/{$supprimable->uuid}")
        ->assertNoContent();

    expect(TauxTva::query()->whereKey($supprimable->id)->exists())->toBeFalse();
});

it('syncs pivot UUIDs that resemble scientific notation', function (): void {
    $admin = uuidTestAdmin();

    $role = Role::query()->create([
        'name' => 'role-pivot-'.Str::lower(Str::random(8)),
        'display_name' => 'Rôle pivot UUID',
        'level' => 0,
    ]);
    $role->uuid = '271e8694-1305-4720-8217-a4ea2cc01afe';
    $role->save();

    $permission = Permission::query()->create([
        'name' => 'permission-pivot-'.Str::lower(Str::random(8)),
        'display_name' => 'Permission pivot UUID',
        'module' => 'test',
        'action' => 'view',
        'resource' => 'pivot',
    ]);
    $permission->uuid = '13e8b6d5-7a4c-4f19-9c2e-6b0a1d5f4e33';
    $permission->save();

    $this->actingAs($admin)
        ->putJson("/api/security/roles/{$role->uuid}/permissions", [
            'permissions' => [$permission->uuid],
        ])
        ->assertOk()
        ->assertJsonPath('role.uuid', $role->uuid);

    $this->assertDatabaseHas('role_permissions', [
        'role_uuid' => $role->uuid,
        'permission_uuid' => $permission->uuid,
        'granted' => true,
    ]);
});
