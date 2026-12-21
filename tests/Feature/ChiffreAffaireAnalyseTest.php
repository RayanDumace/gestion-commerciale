<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

function creerSchemaChiffreAffaireAnalyse(): void
{
    $tables = [
        'parametre_societes', 'ligne_factures', 'ligne_facture_vente_directs',
        'avoirs', 'paiements', 'suivi_creances', 'factures', 'facture_vente_directs',
        'articles', 'categorie_articles', 'commerciaux', 'clients', 'vendeurs',
        'agences', 'user_roles', 'roles', 'users',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->string('nom')->nullable();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('identifiant')->nullable();
        $table->string('libelle');
        $table->string('type_agence')->default('agence');
        $table->string('statut')->default('active');
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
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
        $table->integer('level')->default(0);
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
        $table->text('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->timestamps();
    });

    Schema::create('vendeurs', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->timestamps();
    });

    Schema::create('categorie_articles', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->unique();
        $table->string('libelle')->nullable();
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->unique();
        $table->string('nom');
        $table->unsignedBigInteger('categorie_id')->nullable();
        $table->timestamps();
    });

    $colonnesFacture = function (Blueprint $table): void {
        $table->id();
        $table->string('code_facture')->nullable();
        $table->date('date_facture')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->unsignedBigInteger('vendeur_id')->nullable();
        $table->string('vendeur')->nullable();
        $table->string('mode_paiement')->nullable();
        $table->string('statut')->nullable();
        $table->decimal('montant_ht', 14, 2)->default(0);
        $table->decimal('total_ht', 14, 2)->default(0);
        $table->decimal('montant_tva', 14, 2)->default(0);
        $table->decimal('montant_precompte', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->decimal('total_ttc', 14, 2)->default(0);
        $table->decimal('acompte', 14, 2)->default(0);
        $table->timestamps();
    };

    Schema::create('facture_vente_directs', $colonnesFacture);
    Schema::create('factures', $colonnesFacture);

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('suivi_creance_id')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
        $table->date('date_paiement')->nullable();
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_reference')->nullable();
        $table->string('facture_type')->nullable();
        $table->string('statut')->nullable();
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('ligne_facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_vente_direct_id');
        $table->unsignedBigInteger('article_id')->nullable();
        $table->string('nom')->nullable();
        $table->decimal('quantite', 12, 2)->default(0);
        $table->decimal('prix_vente_ht', 14, 2)->default(0);
        $table->decimal('tva', 8, 2)->default(0);
        $table->decimal('total_ligne_ht', 14, 2)->default(0);
        $table->decimal('total_ligne_ttc', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('ligne_factures', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_id');
        $table->unsignedBigInteger('article_id')->nullable();
        $table->string('nom')->nullable();
        $table->decimal('quantite', 12, 2)->default(0);
        $table->decimal('prix_vente_ht', 14, 2)->default(0);
        $table->decimal('taux_tva', 8, 2)->default(0);
        $table->decimal('total_ligne_ht', 14, 2)->default(0);
        $table->decimal('total_ligne_ttc', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('suivi_creances', function (Blueprint $table): void {
        $table->id();
        $table->string('reference')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->decimal('montant_initial', 15, 2)->default(0);
        $table->decimal('acompte_initial', 15, 2)->default(0);
        $table->decimal('montant_restant', 15, 2)->default(0);
        $table->decimal('pourcentage_paye', 5, 2)->default(0);
        $table->string('statut_suivi')->nullable();
        $table->timestamps();
    });
}

function peuplerDonneesChiffreAffaireAnalyse(): void
{
    DB::table('parametre_societes')->insert([
        'nom' => 'Société Test',
        'afficher_agences_construction' => false,
    ]);

    DB::table('agences')->insert([
        ['id' => 1, 'identifiant' => 'AGC-1', 'libelle' => 'Agence Centre', 'statut' => 'active'],
        ['id' => 2, 'identifiant' => 'AGC-2', 'libelle' => 'Agence Sud', 'statut' => 'active'],
        ['id' => 3, 'identifiant' => 'AGC-3', 'libelle' => 'Agence Construction', 'statut' => 'en_construction'],
    ]);

    DB::table('clients')->insert([
        ['id' => 1, 'nom' => 'Client Alpha'],
        ['id' => 2, 'nom' => 'Client Beta'],
    ]);

    DB::table('commerciaux')->insert([
        ['id' => 1, 'nom' => 'Dupont', 'prenom' => 'Jean'],
        ['id' => 2, 'nom' => 'Martin', 'prenom' => 'Marie'],
    ]);

    DB::table('vendeurs')->insert([
        ['id' => 1, 'nom' => 'Durand', 'prenom' => 'Paul', 'agence_id' => 1],
        ['id' => 2, 'nom' => 'Leroy', 'prenom' => 'Julie', 'agence_id' => 2],
    ]);

    DB::table('categorie_articles')->insert([
        ['id' => 1, 'code' => 'CAT-1', 'libelle' => 'Boissons'],
        ['id' => 2, 'code' => 'CAT-2', 'libelle' => 'Autres'],
    ]);

    DB::table('articles')->insert([
        ['id' => 1, 'code' => 'ART-1', 'nom' => 'Produit A', 'categorie_id' => 1],
        ['id' => 2, 'code' => 'ART-2', 'nom' => 'Produit B', 'categorie_id' => 2],
    ]);

    DB::table('facture_vente_directs')->insert([
        [
            'id' => 1, 'code_facture' => 'FD-001', 'date_facture' => '2026-06-15',
            'client_id' => 1, 'agence_id' => 1, 'commercial_id' => 1, 'vendeur_id' => 1,
            'vendeur' => 'Paul Durand', 'mode_paiement' => 'espece', 'statut' => 'validee',
            'montant_ht' => 1000, 'montant_tva' => 200, 'montant_ttc' => 1200, 'acompte' => 0,
        ],
        [
            'id' => 2, 'code_facture' => 'FD-002', 'date_facture' => '2026-06-20',
            'client_id' => 2, 'agence_id' => 1, 'commercial_id' => 2, 'vendeur_id' => 2,
            'vendeur' => 'Julie Leroy', 'mode_paiement' => 'virement', 'statut' => 'validee',
            'montant_ht' => 2000, 'montant_tva' => 400, 'montant_ttc' => 2400, 'acompte' => 400,
        ],
        [
            'id' => 3, 'code_facture' => 'FD-003', 'date_facture' => '2026-06-25',
            'client_id' => 1, 'agence_id' => 2, 'commercial_id' => 1, 'vendeur_id' => 2,
            'vendeur' => 'Julie Leroy', 'mode_paiement' => 'espece', 'statut' => 'brouillon',
            'montant_ht' => 5000, 'montant_tva' => 1000, 'montant_ttc' => 6000, 'acompte' => 0,
        ],
        [
            'id' => 4, 'code_facture' => 'FD-004', 'date_facture' => '2026-05-10',
            'client_id' => 1, 'agence_id' => 1, 'commercial_id' => 1, 'vendeur_id' => 1,
            'vendeur' => 'Paul Durand', 'mode_paiement' => 'espece', 'statut' => 'validee',
            'montant_ht' => 500, 'montant_tva' => 100, 'montant_ttc' => 600, 'acompte' => 0,
        ],
        [
            'id' => 5, 'code_facture' => 'FD-005', 'date_facture' => '2026-06-18',
            'client_id' => 2, 'agence_id' => 2, 'commercial_id' => 2, 'vendeur_id' => 2,
            'vendeur' => 'Julie Leroy', 'mode_paiement' => 'cheque', 'statut' => 'validee',
            'montant_ht' => 100, 'montant_tva' => 20, 'montant_ttc' => 120, 'acompte' => 0,
        ],
        [
            'id' => 6, 'code_facture' => 'FD-006', 'date_facture' => '2026-06-19',
            'client_id' => 1, 'agence_id' => 3, 'commercial_id' => 1, 'vendeur_id' => 1,
            'vendeur' => 'Paul Durand', 'mode_paiement' => 'espece', 'statut' => 'validee',
            'montant_ht' => 9000, 'montant_tva' => 1800, 'montant_ttc' => 10800, 'acompte' => 0,
        ],
    ]);

    DB::table('factures')->insert([
        [
            'id' => 1, 'code_facture' => 'FC-001', 'date_facture' => '2026-06-22',
            'client_id' => 1, 'agence_id' => 1, 'commercial_id' => 1, 'vendeur_id' => 1,
            'vendeur' => 'Paul Durand', 'mode_paiement' => 'espece', 'statut' => 'validee',
            'montant_ht' => 3000, 'montant_tva' => 600, 'montant_ttc' => 3600,
        ],
    ]);

    DB::table('paiements')->insert([
        ['facture_vente_direct_id' => 1, 'facture_id' => null, 'suivi_creance_id' => null, 'montant' => 500, 'date_paiement' => '2026-06-10'],
        ['facture_vente_direct_id' => 1, 'facture_id' => null, 'suivi_creance_id' => null, 'montant' => 200, 'date_paiement' => '2026-06-12'],
        ['facture_vente_direct_id' => 2, 'facture_id' => null, 'suivi_creance_id' => null, 'montant' => 1000, 'date_paiement' => '2026-06-18'],
        ['facture_vente_direct_id' => null, 'facture_id' => 1, 'suivi_creance_id' => null, 'montant' => 1000, 'date_paiement' => '2026-06-25'],
        // Paiement hors période (ne doit pas compter dans les créances recouvrées)
        ['facture_vente_direct_id' => 5, 'facture_id' => null, 'suivi_creance_id' => null, 'montant' => 50, 'date_paiement' => '2026-05-15'],
    ]);

    DB::table('avoirs')->insert([
        ['facture_reference' => 1, 'facture_type' => 'facture_vente_direct', 'statut' => 'valide', 'montant_ttc' => 100],
        ['facture_reference' => 1, 'facture_type' => 'facture', 'statut' => 'valide', 'montant_ttc' => 200],
        ['facture_reference' => 2, 'facture_type' => 'facture_vente_direct', 'statut' => 'annule', 'montant_ttc' => 999],
    ]);

    DB::table('ligne_facture_vente_directs')->insert([
        ['facture_vente_direct_id' => 1, 'article_id' => 1, 'quantite' => 1, 'prix_vente_ht' => 1000, 'tva' => 200, 'total_ligne_ht' => 1000, 'total_ligne_ttc' => 1200],
        ['facture_vente_direct_id' => 2, 'article_id' => 2, 'quantite' => 1, 'prix_vente_ht' => 2000, 'tva' => 400, 'total_ligne_ht' => 2000, 'total_ligne_ttc' => 2400],
        ['facture_vente_direct_id' => 5, 'article_id' => 2, 'quantite' => 1, 'prix_vente_ht' => 100, 'tva' => 20, 'total_ligne_ht' => 100, 'total_ligne_ttc' => 120],
    ]);

    DB::table('ligne_factures')->insert([
        ['facture_id' => 1, 'article_id' => 1, 'quantite' => 1, 'prix_vente_ht' => 3000, 'taux_tva' => 20, 'total_ligne_ht' => 3000, 'total_ligne_ttc' => 3600],
    ]);
}

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');

    creerSchemaChiffreAffaireAnalyse();
    peuplerDonneesChiffreAffaireAnalyse();

    $this->utilisateurAdmin = User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Administrateur',
        'email' => 'admin@test.local',
        'password' => 'password',
    ]));

    $this->utilisateurVendeur = User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Paul Durand',
        'email' => 'vendeur@test.local',
        'password' => 'password',
        'authenticatable_type' => 'App\\Models\\Vendeur',
        'authenticatable_id' => 1,
    ]));
});

it('calcule les indicateurs financiers et la synthèse sur la période demandée', function (): void {
    $reponse = $this->actingAs($this->utilisateurAdmin)->getJson(
        '/rapports/chiffre-affaire/analyse?date_debut=2026-06-01&date_fin=2026-06-30'
    );

    $reponse->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('periode.debut', '2026-06-01')
        ->assertJsonPath('periode.fin', '2026-06-30')
        ->assertJsonPath('kpis.ca_ht', 6100)
        ->assertJsonPath('kpis.tva', 1220)
        ->assertJsonPath('kpis.ca_ttc', 7320)
        ->assertJsonPath('kpis.avoirs', 300)
        ->assertJsonPath('kpis.ca_net_ttc', 7020)
        ->assertJsonPath('kpis.encaissements', 3100)
        ->assertJsonPath('kpis.creances', 3920)
        ->assertJsonPath('kpis.nombre_factures', 4)
        ->assertJsonPath('kpis.nombre_clients', 2)
        ->assertJsonPath('kpis.nombre_avoirs', 2)
        ->assertJsonPath('kpis.panier_moyen', 1830)
        ->assertJsonPath('kpis.taux_recouvrement', 46.4)
        ->assertJsonPath('kpis.creances_recouvrees', 2700.0)
        ->assertJsonPath('kpis.nombre_creances_recouvrees', 3)
        ->assertJsonPath('kpis.equilibre', true)
        ->assertJsonPath('kpis.evolution.ca_ttc', 1120)
        ->assertJsonPath('kpis.precedent.ca_ttc', 600)
        ->assertJsonCount(1, 'evolution')
        ->assertJsonPath('evolution.0.ca_ttc', 7320)
        ->assertJsonCount(4, 'ecritures')
        ->assertJsonPath('ecritures.0.numero', 'FC-001')
        ->assertJsonPath('ecritures.3.numero', 'FD-001')
        ->assertJsonPath('creances_recouvrees.montant_total', 2700.0)
        ->assertJsonPath('creances_recouvrees.nombre', 3);

    $donnees = $reponse->json();

    expect($donnees['filtres']['date_debut'])->toBe('2026-06-01')
        ->and($donnees['ecritures'][0]['source'])->toBe('Facture convertie')
        ->and((float) $donnees['ecritures'][0]['avoirs'])->toBe(200.0)
        ->and((float) $donnees['ecritures'][3]['paye'])->toBe(700.0)
        ->and((float) $donnees['ecritures'][3]['reste'])->toBe(400.0)
        ->and($donnees['creances_recouvrees']['lignes'])->toHaveCount(3)
        ->and(collect($donnees['creances_recouvrees']['lignes'])->pluck('reference')->all())->toContain('FC-001', 'FD-001', 'FD-002')
        ->and((float) collect($donnees['creances_recouvrees']['lignes'])->firstWhere('reference', 'FD-001')['montant_recouvre'])->toBe(700.0)
        ->and($donnees['synthese'][0])->toContain('7 320', '1 120', '600')
        ->and($donnees['synthese'][1])->toContain('46,4', '3 920', '4')
        ->and($donnees['synthese'][2])->toContain('300')
        ->and(collect($donnees['synthese'])->implode(' '))->toContain('Créances recouvrées sur la période')
        ->and(end($donnees['synthese']))->toContain('équilibre comptable');
});

it('produit tous les classements avec les répartitions attendues', function (): void {
    $donnees = $this->actingAs($this->utilisateurAdmin)
        ->getJson('/rapports/chiffre-affaire/analyse?date_debut=2026-06-01&date_fin=2026-06-30')
        ->assertSuccessful()
        ->json();

    expect($donnees['classements'])->toHaveKeys([
        'agence', 'commercial', 'vendeur', 'client', 'mode_paiement',
        'type_facture', 'categorie', 'produit',
    ]);

    expect($donnees['classements']['agence'][0])
        ->toMatchArray(['libelle' => 'Agence Centre', 'ca_ttc' => 7200.0, 'nombre_factures' => 3])
        ->and($donnees['classements']['agence'][1])->toMatchArray(['libelle' => 'Agence Sud', 'ca_ttc' => 120.0])
        ->and($donnees['classements']['client'][0])->toMatchArray(['libelle' => 'Client Alpha', 'ca_ttc' => 4800.0, 'part_du_ca' => 65.6])
        ->and($donnees['classements']['commercial'][0])->toMatchArray(['libelle' => 'Jean Dupont', 'ca_ttc' => 4800.0])
        ->and($donnees['classements']['vendeur'][0])->toMatchArray(['libelle' => 'Paul Durand', 'ca_ttc' => 4800.0])
        ->and($donnees['classements']['mode_paiement'][0])->toMatchArray(['libelle' => 'Espèces', 'ca_ttc' => 4800.0])
        ->and($donnees['classements']['type_facture'][0])->toMatchArray(['libelle' => 'Vente directe', 'ca_ttc' => 3720.0])
        ->and($donnees['classements']['categorie'][0])->toMatchArray(['libelle' => 'Boissons', 'ca_ttc' => 4800.0])
        ->and($donnees['classements']['produit'][0])->toMatchArray(['libelle' => 'ART-1 - Produit A', 'ca_ttc' => 4800.0]);
});

it('applique les filtres de période, type, client, article, catégorie, mode et vendeur', function (string $requete, float $caTtcAttendu, int $nombreAttendu): void {
    $donnees = $this->actingAs($this->utilisateurAdmin)
        ->getJson('/rapports/chiffre-affaire/analyse?'.$requete)
        ->assertSuccessful()
        ->json();

    expect((float) $donnees['kpis']['ca_ttc'])->toBe($caTtcAttendu)
        ->and($donnees['kpis']['nombre_factures'])->toBe($nombreAttendu);
})->with([
    'mois et année' => ['mois=6&annee=2026', 7320.0, 4],
    'ventes directes' => ['date_debut=2026-06-01&date_fin=2026-06-30&type_facture=vente_directe', 3720.0, 3],
    'factures converties' => ['date_debut=2026-06-01&date_fin=2026-06-30&type_facture=sur_commande', 3600.0, 1],
    'client' => ['date_debut=2026-06-01&date_fin=2026-06-30&client_id=2', 2520.0, 2],
    'catégorie' => ['date_debut=2026-06-01&date_fin=2026-06-30&categorie_id=2', 2520.0, 2],
    'produit' => ['date_debut=2026-06-01&date_fin=2026-06-30&produit_id=1', 4800.0, 2],
    'mode de paiement' => ['date_debut=2026-06-01&date_fin=2026-06-30&mode_paiement=espece', 4800.0, 2],
    'vendeur' => ['date_debut=2026-06-01&date_fin=2026-06-30&vendeur_id=2', 2520.0, 2],
    'commercial' => ['date_debut=2026-06-01&date_fin=2026-06-30&commercial_id=1', 4800.0, 2],
]);

it('limite les données aux agences autorisées pour un utilisateur non administrateur', function (): void {
    $donnees = $this->actingAs($this->utilisateurVendeur)
        ->getJson('/rapports/chiffre-affaire/analyse?date_debut=2026-06-01&date_fin=2026-06-30')
        ->assertSuccessful()
        ->json();

    expect((float) $donnees['kpis']['ca_ttc'])->toBe(7200.0)
        ->and($donnees['kpis']['nombre_factures'])->toBe(3)
        ->and($donnees['classements']['agence'])->toHaveCount(1);

    $this->actingAs($this->utilisateurVendeur)
        ->getJson('/rapports/chiffre-affaire/analyse?date_debut=2026-06-01&date_fin=2026-06-30&agence_id=2')
        ->assertSuccessful()
        ->assertJsonPath('kpis.ca_ttc', 0)
        ->assertJsonPath('kpis.nombre_factures', 0);
});

it('valide les filtres reçus', function (): void {
    $this->actingAs($this->utilisateurAdmin)
        ->getJson('/rapports/chiffre-affaire/analyse?date_debut=2026-06-01&date_fin=2026-05-31')
        ->assertUnprocessable()
        ->assertJsonPath('errors.date_fin.0', 'La date de fin doit être postérieure ou égale à la date de début.');

    $this->actingAs($this->utilisateurAdmin)
        ->getJson('/rapports/chiffre-affaire/analyse?mois=13')
        ->assertUnprocessable()
        ->assertJsonPath('errors.mois.0', 'Le mois doit être compris entre 1 et 12.');

    $this->actingAs($this->utilisateurAdmin)
        ->getJson('/rapports/chiffre-affaire/analyse?type_facture=invalide')
        ->assertUnprocessable()
        ->assertJsonPath('errors.type_facture.0', 'Le type de facture sélectionné est invalide.');
});

it('refuse l’accès aux utilisateurs non authentifiés', function (): void {
    $this->getJson('/rapports/chiffre-affaire/analyse')->assertStatus(401);
});

it('exporte le rapport aux formats CSV, Excel et PDF', function (): void {
    $requete = '/rapports/chiffre-affaire/exporter/%s?date_debut=2026-06-01&date_fin=2026-06-30';

    $csv = $this->actingAs($this->utilisateurAdmin)->get(sprintf($requete, 'csv'))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->streamedContent();

    expect($csv)->toContain('CA TTC', 'FD-001', '7320', '3920');

    $this->actingAs($this->utilisateurAdmin)->get(sprintf($requete, 'xlsx'))
        ->assertSuccessful()
        ->assertDownload('chiffre-affaire-2026-06-01-2026-06-30.xlsx');

    $this->actingAs($this->utilisateurAdmin)->get(sprintf($requete, 'pdf'))
        ->assertSuccessful()
        ->assertDownload('chiffre-affaire-2026-06-01-2026-06-30.pdf');
});

it('inclut les créances manuelles recouvrées sur la période selon les filtres', function (): void {
    DB::table('suivi_creances')->insert([
        'id' => 10,
        'reference' => 'CR-TEST-001',
        'facture_id' => 1,
        'client_id' => 1,
        'montant_initial' => 500,
        'acompte_initial' => 0,
        'montant_restant' => 200,
        'pourcentage_paye' => 60,
        'statut_suivi' => 'en_cours',
    ]);

    DB::table('paiements')->insert([
        ['facture_vente_direct_id' => null, 'facture_id' => null, 'suivi_creance_id' => 10, 'montant' => 300, 'date_paiement' => '2026-06-28'],
        ['facture_vente_direct_id' => null, 'facture_id' => null, 'suivi_creance_id' => 10, 'montant' => 100, 'date_paiement' => '2026-05-28'], // hors période
    ]);

    $donnees = $this->actingAs($this->utilisateurAdmin)
        ->getJson('/rapports/chiffre-affaire/analyse?date_debut=2026-06-01&date_fin=2026-06-30')
        ->assertSuccessful()
        ->json();

    $ligne = collect($donnees['creances_recouvrees']['lignes'])->firstWhere('reference_type', 'creance_manuelle');

    expect((float) $donnees['creances_recouvrees']['montant_total'])->toBe(3000.0)
        ->and($donnees['creances_recouvrees']['nombre'])->toBe(4)
        ->and($ligne)->not->toBeNull()
        ->and((float) $ligne['montant_recouvre'])->toBe(300.0)
        ->and($ligne['reference'])->toContain('CR-TEST-001')
        ->and($ligne['source_libelle'])->toBe('Créance manuelle');
});
