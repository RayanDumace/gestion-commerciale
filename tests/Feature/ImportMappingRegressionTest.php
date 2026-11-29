<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password')->nullable();
        $table->string('remember_token')->nullable();
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->string('role')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name')->unique();
        $table->string('display_name');
        $table->timestamps();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('role_id');
        $table->timestamp('expires_at')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom')->nullable();
        $table->timestamps();
    });

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code_proforma')->nullable();
        $table->string('bon_commande_uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->string('commercial_uuid')->nullable();
        $table->string('vendeur_uuid')->nullable();
        $table->date('date_proforma')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code_bon_commande')->nullable();
        $table->string('proforma_uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->string('commercial_uuid')->nullable();
        $table->string('vendeur_uuid')->nullable();
        $table->date('date_bon_commande')->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code_facture')->nullable();
        $table->unsignedBigInteger('source_proforma_id')->nullable();
        $table->unsignedBigInteger('source_bon_commande_id')->nullable();
        $table->string('commercial_uuid')->nullable();
        $table->date('date_facture')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('numero_bordereau')->nullable();
        $table->string('bon_commande_uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->string('facture_normale_uuid')->nullable();
        $table->string('transporteur_uuid')->nullable();
        $table->date('date_bordereau')->nullable();
        $table->timestamps();
    });

    Schema::create('livraisons', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('bordereau_uuid')->nullable();
        $table->string('transporteur_uuid')->nullable();
        $table->timestamps();
    });

    Schema::enableForeignKeyConstraints();
});

function creerFactureImportMapping(string $code, array $attributs = []): object
{
    $id = DB::table('factures')->insertGetId(array_merge([
        'uuid' => (string) Str::uuid(),
        'code_facture' => $code,
        'date_facture' => '2026-11-27',
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));

    return DB::table('factures')->where('id', $id)->first();
}

function creerProformaImportMapping(string $code, array $attributs = []): object
{
    $id = DB::table('proformas')->insertGetId(array_merge([
        'uuid' => (string) Str::uuid(),
        'code_proforma' => $code,
        'date_proforma' => '2026-11-27',
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));

    return DB::table('proformas')->where('id', $id)->first();
}

function creerBonCommandeImportMapping(string $code, array $attributs = []): object
{
    $id = DB::table('bons_commande')->insertGetId(array_merge([
        'uuid' => (string) Str::uuid(),
        'code_bon_commande' => $code,
        'date_bon_commande' => '2026-11-27',
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));

    return DB::table('bons_commande')->where('id', $id)->first();
}

function appliquerBackfillImportMapping(): void
{
    $migration = require database_path('migrations/2026_11_27_200000_backfill_import_mapping_foreign_keys.php');
    $migration->up();
}

function appliquerBackfillImportMappingRound2(): void
{
    $migration = require database_path('migrations/2026_11_27_210000_backfill_import_mapping_foreign_keys_round2.php');
    $migration->up();
}

function appliquerBackfillImportMappingRound3(): void
{
    $migration = require database_path('migrations/2026_11_27_220000_backfill_import_mapping_foreign_keys_round3.php');
    $migration->up();
}

function utilisateurSuperAdminImportMapping(): User
{
    $user = User::withoutEvents(fn () => User::factory()->create());

    $roleId = DB::table('roles')->where('name', 'super_admin')->value('id');

    if ($roleId === null) {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'super_admin',
            'display_name' => 'Super administrateur',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    DB::table('user_roles')->insert([
        'user_id' => $user->id,
        'role_id' => $roleId,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $user;
}

it('reconnecte les documents par suffixe de code sans écraser les liens existants', function (): void {
    $suffixe = '0112260114080033';
    $facture = creerFactureImportMapping('FA'.$suffixe);
    $proforma = creerProformaImportMapping('PR'.$suffixe);
    $bon = creerBonCommandeImportMapping('BC'.$suffixe);

    $dejaLie = creerProformaImportMapping('PR9999999999999999', [
        'bon_commande_uuid' => 'lien-manuel',
    ]);
    creerBonCommandeImportMapping('BC9999999999999999');

    appliquerBackfillImportMapping();

    expect(DB::table('proformas')->where('id', $proforma->id)->value('facture_uuid'))->toBe($facture->uuid)
        ->and(DB::table('bons_commande')->where('id', $bon->id)->value('proforma_uuid'))->toBe($proforma->uuid)
        ->and(DB::table('bons_commande')->where('id', $bon->id)->value('facture_uuid'))->toBe($facture->uuid)
        ->and(DB::table('factures')->where('id', $facture->id)->value('source_proforma_id'))->toBe($proforma->id)
        ->and(DB::table('factures')->where('id', $facture->id)->value('source_bon_commande_id'))->toBe($bon->id)
        ->and(DB::table('proformas')->where('id', $dejaLie->id)->value('bon_commande_uuid'))->toBe('lien-manuel');
});

it('reprend le commercial du bon de commande puis de la proforma quand le lien est déterministe', function (): void {
    $suffixe = '0112260114080044';
    $factureAvecBon = creerFactureImportMapping('FA'.$suffixe);
    creerBonCommandeImportMapping('BC'.$suffixe, ['commercial_uuid' => 'commercial-bc']);
    creerProformaImportMapping('PR'.$suffixe, ['commercial_uuid' => 'commercial-pr']);

    $suffixeSansBon = '0112260114080055';
    $factureSansBon = creerFactureImportMapping('FA'.$suffixeSansBon);
    creerProformaImportMapping('PR'.$suffixeSansBon, ['commercial_uuid' => 'commercial-pr-seul']);

    $factureSansLien = creerFactureImportMapping('FA9999999999999888');

    appliquerBackfillImportMapping();

    expect(DB::table('factures')->where('id', $factureAvecBon->id)->value('commercial_uuid'))->toBe('commercial-bc')
        ->and(DB::table('factures')->where('id', $factureSansBon->id)->value('commercial_uuid'))->toBe('commercial-pr-seul')
        ->and(DB::table('factures')->where('id', $factureSansLien->id)->value('commercial_uuid'))->toBeNull();
});

it('ne corrige pas les champs ambigus ou qui ne sont pas de vrais mappings', function (): void {
    $suffixe = '0112260114080066';
    creerProformaImportMapping('PR'.$suffixe, ['vendeur_uuid' => null]);
    creerBonCommandeImportMapping('BC'.$suffixe, ['vendeur_uuid' => 'vendeur-bc']);

    $facture = creerFactureImportMapping('FA'.$suffixe);
    DB::table('bordereaux_livraison')->insert([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL'.$suffixe,
        'facture_normale_uuid' => $facture->uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    appliquerBackfillImportMapping();

    expect(DB::table('proformas')->where('code_proforma', 'PR'.$suffixe)->value('vendeur_uuid'))->toBeNull()
        ->and(DB::table('bordereaux_livraison')->where('numero_bordereau', 'BL'.$suffixe)->value('facture_uuid'))->toBeNull();
});

it('ne choisit pas arbitrairement entre plusieurs cibles pour un même suffixe', function (): void {
    $suffixe = '0112260114080077';
    creerFactureImportMapping('FA'.$suffixe);
    creerFactureImportMapping('FA'.$suffixe);
    $proforma = creerProformaImportMapping('PR'.$suffixe);

    appliquerBackfillImportMapping();

    expect(DB::table('proformas')->where('id', $proforma->id)->value('facture_uuid'))->toBeNull();
});

it('reconnecte les proformas via les ids legacy encore présents dans les factures', function (): void {
    $proforma = creerProformaImportMapping('PR0112260114080200');
    $facture = creerFactureImportMapping('FA0112260114080200', [
        'source_proforma_id' => $proforma->id,
    ]);

    $dejaLiee = creerProformaImportMapping('PR9999999999990200', [
        'facture_uuid' => 'mapping-manuel',
    ]);
    creerFactureImportMapping('FA9999999999990200', [
        'source_proforma_id' => $dejaLiee->id,
    ]);

    appliquerBackfillImportMappingRound2();

    expect(DB::table('proformas')->where('id', $proforma->id)->value('facture_uuid'))->toBe($facture->uuid)
        ->and(DB::table('proformas')->where('id', $dejaLiee->id)->value('facture_uuid'))->toBe('mapping-manuel');
});

it('reconnecte un bordereau au bon via le bon de commande déjà converti', function (): void {
    $bon = creerBonCommandeImportMapping('BC0112260114080211');
    $facture = creerFactureImportMapping('FA0112260114080211', [
        'source_bon_commande_id' => $bon->id,
    ]);

    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL0112260114080211-1234',
        'bon_commande_uuid' => $bon->uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $bonAmbigu = creerBonCommandeImportMapping('BC9999999999990211');
    creerFactureImportMapping('FA9999999999990211', ['source_bon_commande_id' => $bonAmbigu->id]);
    creerFactureImportMapping('FA9999999999990212', ['source_bon_commande_id' => $bonAmbigu->id]);
    $bordereauAmbiguId = DB::table('bordereaux_livraison')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL9999999999990211',
        'bon_commande_uuid' => $bonAmbigu->uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    appliquerBackfillImportMappingRound2();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereauId)->value('facture_normale_uuid'))->toBe($facture->uuid)
        ->and(DB::table('bordereaux_livraison')->where('id', $bordereauAmbiguId)->value('facture_normale_uuid'))->toBeNull();
});

it('reprend le transporteur des livraisons quand il est unique', function (): void {
    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL0112260114080222',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $bordereau = DB::table('bordereaux_livraison')->where('id', $bordereauId)->first();

    DB::table('livraisons')->insert([
        'uuid' => (string) Str::uuid(),
        'bordereau_uuid' => $bordereau->uuid,
        'transporteur_uuid' => 'transporteur-unique',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $bordereauAmbiguId = DB::table('bordereaux_livraison')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL9999999999990222',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $bordereauAmbigu = DB::table('bordereaux_livraison')->where('id', $bordereauAmbiguId)->first();

    foreach (['transporteur-a', 'transporteur-b'] as $transporteur) {
        DB::table('livraisons')->insert([
            'uuid' => (string) Str::uuid(),
            'bordereau_uuid' => $bordereauAmbigu->uuid,
            'transporteur_uuid' => $transporteur,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    appliquerBackfillImportMappingRound2();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereauId)->value('transporteur_uuid'))->toBe('transporteur-unique')
        ->and(DB::table('bordereaux_livraison')->where('id', $bordereauAmbiguId)->value('transporteur_uuid'))->toBeNull();
});

it('reconnecte le bon de commande à la proforma via la facture déjà liée', function (): void {
    $proforma = creerProformaImportMapping('PR0112260114080300');
    $facture = creerFactureImportMapping('FA0112260114080300', [
        'source_proforma_id' => $proforma->id,
    ]);
    $bon = creerBonCommandeImportMapping('BC0112260114080300', [
        'facture_uuid' => $facture->uuid,
    ]);

    $bonDejaLie = creerBonCommandeImportMapping('BC9999999999990300', [
        'proforma_uuid' => 'mapping-manuel',
    ]);
    $factureDejaLiee = creerFactureImportMapping('FA9999999999990300', [
        'source_proforma_id' => creerProformaImportMapping('PR9999999999990300')->id,
    ]);
    DB::table('bons_commande')
        ->where('id', $bonDejaLie->id)
        ->update(['facture_uuid' => $factureDejaLiee->uuid]);

    appliquerBackfillImportMappingRound3();

    expect(DB::table('bons_commande')->where('id', $bon->id)->value('proforma_uuid'))->toBe($proforma->uuid)
        ->and(DB::table('bons_commande')->where('id', $bonDejaLie->id)->value('proforma_uuid'))->toBe('mapping-manuel');
});

it('propage les liens proforma facture et bon de commande sans invention', function (): void {
    $facture = creerFactureImportMapping('FA0112260114080311');
    $bon = creerBonCommandeImportMapping('BC0112260114080311', [
        'facture_uuid' => $facture->uuid,
    ]);
    DB::table('factures')
        ->where('id', $facture->id)
        ->update(['source_bon_commande_id' => $bon->id]);

    $proformaViaBon = creerProformaImportMapping('PR0112260114080311', [
        'bon_commande_uuid' => $bon->uuid,
    ]);
    $proformaViaFacture = creerProformaImportMapping('PR0112260114080312', [
        'facture_uuid' => $facture->uuid,
    ]);

    appliquerBackfillImportMappingRound3();

    expect(DB::table('proformas')->where('id', $proformaViaBon->id)->value('facture_uuid'))->toBe($facture->uuid)
        ->and(DB::table('proformas')->where('id', $proformaViaFacture->id)->value('bon_commande_uuid'))->toBe($bon->uuid);
});

it('reprend le commercial de la proforma quand le lien est unique', function (): void {
    $facture = creerFactureImportMapping('FA0112260114080322');
    creerProformaImportMapping('PR0112260114080322', [
        'facture_uuid' => $facture->uuid,
        'commercial_uuid' => 'commercial-unique',
    ]);

    $factureAmbigue = creerFactureImportMapping('FA9999999999990322');
    creerProformaImportMapping('PR9999999999990322', [
        'facture_uuid' => $factureAmbigue->uuid,
        'commercial_uuid' => 'commercial-a',
    ]);
    creerProformaImportMapping('PR9999999999990323', [
        'facture_uuid' => $factureAmbigue->uuid,
        'commercial_uuid' => 'commercial-b',
    ]);

    appliquerBackfillImportMappingRound3();

    expect(DB::table('factures')->where('id', $facture->id)->value('commercial_uuid'))->toBe('commercial-unique')
        ->and(DB::table('factures')->where('id', $factureAmbigue->id)->value('commercial_uuid'))->toBeNull();
});

it('affiche le vrai total des enregistrements non mappés et masque les faux positifs', function (): void {
    for ($index = 1; $index <= 101; $index++) {
        creerProformaImportMapping(sprintf('PR%016d', $index));
    }

    $facture = creerFactureImportMapping('FA0112260114080077');
    DB::table('bordereaux_livraison')->insert([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL0112260114080077',
        'facture_normale_uuid' => $facture->uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $reponse = $this->actingAs(utilisateurSuperAdminImportMapping())
        ->getJson('/api/import-mapping/unmapped')
        ->assertSuccessful();

    $tables = collect($reponse->json('tables'))->keyBy('table');
    $proformas = $tables->get('proformas');
    $champsProforma = collect($proformas['fields'])->keyBy('field');
    $bordereaux = $tables->get('bordereaux_livraison');

    expect($champsProforma->get('facture_uuid')['count'])->toBe(101)
        ->and($champsProforma->get('facture_uuid')['records'])->toHaveCount(100)
        ->and($champsProforma->has('vendeur_uuid'))->toBeFalse()
        ->and(collect($bordereaux['fields'])->keyBy('field')->has('facture_uuid'))->toBeFalse();
});

it('applique un mapping manuel vers une colonne uuid', function (): void {
    $facture = creerFactureImportMapping('FA0112260114080088');
    $proforma = creerProformaImportMapping('PR0112260114080088');

    $this->actingAs(utilisateurSuperAdminImportMapping())
        ->postJson('/api/import-mapping/update', [
            'table' => 'proformas',
            'field' => 'facture_uuid',
            'record_uuid' => $proforma->uuid,
            'target_uuid' => $facture->uuid,
        ])
        ->assertSuccessful();

    expect(DB::table('proformas')->where('id', $proforma->id)->value('facture_uuid'))->toBe($facture->uuid);
});

it('applique un mapping manuel vers une colonne id legacy', function (): void {
    $proforma = creerProformaImportMapping('PR0112260114080099');
    $facture = creerFactureImportMapping('FA0112260114080099');

    $this->actingAs(utilisateurSuperAdminImportMapping())
        ->postJson('/api/import-mapping/update', [
            'table' => 'factures',
            'field' => 'source_proforma_id',
            'record_uuid' => $facture->uuid,
            'target_uuid' => $proforma->uuid,
        ])
        ->assertSuccessful();

    expect(DB::table('factures')->where('id', $facture->id)->value('source_proforma_id'))->toBe($proforma->id);
});

it('applique plusieurs mappings en lot et signale les cibles introuvables', function (): void {
    $facture = creerFactureImportMapping('FA0112260114080100');
    $proforma = creerProformaImportMapping('PR0112260114080100');
    $factureSource = creerFactureImportMapping('FA0112260114080111');

    $reponse = $this->actingAs(utilisateurSuperAdminImportMapping())
        ->postJson('/api/import-mapping/update-bulk', [
            'mappings' => [
                [
                    'table' => 'proformas',
                    'field' => 'facture_uuid',
                    'record_uuid' => $proforma->uuid,
                    'target_uuid' => $facture->uuid,
                ],
                [
                    'table' => 'factures',
                    'field' => 'source_proforma_id',
                    'record_uuid' => $factureSource->uuid,
                    'target_uuid' => $proforma->uuid,
                ],
                [
                    'table' => 'proformas',
                    'field' => 'bon_commande_uuid',
                    'record_uuid' => (string) Str::uuid(),
                    'target_uuid' => (string) Str::uuid(),
                ],
            ],
        ])
        ->assertSuccessful();

    expect($reponse->json('updated'))->toBe(2)
        ->and($reponse->json('errors'))->toHaveCount(1)
        ->and(DB::table('proformas')->where('id', $proforma->id)->value('facture_uuid'))->toBe($facture->uuid)
        ->and(DB::table('factures')->where('id', $factureSource->id)->value('source_proforma_id'))->toBe($proforma->id);
});

it('refuse les champs qui ne sont pas configurés comme mappings', function (): void {
    $proforma = creerProformaImportMapping('PR0112260114080122');
    $facture = creerFactureImportMapping('FA0112260114080122');

    DB::table('bordereaux_livraison')->insert([
        'uuid' => (string) Str::uuid(),
        'numero_bordereau' => 'BL0112260114080122',
        'facture_normale_uuid' => $facture->uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $utilisateur = utilisateurSuperAdminImportMapping();

    $this->actingAs($utilisateur)
        ->postJson('/api/import-mapping/update', [
            'table' => 'proformas',
            'field' => 'vendeur_uuid',
            'record_uuid' => $proforma->uuid,
            'target_uuid' => $facture->uuid,
        ])
        ->assertStatus(400);

    $this->actingAs($utilisateur)
        ->postJson('/api/import-mapping/update', [
            'table' => 'bordereaux_livraison',
            'field' => 'facture_uuid',
            'record_uuid' => DB::table('bordereaux_livraison')->where('numero_bordereau', 'BL0112260114080122')->value('uuid'),
            'target_uuid' => $facture->uuid,
        ])
        ->assertStatus(400);
});

it('refuse une cible inexistante et ne réécrit pas un mapping déjà posé', function (): void {
    $facture = creerFactureImportMapping('FA0112260114080133', ['commercial_uuid' => 'commercial-source']);
    $proforma = creerProformaImportMapping('PR0112260114080133', [
        'facture_uuid' => 'mapping-existant',
    ]);

    $utilisateur = utilisateurSuperAdminImportMapping();

    $this->actingAs($utilisateur)
        ->postJson('/api/import-mapping/update', [
            'table' => 'proformas',
            'field' => 'facture_uuid',
            'record_uuid' => $proforma->uuid,
            'target_uuid' => (string) Str::uuid(),
        ])
        ->assertNotFound();

    expect(DB::table('proformas')->where('id', $proforma->id)->value('facture_uuid'))->toBe('mapping-existant');

    $this->actingAs($utilisateur)
        ->postJson('/api/import-mapping/update', [
            'table' => 'proformas',
            'field' => 'facture_uuid',
            'record_uuid' => $proforma->uuid,
            'target_uuid' => $facture->uuid,
        ])
        ->assertNotFound();
});
