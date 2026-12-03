<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Sync\SyncContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function utilitairesSuperAdmin(): User
{
    return SyncContext::withoutRecording(fn (): User => User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

function utilitairesRestrictedUser(): User
{
    return SyncContext::withoutRecording(fn (): User => User::factory()->create([
        'authenticatable_type' => \App\Models\Caissier::class,
        'authenticatable_id' => 1,
    ]));
}

function utilitairesUseUuidOnlyArticlesTable(): void
{
    Schema::withoutForeignKeyConstraints(function (): void {
        Schema::dropIfExists('articles');

        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('code')->unique();
            $table->string('nom');
            $table->string('unite')->nullable();
            $table->uuid('categorie_uuid')->nullable();
            $table->timestamps();
        });
    });
}

function utilitairesUseUuidOnlyActivityLogsTable(): void
{
    Schema::withoutForeignKeyConstraints(function (): void {
        Schema::dropIfExists('activity_logs');

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('code')->nullable();
            $table->uuid('user_uuid')->nullable();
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
            $table->timestamp('performed_at')->useCurrent();
            $table->timestamps();
        });
    });

    ActivityLog::flushUuidForeignKeyColumnCache();
}

function utilitairesCategory(string $code): array
{
    $uuid = (string) Str::uuid();

    DB::table('categorie_articles')->insert([
        'uuid' => $uuid,
        'code' => $code,
        'libelle' => 'Catégorie '.$code,
        'conditionnement' => 'pièce',
        'compte_comptable' => '700000',
        'actif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return [
        'id' => DB::table('categorie_articles')->where('uuid', $uuid)->value('id'),
        'uuid' => $uuid,
    ];
}

function utilitairesArticle(string $code, ?string $categoryUuid = null): string
{
    $uuid = (string) Str::uuid();

    DB::table('articles')->insert([
        'uuid' => $uuid,
        'code' => $code,
        'nom' => 'Article '.$code,
        'unite' => 'pièce',
        'categorie_uuid' => $categoryUuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $uuid;
}

it('wires the utilitaires menu to the UUID aware pages', function () {
    $accueil = file_get_contents(base_path('resources/js/pages/Accueil.vue'));
    $permissions = file_get_contents(base_path('resources/js/utils/menuPermissions.js'));

    expect($accueil)
        ->toContain("Sauvegarde: 'Sauvegarde'")
        ->toContain("Restauration: 'Restauration'")
        ->toContain("'Logs système': 'LogsActivite'")
        ->toContain("'Correction mappings': 'ImportMapping'")
        ->toContain("children: ['Import', 'Export', 'Correction mappings', 'Sauvegarde', 'Restauration', 'Logs système']")
        ->not->toContain("'Mapping champs':");

    expect($permissions)
        ->toContain("Sauvegarde: ['view.export']")
        ->toContain("Restauration: ['view.import']")
        ->toContain("'Logs système': ['view.gestion_acces']");
});

it('renders the utilitaires Inertia pages for an authorized user', function () {
    $admin = utilitairesSuperAdmin();

    foreach ([
        '/sauvegarde' => 'Sauvegarde',
        '/restauration' => 'Restauration',
        '/logs-activite' => 'LogsActivite',
        '/import-mapping' => 'ImportMapping',
    ] as $uri => $component) {
        $this->actingAs($admin)
            ->get($uri)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component($component));
    }
});

it('updates a mapping when the record and target identifiers are UUIDs', function () {
    $admin = utilitairesSuperAdmin();
    utilitairesUseUuidOnlyArticlesTable();

    $category = utilitairesCategory('CAT-MAP');
    $articleUuid = utilitairesArticle('ART-MAP');

    expect(Schema::hasColumn('articles', 'categorie_id'))->toBeFalse();
    expect(Schema::hasColumn('articles', 'categorie_uuid'))->toBeTrue();

    $this->actingAs($admin)->postJson('/api/import-mapping/update', [
        'table' => 'articles',
        'field' => 'categorie_uuid',
        'record_uuid' => $articleUuid,
        'target_uuid' => $category['uuid'],
    ])->assertOk()->assertJsonPath('success', true);

    $this->assertDatabaseHas('articles', [
        'uuid' => $articleUuid,
        'categorie_uuid' => $category['uuid'],
    ]);
});

it('exposes UUID identifiers in the mapping helpers', function () {
    $admin = utilitairesSuperAdmin();
    utilitairesUseUuidOnlyArticlesTable();

    $category = utilitairesCategory('CAT-TARGET');
    $articleUuid = utilitairesArticle('ART-UNMAPPED');

    $unmapped = $this->actingAs($admin)->getJson('/api/import-mapping/unmapped')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->json('tables');

    expect($unmapped)->not->toBeEmpty();
    $articleField = collect($unmapped)
        ->firstWhere('table', 'articles')['fields'][0] ?? null;

    expect($articleField)->not->toBeNull();
    expect($articleField['field'])->toBe('categorie_uuid');
    expect(collect($articleField['records'])->pluck('uuid'))->toContain($articleUuid);

    $targets = $this->actingAs($admin)->getJson('/api/import-mapping/targets?target_table=categorie_articles')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->json('records');

    expect(collect($targets)->pluck('uuid'))->toContain($category['uuid']);
});

it('stores and filters activity logs with user_uuid', function () {
    $admin = utilitairesSuperAdmin();
    $other = utilitairesSuperAdmin();
    utilitairesUseUuidOnlyActivityLogsTable();

    expect(Schema::hasColumn('activity_logs', 'user_id'))->toBeFalse();
    expect(Schema::hasColumn('activity_logs', 'user_uuid'))->toBeTrue();

    $log = SyncContext::withoutRecording(
        fn (): ActivityLog => ActivityLog::log('created', $other),
    );

    SyncContext::withoutRecording(
        fn (): ActivityLog => ActivityLog::log('updated', $admin),
    );

    expect($log->user_uuid)->toBe($other->uuid);
    expect($log->user->uuid)->toBe($other->uuid);

    $this->actingAs($admin)
        ->getJson('/api/security/activity-logs?user_uuid='.$other->uuid)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.action', 'created');
});

it('downloads and restores a backup containing UUID rows', function () {
    $admin = utilitairesSuperAdmin();
    $roleUuid = (string) Str::uuid();

    DB::table('roles')->insert([
        'uuid' => $roleUuid,
        'name' => 'backup_role',
        'display_name' => 'Rôle sauvegardé',
        'level' => 1,
        'is_system' => false,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $download = $this->actingAs($admin)
        ->get('/api/utilitaires/sauvegarde/telecharger?tables[]=roles')
        ->assertOk();

    $content = $download->streamedContent();

    expect($content)->toContain('k2n-database-backup')->toContain($roleUuid);

    DB::table('roles')->where('uuid', $roleUuid)->delete();

    $this->postJson('/api/utilitaires/restauration', [
        'file' => UploadedFile::fake()->createWithContent('backup.json', $content),
        'only_tables' => ['roles'],
        'skip_existing' => true,
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('imported', 1);

    $this->assertDatabaseHas('roles', [
        'uuid' => $roleUuid,
        'name' => 'backup_role',
    ]);
});

it('rejects utilitaires API access for users without permissions', function () {
    $user = utilitairesRestrictedUser();

    $this->actingAs($user);

    $this->getJson('/api/utilitaires/sauvegarde')->assertForbidden();
    $this->getJson('/api/utilitaires/sauvegarde/telecharger')->assertForbidden();
    $this->postJson('/api/utilitaires/restauration', [])->assertForbidden();
    $this->getJson('/api/import-mapping/unmapped')->assertForbidden();
    $this->getJson('/api/security/activity-logs')->assertForbidden();
});

it('lists mapping identifiers without relying on missing legacy columns', function () {
    $admin = utilitairesSuperAdmin();

    expect(Schema::hasColumn('users', 'username'))->toBeFalse();

    $response = $this->actingAs($admin)->getJson('/api/import/mapping/users')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('table', 'users');

    expect($response->json('data'))->not->toBeEmpty();
    expect($response->json('data.0.uuid'))->not->toBeNull();
});

it('imports roles with a UUID parent into a UUID only schema', function () {
    $admin = utilitairesSuperAdmin();
    $parentUuid = (string) Str::uuid();

    DB::table('roles')->insert([
        'uuid' => $parentUuid,
        'name' => 'parent_role',
        'display_name' => 'Rôle parent',
        'level' => 2,
        'is_system' => false,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $csv = "name,display_name,parent_uuid\nchild_role,\"Rôle enfant\",{$parentUuid}\n";

    $response = $this->actingAs($admin)->postJson('/api/import', [
        'file' => UploadedFile::fake()->createWithContent('roles.csv', $csv),
        'type' => 'roles',
        'mode' => 'add',
        'mapping' => [
            'name' => 'name',
            'display_name' => 'display_name',
            'parent_uuid' => 'parent_uuid',
        ],
    ])->assertOk();

    expect($response->json('success'))->toBeTrue()
        ->and($response->json('imported'))->toBe(1)
        ->and($response->json('errors'))->toBe(0);

    $this->assertDatabaseHas('roles', [
        'name' => 'child_role',
        'parent_uuid' => $parentUuid,
    ]);
});

it('downloads a CSV backup as a zip archive', function () {
    $admin = utilitairesSuperAdmin();
    $roleUuid = (string) Str::uuid();

    DB::table('roles')->insert([
        'uuid' => $roleUuid,
        'name' => 'csv_backup_role',
        'display_name' => 'Rôle CSV',
        'level' => 1,
        'is_system' => false,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $download = $this->actingAs($admin)
        ->get('/api/utilitaires/sauvegarde/telecharger?tables[]=roles&format=csv')
        ->assertOk();

    expect($download->headers->get('content-type'))->toContain('zip');
    expect($download->headers->get('content-disposition'))->toContain('.zip');

    $content = $download->streamedContent();
    $archivePath = tempnam(sys_get_temp_dir(), 'backup_test_');
    file_put_contents($archivePath, $content);

    $zip = new ZipArchive;
    expect($zip->open($archivePath))->toBeTrue();

    $names = [];
    for ($index = 0; $index < $zip->numFiles; $index++) {
        $names[] = $zip->getNameIndex($index);
    }

    $zip->close();
    @unlink($archivePath);

    expect(collect($names)->contains(fn (string $name): bool => str_ends_with($name, '.csv')))->toBeTrue();
    expect($names)->toContain('metadata.json');
});

it('restores a backup from a ZIP archive', function () {
    $admin = utilitairesSuperAdmin();
    $roleUuid = (string) Str::uuid();

    DB::table('roles')->insert([
        'uuid' => $roleUuid,
        'name' => 'zip_restore_role',
        'display_name' => 'Rôle ZIP',
        'level' => 1,
        'is_system' => false,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $backup = app(\App\Services\DatabaseBackupRestoreService::class)->createBackup(['roles']);

    $archivePath = tempnam(sys_get_temp_dir(), 'restore_zip_');
    $zip = new ZipArchive;
    $zip->open($archivePath, ZipArchive::OVERWRITE);
    $zip->addFromString('backup.json', $backup['content']);
    $zip->close();

    $zipContent = file_get_contents($archivePath);
    @unlink($archivePath);

    DB::table('roles')->where('uuid', $roleUuid)->delete();

    $response = $this->actingAs($admin)->postJson('/api/utilitaires/restauration', [
        'file' => UploadedFile::fake()->createWithContent('backup.zip', $zipContent),
        'only_tables' => ['roles'],
        'skip_existing' => true,
    ]);

    $response->assertOk()->assertJsonPath('success', true);

    $this->assertDatabaseHas('roles', [
        'uuid' => $roleUuid,
        'name' => 'zip_restore_role',
    ]);
});

it('skips rows with colliding ids during restore when skip_existing is enabled', function () {
    $admin = utilitairesSuperAdmin();

    DB::table('roles')->insert([
        'uuid' => (string) Str::uuid(),
        'name' => 'existing_role',
        'display_name' => 'Existant',
        'level' => 1,
        'is_system' => false,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $existingId = (int) DB::table('roles')->where('name', 'existing_role')->value('id');

    $payload = json_encode([
        'metadata' => [
            'format' => 'k2n-database-backup',
            'version' => 1,
            'created_at' => now()->toIso8601String(),
        ],
        'tables' => [
            'roles' => [
                [
                    'id' => $existingId,
                    'uuid' => (string) Str::uuid(),
                    'name' => 'imported_role',
                    'display_name' => 'Importé',
                    'level' => 1,
                    'is_system' => false,
                    'is_active' => true,
                    'created_at' => now()->toDateTimeString(),
                    'updated_at' => now()->toDateTimeString(),
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    $response = $this->actingAs($admin)->postJson('/api/utilitaires/restauration', [
        'file' => UploadedFile::fake()->createWithContent('backup.json', $payload),
        'only_tables' => ['roles'],
        'skip_existing' => true,
    ]);

    $response->assertOk()->assertJsonPath('success', true);
    expect($response->json('skipped'))->toBeGreaterThanOrEqual(1);
    $this->assertDatabaseMissing('roles', ['name' => 'imported_role']);
});
