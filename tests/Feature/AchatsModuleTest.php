<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\EntreeStock;
use App\Models\Fournisseur;
use App\Models\LigneOrdreAchat;
use App\Models\MouvementCaisse;
use App\Models\OrdreAchat;
use App\Models\PaiementFournisseur;
use App\Models\ReceptionAchat;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function createAchatTestContext(float $soldeCaisse = 100000): array
{
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'libelle' => 'Agence Achats',
        'identifiant' => 'AGA',
        'ville' => 'Douala',
        'localisation' => 'Akwa',
        'depot' => 'Dépôt achats',
        'tel_1' => '690000001',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);
    $article = Article::query()->create([
        'code' => 'ART-ACH-001',
        'nom' => 'Article achat',
        'prix_achat' => 1000,
        'prix_vente' => 1500,
        'unite' => 'piece',
        'actif' => true,
    ]);
    $caisse = Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'Caisse achats',
        'solde_initial' => $soldeCaisse,
        'solde_actuel' => $soldeCaisse,
        'statut' => 'active',
        'type' => 'principale',
    ]);
    $caissier = Caissier::query()->create([
        'nom' => 'Caissier',
        'prenom' => 'Achats',
        'telephone' => '690000003',
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'role' => 'caissier',
        'date_affectation' => now()->toDateString(),
    ]);
    $fournisseur = Fournisseur::query()->create([
        'nom' => 'Fournisseur Test',
        'telephone' => '690000002',
        'delai_echeance' => 15,
        'statut' => 'actif',
    ]);

    return compact('user', 'agence', 'article', 'caisse', 'fournisseur');
}

function achatTestPayload(array $context, array $overrides = []): array
{
    return array_merge([
        'fournisseur_id' => $context['fournisseur']->id,
        'agence_id' => $context['agence']->id,
        'entrepot_id' => $context['agence']->id,
        'date_commande' => now()->toDateString(),
        'date_livraison_prevue' => now()->addDays(5)->toDateString(),
        'mode_reglement' => OrdreAchat::MODE_CREDIT,
        'commentaire' => 'Commande de test',
        'lignes' => [
            [
                'article_id' => $context['article']->id,
                'quantite' => 10,
                'unite' => 'piece',
                'prix_unitaire_ht' => 1000,
                'taux_tva' => 0,
            ],
        ],
    ], $overrides);
}

function creerOrdreAchatTest($test, array $context, array $overrides = []): array
{
    return $test->actingAs($context['user'])
        ->postJson('/api/achats/ordres', achatTestPayload($context, $overrides))
        ->assertCreated()
        ->json();
}

it('creates a purchase order with totals and sends it to validation', function (): void {
    $context = createAchatTestContext();

    $ordre = creerOrdreAchatTest($this, $context);

    expect($ordre['statut'])->toBe(OrdreAchat::STATUT_EN_ATTENTE);
    expect($ordre['numero'])->toStartWith('OA');
    expect((float) $ordre['total_ht'])->toBe(10000.0);
    expect((float) $ordre['total_ttc'])->toBe(10000.0);
    expect($ordre['lignes'])->toHaveCount(1);

    $this->assertDatabaseHas('ordres_achat', [
        'id' => $ordre['id'],
        'fournisseur_id' => $context['fournisseur']->id,
        'statut' => OrdreAchat::STATUT_EN_ATTENTE,
    ]);
    $this->assertDatabaseHas('lignes_ordre_achat', [
        'ordre_achat_id' => $ordre['id'],
        'article_id' => $context['article']->id,
        'quantite' => 10,
    ]);
});

it('validates an order paid by advance and debits the selected cash register', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context, [
        'mode_reglement' => OrdreAchat::MODE_AVANCE,
        'caisse_id' => $context['caisse']->id,
        'montant_avance' => 4000,
    ]);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk()
        ->assertJsonPath('statut', OrdreAchat::STATUT_VALIDE)
        ->assertJsonPath('montant_paye', '4000.00');

    $this->assertDatabaseHas('paiements_fournisseurs', [
        'ordre_achat_id' => $ordre['id'],
        'montant' => 4000,
        'type' => 'avance',
        'caisse_id' => $context['caisse']->id,
    ]);
    $this->assertDatabaseHas('mouvements_caisse', [
        'caisse_id' => $context['caisse']->id,
        'type_mouvement' => 'avance',
        'montant' => 4000,
        'document' => $ordre['numero'],
    ]);

    expect((float) $context['caisse']->fresh()->solde_actuel)->toBe(96000.0);
    expect((float) $context['fournisseur']->fresh()->solde)->toBe(6000.0);
    expect((float) OrdreAchat::query()->findOrFail($ordre['id'])->montant_restant)->toBe(6000.0);
});

it('receives an order partially with damaged goods and creates a stock entry', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);
    $ligne = LigneOrdreAchat::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/receptions", [
            'date_reception' => now()->toDateString(),
            'numero_facture_fournisseur' => 'FAC-FOUR-001',
            'lignes' => [
                [
                    'ligne_id' => $ligne->id,
                    'quantite_recue' => 4,
                    'quantite_endommagee' => 1,
                ],
            ],
        ])
        ->assertCreated()
        ->assertJsonPath('ordre.statut', OrdreAchat::STATUT_PARTIELLEMENT_RECU);

    $reception = ReceptionAchat::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();
    $entree = EntreeStock::query()->findOrFail($reception->entree_stock_id);

    expect($reception->numero)->toBe($entree->numero);
    expect($entree->type_document)->toBe('BE');
    expect($entree->motif)->toBe('Achat Fournisseur');
    expect((float) $reception->montant_avoir)->toBe(1000.0);
    expect((float) StockParEntrepot::query()
        ->where('entrepot_id', $context['agence']->id)
        ->value('stock_actuel'))->toBe(4.0);
    expect((float) $context['article']->fresh()->stock_actuel)->toBe(4.0);

    $ligne->refresh();
    expect((float) $ligne->quantite_recue)->toBe(4.0);
    expect((float) $ligne->quantite_endommagee)->toBe(1.0);
    expect($ligne->quantite_restante)->toBe(5.0);

    expect((float) $context['fournisseur']->fresh()->solde)->toBe(9000.0);
    expect((float) OrdreAchat::query()->findOrFail($ordre['id'])->montant_restant)->toBe(9000.0);
});

it('marks an order as received after the remaining quantities arrive', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);
    $ligne = LigneOrdreAchat::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/receptions", [
            'lignes' => [['ligne_id' => $ligne->id, 'quantite_recue' => 4, 'quantite_endommagee' => 1]],
        ])
        ->assertCreated();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/receptions", [
            'lignes' => [['ligne_id' => $ligne->id, 'quantite_recue' => 5, 'quantite_endommagee' => 0]],
        ])
        ->assertCreated()
        ->assertJsonPath('ordre.statut', OrdreAchat::STATUT_RECU);

    expect((float) StockParEntrepot::query()
        ->where('entrepot_id', $context['agence']->id)
        ->value('stock_actuel'))->toBe(9.0);
    expect(ReceptionAchat::query()->where('ordre_achat_id', $ordre['id'])->count())->toBe(2);
});

it('registers a supplier payment as pending then debits the cash register on validation', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk();

    expect((float) $context['fournisseur']->fresh()->solde)->toBe(10000.0);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/paiements", [
            'montant' => 2500,
            'caisse_id' => $context['caisse']->id,
            'type' => 'solde',
            'mode_paiement' => 'espece',
            'reference' => 'PAY-001',
        ])
        ->assertCreated()
        ->assertJsonPath('paiement.statut', PaiementFournisseur::STATUT_EN_ATTENTE);

    $paiement = PaiementFournisseur::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();

    expect($paiement->statut)->toBe(PaiementFournisseur::STATUT_EN_ATTENTE);
    expect((float) $context['caisse']->fresh()->solde_actuel)->toBe(100000.0);
    expect((float) $context['fournisseur']->fresh()->solde)->toBe(10000.0);
    expect((float) OrdreAchat::query()->findOrFail($ordre['id'])->montant_restant)->toBe(10000.0);

    $this->actingAs($context['user'])
        ->getJson('/api/achats/creances')
        ->assertOk()
        ->assertJsonPath('data.0.nom', 'Fournisseur Test')
        ->assertJsonPath('data.0.dette', 10000);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/paiements/{$paiement->id}/valider")
        ->assertOk()
        ->assertJsonPath('paiement.statut', PaiementFournisseur::STATUT_VALIDE);

    expect((float) $context['caisse']->fresh()->solde_actuel)->toBe(97500.0);
    expect((float) $context['fournisseur']->fresh()->solde)->toBe(7500.0);
    expect((float) OrdreAchat::query()->findOrFail($ordre['id'])->montant_restant)->toBe(7500.0);

    $this->actingAs($context['user'])
        ->getJson('/api/achats/creances')
        ->assertOk()
        ->assertJsonPath('data.0.dette', 7500);
});

it('rejects a pending supplier payment without debiting the cash register', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/paiements", [
            'montant' => 2500,
            'caisse_id' => $context['caisse']->id,
            'type' => 'solde',
            'mode_paiement' => 'espece',
        ])
        ->assertCreated();

    $paiement = PaiementFournisseur::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/paiements/{$paiement->id}/rejeter", ['motif' => 'Doublon'])
        ->assertOk()
        ->assertJsonPath('paiement.statut', PaiementFournisseur::STATUT_REJETE)
        ->assertJsonPath('paiement.motif_rejet', 'Doublon');

    expect((float) $context['caisse']->fresh()->solde_actuel)->toBe(100000.0);
    expect((float) $context['fournisseur']->fresh()->solde)->toBe(10000.0);
    expect((float) OrdreAchat::query()->findOrFail($ordre['id'])->montant_restant)->toBe(10000.0);
    expect(MouvementCaisse::query()
        ->where('document', $ordre['numero'])
        ->where('statut', 'annule')
        ->count())->toBe(1);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/paiements/{$paiement->id}/valider")
        ->assertStatus(422)
        ->assertJsonValidationErrors('statut');
});

it('rejects a supplier payment above the remaining balance', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/paiements", [
            'montant' => 12500,
            'caisse_id' => $context['caisse']->id,
            'type' => 'solde',
            'mode_paiement' => 'espece',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('montant');

    expect(PaiementFournisseur::query()->where('ordre_achat_id', $ordre['id'])->count())->toBe(0);
    expect((float) $context['fournisseur']->fresh()->solde)->toBe(10000.0);
});

it('lists supplier payments and downloads a payment receipt', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/paiements", [
            'montant' => 2500,
            'caisse_id' => $context['caisse']->id,
            'type' => 'solde',
            'mode_paiement' => 'espece',
            'reference' => 'PAY-LIST-001',
        ])
        ->assertCreated();

    $paiement = PaiementFournisseur::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();

    $this->actingAs($context['user'])
        ->getJson("/api/achats/fournisseurs/{$context['fournisseur']->id}/paiements")
        ->assertOk()
        ->assertJsonPath('fournisseur.nom', 'Fournisseur Test')
        ->assertJsonPath('paiements.0.id', $paiement->id)
        ->assertJsonPath('paiements.0.reference', 'PAY-LIST-001')
        ->assertJsonPath('paiements.0.ordre.numero', $ordre['numero'])
        ->assertJsonPath('paiements.0.statut', PaiementFournisseur::STATUT_EN_ATTENTE)
        ->assertJsonPath('totaux.montant', 0)
        ->assertJsonPath('totaux.en_attente', 2500);

    $this->actingAs($context['user'])
        ->get("/api/achats/paiements/{$paiement->id}/recu")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('rejects a purchase order and allows it to be submitted again', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/rejeter", ['motif' => 'Prix trop élevé'])
        ->assertOk()
        ->assertJsonPath('statut', OrdreAchat::STATUT_REJETE);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/soumettre")
        ->assertOk()
        ->assertJsonPath('statut', OrdreAchat::STATUT_EN_ATTENTE);
});

it('closes the remaining quantities and records a supplier credit', function (): void {
    $context = createAchatTestContext();
    $ordre = creerOrdreAchatTest($this, $context);
    $ligne = LigneOrdreAchat::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/valider")
        ->assertOk();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/receptions", [
            'lignes' => [['ligne_id' => $ligne->id, 'quantite_recue' => 6, 'quantite_endommagee' => 0]],
        ])
        ->assertCreated();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/cloturer")
        ->assertOk()
        ->assertJsonPath('statut', OrdreAchat::STATUT_CLOTURE);

    expect((float) OrdreAchat::query()->findOrFail($ordre['id'])->montant_avoir)->toBe(4000.0);
    expect((float) $context['fournisseur']->fresh()->solde)->toBe(6000.0);
    expect($ligne->fresh()->quantite_restante)->toBe(0.0);
});

it('seeds the purchase permissions for the super admin role', function (): void {
    $this->assertDatabaseHas('permissions', ['name' => 'achats.create', 'module' => 'gestion_commerciale']);
    $this->assertDatabaseHas('permissions', ['name' => 'achats.action', 'module' => 'gestion_commerciale']);
    $this->assertDatabaseHas('permissions', ['name' => 'achats.view', 'module' => 'gestion_commerciale']);
    $this->assertDatabaseHas('permissions', ['name' => 'achats.valider', 'module' => 'gestion_commerciale']);

    $roleId = DB::table('roles')->where('name', 'super_admin')->value('id');
    foreach (['achats.create', 'achats.action', 'achats.view', 'achats.valider'] as $name) {
        $permissionId = DB::table('permissions')->where('name', $name)->value('id');
        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $roleId,
            'permission_id' => $permissionId,
            'granted' => true,
        ]);
    }
});

it('renders the purchase module pages', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/achats/creer')
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->component('viewsExSafe/AchatsCreate'));

    $this->actingAs($user)
        ->get('/achats')
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->component('viewsExSafe/AchatsAction'));

    $this->actingAs($user)
        ->get('/achats/action')
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->component('viewsExSafe/AchatsAction'));

    $this->actingAs($user)
        ->get('/achats/valider')
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->component('viewsExSafe/AchatsAction'));

    $this->actingAs($user)
        ->get('/achats/afficher')
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->component('viewsExSafe/AchatsAction'));

    $this->actingAs($user)
        ->get('/achats/fournisseurs')
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->component('viewsExSafe/AchatsFournisseurs'));

    $this->actingAs($user)
        ->get('/achats/creances')
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page->component('viewsExSafe/AchatsCreances'));
});

it('masks a cancelled order and supports bulk actions', function (): void {
    $context = createAchatTestContext();
    $ordreA = creerOrdreAchatTest($this, $context);
    $ordreB = creerOrdreAchatTest($this, $context);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordreA['id']}/annuler", ['motif_annulation' => 'Test'])
        ->assertOk()
        ->assertJsonPath('statut', OrdreAchat::STATUT_ANNULE);

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordreA['id']}/masquer")
        ->assertOk();

    $this->assertDatabaseHas('ordres_achat', [
        'id' => $ordreA['id'],
        'masque' => true,
    ]);

    $liste = $this->actingAs($context['user'])
        ->getJson('/api/achats/ordres')
        ->assertOk()
        ->json('data');

    expect(collect($liste)->pluck('id')->all())->not->toContain($ordreA['id']);
    expect(collect($liste)->pluck('id')->all())->toContain($ordreB['id']);

    $supprimes = $this->actingAs($context['user'])
        ->getJson('/api/achats/ordres?statut=supprime')
        ->assertOk()
        ->json('data');

    expect(collect($supprimes)->pluck('id')->all())->toContain($ordreA['id']);

    $this->actingAs($context['user'])
        ->postJson('/api/achats/ordres/bulk', [
            'action' => 'annuler',
            'ids' => [$ordreB['id']],
            'motif' => 'Lot',
        ])
        ->assertOk()
        ->assertJsonPath('success', 1);

    $this->assertDatabaseHas('ordres_achat', [
        'id' => $ordreB['id'],
        'statut' => OrdreAchat::STATUT_ANNULE,
    ]);
});

it('returns real packaging units for purchase article search', function (): void {
    $context = createAchatTestContext();
    \App\Services\ConditionnementResolver::forgetCache();

    $bouteille = \App\Models\Conditionnement::query()->create([
        'conditionnement' => 'bouteilles',
        'libelle' => 'Btlles',
        'multiplicateur' => 1,
    ]);
    $palette = \App\Models\Conditionnement::query()->create([
        'conditionnement' => 'Palettes',
        'libelle' => 'Palettes',
        'multiplicateur' => 24,
        'sous_conditionnement_id' => $bouteille->id,
        'sous_conditionnement_uuid' => $bouteille->uuid,
    ]);

    $categorie = \App\Models\CategorieArticle::query()->create([
        'code' => 'CAT-BOI',
        'libelle' => 'Boissons',
        'conditionnement' => 'Palettes',
    ]);

    $article = Article::query()->create([
        'code' => 'VKSA0001',
        'nom' => 'VK BLUE ZERO',
        'prix_achat' => 600,
        'prix_vente' => 1000,
        'unite' => 'carton',
        'actif' => true,
        'categorie_id' => $categorie->id,
        'categorie_uuid' => $categorie->uuid,
    ]);

    $response = $this->actingAs($context['user'])
        ->getJson('/api/achats/articles/recherche?q=VK+BLUE&entrepot_id='.$context['agence']->id)
        ->assertOk()
        ->json();

    expect($response)->toHaveCount(1);
    expect(collect($response[0]['unites'])->pluck('value')->all())->toBe(['conditionnement', 'sous_conditionnement']);
    expect($response[0]['unites'][0]['nom'])->toBe('Palettes');
    expect($response[0]['unites'][0]['type_saisie'])->toBe('pack');
    expect((float) $response[0]['unites'][0]['multiplicateur'])->toBe(24.0);
    expect($response[0]['unites'][1]['nom'])->toBe('Btlles');
    expect($response[0]['unites'][1]['type_saisie'])->toBe('sous_pack');
    expect($response[0]['stock_unite'])->toBe('Btlles');
});

it('converts packaged purchase reception quantities to base stock units', function (): void {
    $context = createAchatTestContext();
    \App\Services\ConditionnementResolver::forgetCache();

    $bouteille = \App\Models\Conditionnement::query()->create([
        'conditionnement' => 'bouteilles',
        'libelle' => 'Btlles',
        'multiplicateur' => 1,
    ]);
    \App\Models\Conditionnement::query()->create([
        'conditionnement' => 'Palettes',
        'libelle' => 'Palettes',
        'multiplicateur' => 24,
        'sous_conditionnement_id' => $bouteille->id,
        'sous_conditionnement_uuid' => $bouteille->uuid,
    ]);
    $categorie = \App\Models\CategorieArticle::query()->create([
        'code' => 'CAT-BOI2',
        'libelle' => 'Boissons',
        'conditionnement' => 'Palettes',
    ]);
    $article = Article::query()->create([
        'code' => 'VKAL0002',
        'nom' => 'VK ORANGE & PASSION FRUIT',
        'prix_achat' => 375,
        'prix_vente' => 1000,
        'unite' => 'carton',
        'actif' => true,
        'categorie_id' => $categorie->id,
        'categorie_uuid' => $categorie->uuid,
    ]);

    $ordre = $this->actingAs($context['user'])
        ->postJson('/api/achats/ordres', [
            'fournisseur_id' => $context['fournisseur']->id,
            'agence_id' => $context['agence']->id,
            'entrepot_id' => $context['agence']->id,
            'date_commande' => now()->toDateString(),
            'mode_reglement' => OrdreAchat::MODE_CREDIT,
            'lignes' => [[
                'article_id' => $article->id,
                'quantite' => 10,
                'unite' => 'Palettes',
                'type_saisie' => 'pack',
                'multiplicateur' => 24,
                'conditionnement' => 'Palettes',
                'prix_unitaire_ht' => 9000,
                'taux_tva' => 0,
            ]],
        ])
        ->assertCreated()
        ->json();

    $ligne = LigneOrdreAchat::query()->where('ordre_achat_id', $ordre['id'])->firstOrFail();
    $this->actingAs($context['user'])->postJson("/api/achats/ordres/{$ordre['id']}/valider")->assertOk();

    $this->actingAs($context['user'])
        ->postJson("/api/achats/ordres/{$ordre['id']}/receptions", [
            'date_reception' => now()->toDateString(),
            'lignes' => [[
                'ligne_id' => $ligne->id,
                'quantite_recue' => 10,
                'quantite_endommagee' => 0,
            ]],
        ])
        ->assertCreated()
        ->assertJsonPath('ordre.statut', OrdreAchat::STATUT_RECU);

    $ligne->refresh();
    expect((float) $ligne->quantite_recue)->toBe(10.0);
    expect((float) $ligne->quantite_restante)->toBe(0.0);

    $entree = EntreeStock::query()->where('document_source', $ordre['numero'])->firstOrFail();
    $ligneBe = $entree->lignes()->firstOrFail();
    expect((float) $ligneBe->quantite)->toBe(240.0);
    expect((float) $ligneBe->multiplicateur)->toBe(24.0);
    expect($ligneBe->type_saisie)->toBe('pack');
    expect($ligneBe->unite)->toBe('Btlles');
    expect($ligneBe->conditionnement)->toBe('Palettes');
    expect((float) $ligneBe->prix_achat)->toBe(375.0);

    expect((float) StockParEntrepot::query()->where('entrepot_id', $context['agence']->id)->value('stock_actuel'))->toBe(240.0);
    expect((float) $article->fresh()->stock_actuel)->toBe(240.0);
});
