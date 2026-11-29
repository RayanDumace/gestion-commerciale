<?php

use App\Http\Controllers\BordereauLivraisonController;
use App\Http\Controllers\FactureController;
use App\Models\Agence;
use App\Models\Article;
use App\Models\Avoir;
use App\Models\BordereauLivraison;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneBordereauLivraison;
use App\Models\LigneFacture;
use App\Models\Livraison;
use App\Models\ModePaiement;
use App\Models\Vendeur;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function (): void {
    creerSchemaCommercialMysqlLike();

    foreach ([
        Client::class,
        Agence::class,
        Commercial::class,
        Vendeur::class,
        ModePaiement::class,
        Article::class,
        Facture::class,
        FactureVenteDirect::class,
        BordereauLivraison::class,
        Livraison::class,
        LigneBordereauLivraison::class,
        LigneFacture::class,
        Avoir::class,
    ] as $modelClass) {
        if (method_exists($modelClass, 'flushUuidForeignKeyColumnCache')) {
            $modelClass::flushUuidForeignKeyColumnCache();
        }
    }

    $utilisateurId = DB::table('users')->insertGetId([
        'name' => 'Testeur',
        'email' => 'testeur@example.test',
        'password' => bcrypt('secret'),
        'uuid' => (string) Str::uuid(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Auth::loginUsingId($utilisateurId);
});

function creerSchemaCommercialMysqlLike(): void
{
    $tables = [
        'lignes_bordereau_livraison', 'livraisons', 'avoirs', 'ligne_factures',
        'bordereaux_livraison', 'factures', 'facture_vente_directs', 'bons_commande',
        'clients', 'agences', 'villes', 'commerciaux', 'vendeurs', 'mode_paiements',
        'articles', 'categorie_articles', 'transporteurs', 'users', 'roles',
        'user_roles', 'parametre_societes',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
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

    Schema::create('villes', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('identifiant');
        $table->string('libelle');
        $table->string('ville_uuid')->nullable();
        $table->string('statut')->default('active');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code');
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->timestamps();
    });

    Schema::create('vendeurs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('mode_paiements', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('libelle');
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('categorie_articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('libelle');
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code');
        $table->string('nom');
        $table->string('unite')->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('prix_detailant', 15, 2)->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code_facture');
        $table->string('client_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->string('commercial_uuid')->nullable();
        $table->string('vendeur_uuid')->nullable();
        $table->string('mode_paiement_uuid')->nullable();
        $table->date('date_facture')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->string('nom')->nullable();
        $table->decimal('quantite', 15, 2)->nullable();
        $table->decimal('prix_vente_ht', 15, 2)->nullable();
        $table->decimal('total_ligne_ttc', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('facture_reference')->nullable();
        $table->string('statut')->nullable();
        $table->date('date_avoir')->nullable();
        $table->decimal('montant_ttc', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code_facture');
        $table->string('acheteur')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('code_bon_commande');
        $table->string('statut')->nullable();
        $table->decimal('montant_precompte', 15, 2)->nullable();
        $table->decimal('precompte', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('transporteurs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('nom')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->unsignedBigInteger('source_location_id')->nullable();
        $table->string('numero_bordereau');
        $table->date('date_bordereau');
        $table->string('client_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->string('facture_normale_uuid')->nullable();
        $table->string('facture_vente_direct_uuid')->nullable();
        $table->string('bon_commande_uuid')->nullable();
        $table->string('transporteur_uuid')->nullable();
        $table->string('cree_par_uuid')->nullable();
        $table->string('valide_par_uuid')->nullable();
        $table->string('annule_par_uuid')->nullable();
        $table->string('type_document')->nullable();
        $table->string('adresse_livraison')->nullable();
        $table->string('contact_livraison')->nullable();
        $table->unsignedBigInteger('total_articles')->default(0);
        $table->decimal('montant_ht', 15, 2)->nullable();
        $table->decimal('montant_tva', 15, 2)->nullable();
        $table->decimal('montant_precompte', 15, 2)->nullable();
        $table->decimal('montant_ttc', 15, 2)->nullable();
        $table->date('date_livraison_prevue')->nullable();
        $table->string('heure_livraison')->nullable();
        $table->text('observations')->nullable();
        $table->text('commentaire_impression')->nullable();
        $table->string('statut')->nullable();
        $table->dateTime('date_validation')->nullable();
        $table->dateTime('date_annulation')->nullable();
        $table->string('motif_annulation')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_bordereau_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('bordereau_livraison_uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->decimal('quantite_commande', 15, 2)->nullable();
        $table->decimal('quantite_livree', 15, 2)->nullable();
        $table->decimal('prix_unitaire', 15, 2)->nullable();
        $table->decimal('taux_tva', 15, 2)->nullable();
        $table->string('type_unite')->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('multiplicateur', 15, 2)->nullable();
        $table->decimal('montant_ht', 15, 2)->nullable();
        $table->decimal('montant_tva', 15, 2)->nullable();
        $table->decimal('montant_precompte', 15, 2)->nullable();
        $table->decimal('montant_ttc', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('livraisons', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable()->unique();
        $table->string('bordereau_uuid')->nullable();
        $table->string('code_livraison')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });
}

it('charge les listes deroulantes sans colonne actif ni cle etrangere entiere', function (): void {
    DB::table('clients')->insert([
        ['uuid' => (string) Str::uuid(), 'code' => 'CL-1', 'nom' => 'Client Alpha', 'created_at' => now(), 'updated_at' => now()],
        ['uuid' => (string) Str::uuid(), 'code' => 'CL-2', 'nom' => 'Client Beta', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('agences')->insert([
        ['uuid' => (string) Str::uuid(), 'identifiant' => 'AG-1', 'libelle' => 'Agence Centre', 'ville_uuid' => null, 'statut' => 'active', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('commerciaux')->insert([
        ['uuid' => (string) Str::uuid(), 'nom' => 'Commercial', 'prenom' => 'Actif', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('vendeurs')->insert([
        ['uuid' => (string) Str::uuid(), 'nom' => 'Vendeur', 'prenom' => 'Actif', 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
        ['uuid' => (string) Str::uuid(), 'nom' => 'Vendeur', 'prenom' => 'Inactif', 'actif' => false, 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('mode_paiements')->insert([
        ['uuid' => (string) Str::uuid(), 'libelle' => 'Espèces', 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
        ['uuid' => (string) Str::uuid(), 'libelle' => 'Ancien mode', 'actif' => false, 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('articles')->insert([
        ['uuid' => (string) Str::uuid(), 'code' => 'ART-1', 'nom' => 'Article actif', 'unite' => 'pièce', 'prix_detailant' => 1500, 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
        ['uuid' => (string) Str::uuid(), 'code' => 'ART-2', 'nom' => 'Article inactif', 'unite' => 'pièce', 'prix_detailant' => 2500, 'actif' => false, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $reponse = (new FactureController)->getData();

    expect($reponse->getStatusCode())->toBe(200)
        ->and($reponse->getData(true))->toHaveKeys(['clients', 'agences', 'commerciaux', 'vendeurs', 'modes_paiement', 'articles'])
        ->and($reponse->getData(true)['clients'])->toHaveCount(2)
        ->and($reponse->getData(true)['agences'][0])->toHaveKey('ville_uuid')
        ->and($reponse->getData(true)['commerciaux'])->toHaveCount(1)
        ->and($reponse->getData(true)['vendeurs'])->toHaveCount(1)
        ->and($reponse->getData(true)['modes_paiement'])->toHaveCount(1)
        ->and($reponse->getData(true)['articles'][0]['prix_vente_ht'])->toBe('1500.00');
});

it('liste les bordereaux avec des livraisons liees uniquement par uuid', function (): void {
    $agenceUuid = (string) Str::uuid();
    $clientUuid = (string) Str::uuid();
    $bordereauUuid = (string) Str::uuid();

    DB::table('agences')->insert([
        'uuid' => $agenceUuid, 'identifiant' => 'AG-BL', 'libelle' => 'Agence BL', 'ville_uuid' => null,
        'statut' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('clients')->insert([
        'uuid' => $clientUuid, 'code' => 'CL-BL', 'nom' => 'Client BL',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('bordereaux_livraison')->insert([
        'uuid' => $bordereauUuid,
        'numero_bordereau' => 'BL-UUID-001',
        'date_bordereau' => '2026-11-27',
        'client_uuid' => $clientUuid,
        'agence_uuid' => $agenceUuid,
        'type_document' => 'facture_vente_directe',
        'statut' => 'en_cours',
        'total_articles' => 1,
        'montant_ttc' => 1000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('livraisons')->insert([
        'uuid' => (string) Str::uuid(),
        'bordereau_uuid' => $bordereauUuid,
        'code_livraison' => 'LIV-UUID-001',
        'statut' => 'en_cours',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $reponse = (new BordereauLivraisonController)->index(Request::create('/bordereaux-livraison', 'GET'));

    expect($reponse->getStatusCode())->toBe(200)
        ->and($reponse->getData(true))->toHaveCount(1)
        ->and($reponse->getData(true)[0]['livraisons'])->toHaveCount(1)
        ->and($reponse->getData(true)[0]['livraisons'][0]['code_livraison'])->toBe('LIV-UUID-001');
});

it('trouve une facture et un bordereau par uuid', function (): void {
    $factureUuid = (string) Str::uuid();
    $bordereauUuid = (string) Str::uuid();

    $factureId = DB::table('factures')->insertGetId([
        'uuid' => $factureUuid,
        'code_facture' => 'FA-UUID-001',
        'statut' => 'validee',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'uuid' => $bordereauUuid,
        'numero_bordereau' => 'BL-UUID-002',
        'date_bordereau' => '2026-11-27',
        'statut' => 'valide',
        'total_articles' => 0,
        'montant_ttc' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $factureReponse = (new FactureController)->show($factureUuid);
    $bordereauReponse = (new BordereauLivraisonController)->show($bordereauUuid);

    expect($factureReponse->getStatusCode())->toBe(200)
        ->and($factureReponse->getData(true)['id'])->toBe($factureId)
        ->and($factureReponse->getData(true)['uuid'])->toBe($factureUuid)
        ->and($bordereauReponse->getStatusCode())->toBe(200)
        ->and($bordereauReponse->getData(true)['id'])->toBe($bordereauId);
});
