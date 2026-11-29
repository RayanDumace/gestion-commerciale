<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\CategorieArticle;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\CompteBancaire;
use App\Models\Facture;
use App\Models\LigneFacture;
use App\Models\ModePaiement;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Sync\SyncContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

function tableauBordAdmin(): User
{
    return SyncContext::withoutRecording(fn (): User => User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

function tableauBordRestrictedUser(): User
{
    return SyncContext::withoutRecording(fn (): User => User::factory()->create([
        'authenticatable_type' => \App\Models\Caissier::class,
        'authenticatable_id' => 1,
    ]));
}

function tableauBordAgence(): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-DASH',
        'libelle' => 'Agence dashboard',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Dépôt principal',
        'tel_1' => '690000010',
        'responsable' => 'Responsable',
        'statut' => 'active',
    ]);
}

/**
 * @return array<string, string>
 */
function tableauBordSeedData(): array
{
    $agence = tableauBordAgence();

    $client = Client::query()->create([
        'code' => 'CL-DASH',
        'nom' => 'Client UUID',
        'type' => 'societe',
    ]);

    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-DASH',
        'libelle' => 'Catégorie UUID',
    ]);

    $article = Article::query()->create([
        'code' => 'ART-RUPTURE',
        'nom' => 'Article en rupture',
        'categorie_uuid' => $categorie->uuid,
        'unite' => 'pièce',
        'stock_actuel' => 0,
        'stock_min' => 10,
        'prix_achat' => 1000,
        'actif' => true,
    ]);

    Article::query()->create([
        'code' => 'ART-ALERTE',
        'nom' => 'Article en alerte',
        'categorie_uuid' => $categorie->uuid,
        'unite' => 'pièce',
        'stock_actuel' => 5,
        'stock_min' => 10,
        'prix_achat' => 1000,
        'actif' => true,
    ]);

    $commercial = Commercial::query()->create([
        'code' => 'COM-DASH',
        'nom' => 'Commercial',
        'prenom' => 'UUID',
        'statut' => 'actif',
    ]);

    $dateFacture = now()->startOfMonth()->addDay();

    $facture = Facture::query()->create([
        'code_facture' => 'FAC-UUID-1',
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'commercial_uuid' => $commercial->uuid,
        'acheteur' => $client->nom,
        'vendeur' => 'Vendeur',
        'acompte' => 0,
        'total_ttc' => 6000000,
        'date_facture' => $dateFacture,
        'date_echeance' => now()->addDay(),
        'statut' => 'validee',
    ]);

    $factureRetard = Facture::query()->create([
        'code_facture' => 'FAC-UUID-2',
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'commercial_uuid' => $commercial->uuid,
        'acheteur' => $client->nom,
        'vendeur' => 'Vendeur',
        'acompte' => 0,
        'total_ttc' => 4000000,
        'date_facture' => $dateFacture,
        'date_echeance' => now()->subDay(),
        'statut' => 'validee',
    ]);

    LigneFacture::query()->create([
        'facture_uuid' => $facture->uuid,
        'article_uuid' => $article->uuid,
        'nom' => 'Article en rupture',
        'unite' => 'pièce',
        'quantite' => 1,
        'prix_vente_ht' => 6000000,
        'total_ligne_ht' => 6000000,
        'total_ligne_ttc' => 6000000,
    ]);

    $modePaiement = ModePaiement::query()->create([
        'code' => 'ESP-DASH',
        'libelle' => 'Espèces',
    ]);

    Paiement::query()->create([
        'facture_uuid' => $facture->uuid,
        'mode_paiement_uuid' => $modePaiement->uuid,
        'montant' => 1000,
        'date_paiement' => now()->toDateString(),
        'type_paiement' => 'acompte',
    ]);

    $caisse = Caisse::query()->create([
        'agence_uuid' => $agence->uuid,
        'nom_caisse' => 'Caisse UUID',
        'statut' => 'active',
    ]);

    $caissier = Caissier::query()->create([
        'nom' => 'Caissier',
        'prenom' => 'Dashboard',
        'email' => 'caissier-dashboard@test.local',
        'telephone' => '690000011',
        'agence_uuid' => $agence->uuid,
        'statut' => 'actif',
        'date_affectation' => now()->toDateString(),
    ]);

    MouvementCaisse::query()->create([
        'caisse_uuid' => $caisse->uuid,
        'caissier_uuid' => $caissier->uuid,
        'type_mouvement' => 'entree',
        'montant' => 5000,
        'statut' => 'valide',
        'date_operation' => now(),
    ]);

    $banqueId = DB::table('banques')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'code' => 'BQ-DASH',
        'libelle' => 'Banque dashboard',
        'code_journal' => 'BQ',
        'compte' => 'COMPTE-DASH',
        'classe' => '5',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    CompteBancaire::query()->create([
        'banque_id' => $banqueId,
        'numero_compte' => 'CPT-DASH',
        'intitule' => 'Compte dashboard',
        'date_ouverture' => now()->toDateString(),
        'solde' => 15000,
        'statut' => 'actif',
    ]);

    return [
        'agence_uuid' => (string) $agence->uuid,
        'client_uuid' => (string) $client->uuid,
        'commercial_uuid' => (string) $commercial->uuid,
        'categorie_uuid' => (string) $categorie->uuid,
        'article_uuid' => (string) $article->uuid,
        'facture_uuid' => (string) $facture->uuid,
        'facture_retard_uuid' => (string) $factureRetard->uuid,
    ];
}

/**
 * Force the legacy integer foreign keys so the controller's fallback path is
 * exercised even though the migrated SQLite schema also has UUID columns.
 */
function tableauBordUseLegacyForeignKeys(): void
{
    $columns = [
        'factures' => ['agence_uuid', 'client_uuid', 'commercial_uuid'],
        'articles' => ['categorie_uuid'],
        'ligne_factures' => ['facture_uuid', 'article_uuid'],
        'paiements' => ['facture_uuid'],
        'caisses' => ['agence_uuid'],
        'mouvements_caisse' => ['caisse_uuid'],
    ];

    foreach ($columns as $table => $drop) {
        $existing = array_values(array_filter(
            $drop,
            fn (string $column): bool => Schema::hasColumn($table, $column),
        ));

        if ($existing === []) {
            continue;
        }

        foreach (DB::select('PRAGMA index_list('.$table.')') as $index) {
            $indexColumns = array_map(
                fn (object $column): string => (string) $column->name,
                DB::select('PRAGMA index_info('.$index->name.')'),
            );

            if (array_intersect($indexColumns, $existing) !== []) {
                DB::statement('DROP INDEX IF EXISTS '.$index->name);
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($existing): void {
            $blueprint->dropColumn($existing);
        });
    }
}

it('wires the Tableau de Bord menu to the UUID aware views', function (): void {
    $accueil = file_get_contents(base_path('resources/js/pages/Accueil.vue'));
    $permissions = file_get_contents(base_path('resources/js/utils/menuPermissions.js'));
    $alertView = file_get_contents(base_path('resources/js/components/viewsExSafe/TableauBordGeneral.vue'));
    $routes = file_get_contents(base_path('routes/api.php'));
    $controller = file_get_contents(base_path('app/Http/Controllers/DashboardController.php'));

    expect($accueil)
        ->toContain("\"Vue d'ensemble\": 'VueEnsemble'")
        ->toContain("'Indicateurs détaillés': 'IndicateursDetail'")
        ->toContain("'Alertes critiques': 'AlertesCritiques'")
        ->toContain('children: ["Vue d\'ensemble", \'Indicateurs détaillés\', \'Alertes critiques\']');

    expect($permissions)
        ->toContain("\"Vue d'ensemble\": ['view.vue_ensemble']")
        ->toContain("'Indicateurs détaillés': ['view.tableau_de_bord']")
        ->toContain("'Alertes critiques': ['view.tableau_de_bord']");

    expect($alertView)->toContain('alerte.data.article_uuid');
    expect($routes)->toContain('permission:view.tableau_de_bord|view.vue_ensemble');
    expect($controller)
        ->toContain('TIMESTAMPDIFF(DAY, factures.date_facture, paiements.created_at)')
        ->toContain('referenceKeyColumn');
});

it('renders the dashboard shell for an authorized user', function (): void {
    $this->actingAs(tableauBordAdmin())
        ->get('/accueil')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Accueil'));
});

it('protects dashboard endpoints with authentication and dashboard permissions', function (): void {
    foreach ([
        '/api/dashboard',
        '/api/dashboard/indicateurs-detailles',
        '/api/dashboard/alertes-critiques',
        '/api/dashboard/statistiques',
        '/api/dashboard/alerte/stock_rupture/1',
    ] as $uri) {
        $this->getJson($uri)->assertUnauthorized();
    }

    $this->actingAs(tableauBordRestrictedUser());
    foreach ([
        '/api/dashboard',
        '/api/dashboard/indicateurs-detailles',
        '/api/dashboard/alertes-critiques',
        '/api/dashboard/statistiques',
        '/api/dashboard/alerte/stock_rupture/1',
    ] as $uri) {
        $this->getJson($uri)->assertForbidden();
    }

    $permission = Permission::query()->firstOrCreate([
        'name' => 'view.vue_ensemble',
    ], [
        'display_name' => "Voir Vue d'ensemble",
        'module' => 'commercial',
        'action' => 'view',
        'resource' => 'vue_ensemble',
    ]);
    $role = Role::query()->firstOrCreate([
        'name' => 'dashboard_viewer_test',
    ], [
        'display_name' => 'Lecteur tableau de bord',
        'level' => 1,
    ]);

    DB::table('role_permissions')->updateOrInsert([
        'role_id' => $role->id,
        'permission_id' => $permission->id,
    ], [
        'role_uuid' => $role->uuid,
        'permission_uuid' => $permission->uuid,
        'granted' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $allowed = tableauBordRestrictedUser();
    $allowed->assignRole($role);

    $this->actingAs($allowed)->getJson('/api/dashboard')->assertOk();
});

it('aggregates Vue d ensemble and Indicateurs detailles through UUID columns', function (): void {
    $admin = tableauBordAdmin();
    $data = tableauBordSeedData();

    expect(Schema::hasColumn('factures', 'agence_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('factures', 'client_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('ligne_factures', 'article_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('mouvements_caisse', 'caisse_uuid'))->toBeTrue();

    $dashboard = $this->actingAs($admin)->getJson('/api/dashboard?periode=mois')->assertOk();

    expect((float) $dashboard->json('vue_ensemble.chiffre_affaires.montant'))->toBe(10000000.0)
        ->and((float) $dashboard->json('vue_ensemble.tresorerie.detail.caisse'))->toBe(5000.0)
        ->and((float) $dashboard->json('vue_ensemble.tresorerie.detail.banque'))->toBe(15000.0)
        ->and($dashboard->json('top_clients.0.nom'))->toBe('Client UUID')
        ->and((float) $dashboard->json('top_clients.0.total_ca'))->toBe(10000000.0);

    expect(collect($dashboard->json('alertes_urgentes'))->pluck('data.facture_uuid'))
        ->toContain($data['facture_uuid']);

    $indicateurs = $this->actingAs($admin)->getJson('/api/dashboard/indicateurs-detailles?periode=mois')->assertOk();

    expect((float) $indicateurs->json('kpis.commercial.ca'))->toBe(10000000.0)
        ->and($indicateurs->json('evolutionCategories.0.id'))->toBe($data['categorie_uuid'])
        ->and($indicateurs->json('evolutionCategories.0.nom'))->toBe('Catégorie UUID')
        ->and($indicateurs->json('performanceCommerciaux.0.id'))->toBe($data['commercial_uuid'])
        ->and((float) $indicateurs->json('kpis.financier.delaiPaiement'))->toBeGreaterThan(0);

    $alertes = $this->actingAs($admin)->getJson('/api/dashboard/alertes-critiques')->assertOk()->json('alertes');

    expect(collect($alertes)->first(fn (array $alerte): bool => str_starts_with($alerte['id'], 'stock_rupture_'))['data']['article_uuid'])->toBe($data['article_uuid'])
        ->and(collect($alertes)->first(fn (array $alerte): bool => str_starts_with($alerte['id'], 'facture_retard_'))['data']['facture_uuid'])->toBe($data['facture_retard_uuid'])
        ->and(collect($alertes)->first(fn (array $alerte): bool => str_starts_with($alerte['id'], 'creance_elevee_'))['data']['client_uuid'])->toBe($data['client_uuid']);
});

it('resolves alert details by UUID', function (): void {
    $admin = tableauBordAdmin();
    $data = tableauBordSeedData();

    $this->actingAs($admin)
        ->getJson('/api/dashboard/alerte/stock_rupture/'.$data['article_uuid'])
        ->assertOk()
        ->assertJsonPath('article.uuid', $data['article_uuid']);

    $this->actingAs($admin)
        ->getJson('/api/dashboard/alerte/facture_retard/'.$data['facture_uuid'])
        ->assertOk()
        ->assertJsonPath('facture.uuid', $data['facture_uuid'])
        ->assertJsonStructure(['facture', 'reste_a_payer']);

    $this->actingAs($admin)
        ->getJson('/api/dashboard/alerte/seuil_depasse/'.$data['client_uuid'])
        ->assertOk()
        ->assertJsonPath('client.uuid', $data['client_uuid']);
});

it('keeps aggregating dashboard data on legacy integer foreign keys', function (): void {
    $admin = tableauBordAdmin();
    tableauBordUseLegacyForeignKeys();

    $agence = tableauBordAgence();
    $client = Client::query()->create([
        'code' => 'CL-DASH-LEGACY',
        'nom' => 'Client legacy',
        'type' => 'societe',
    ]);

    Facture::query()->create([
        'code_facture' => 'FAC-LEGACY',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'acheteur' => $client->nom,
        'vendeur' => 'Vendeur',
        'statut' => 'validee',
        'total_ttc' => 1000,
        'acompte' => 0,
        'date_facture' => now(),
    ]);

    $dashboard = $this->actingAs($admin)->getJson('/api/dashboard?periode=mois')->assertOk();

    expect((float) $dashboard->json('vue_ensemble.chiffre_affaires.montant'))->toBe(1000.0)
        ->and($dashboard->json('top_clients.0.nom'))->toBe('Client legacy');
});
