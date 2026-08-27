<?php

use App\Http\Controllers\BanqueController;
use App\Http\Controllers\AgenceController;
use App\Http\Controllers\TauxTvaController;
use App\Http\Controllers\RemiseController;
use App\Http\Controllers\ParametreSocieteController;
use App\Http\Controllers\DatabaseSettingsController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CommerciauxController;
use App\Http\Controllers\ChiffresAffairesController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\FactureVenteDirectController;
use App\Http\Controllers\CategorieArticleController;
use App\Http\Controllers\EntreeStockController;
use App\Http\Controllers\SortieStockController;
use App\Http\Controllers\MouvementStockController;
use App\Http\Controllers\EcritureComptableController;
use App\Http\Controllers\PlanComptableController;
use App\Http\Controllers\ComptabilisationController;
use App\Http\Controllers\CompteStandardController;
use App\Http\Controllers\InventaireController;
use App\Http\Controllers\ModePaiementController;
use App\Http\Controllers\VendeurController;
use App\Http\Controllers\VendeurDashboardController;
use App\Http\Controllers\ChiffreMensuelComptableController;
use App\Http\Controllers\TypeElementCompteController;
use App\Http\Controllers\MatierePremiereController;
use App\Http\Controllers\SerieLotController;
use App\Http\Controllers\OrdreProductionController;
use App\Http\Controllers\ProductionController;

use App\Http\Controllers\CategorieMPController;
use App\Http\Controllers\CategorieMarchandiseController;
use App\Http\Controllers\MarchandiseController;
use App\Http\Controllers\SortieStockMPController;
use App\Http\Controllers\AvoirController;
use App\Http\Controllers\ProformaController;
use App\Http\Controllers\ReglementController;
use App\Http\Controllers\ParametreComptableMPController;
use App\Http\Controllers\OrdreProductionMPController;
use App\Http\Controllers\OrdreProductionMarchandiseController;
use App\Http\Controllers\MatierePremiereProduiteController;
use App\Http\Controllers\MarchandiseProduiteController;
use App\Http\Controllers\EcritureComptableProductionController;
use App\Http\Controllers\StockParEntrepotController;
use App\Http\Controllers\SuiviArticlesController;
use App\Http\Controllers\TransporteurController;
use App\Http\Controllers\BordereauLivraisonController;
use App\Http\Controllers\LivraisonController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\TypeAvoirController;
use App\Http\Controllers\UserPasswordController;
use App\Http\Controllers\SuperUtilisateurController;
use App\Http\Controllers\TauxRemiseController;
use App\Http\Controllers\TauxPrecompteController;
use App\Http\Controllers\VilleController;
use App\Http\Controllers\ParametreComptableGesComController;
use App\Http\Controllers\ParametreFacturationController;
use App\Http\Controllers\ParametreComptableGesproController;
use App\Http\Controllers\MotifRemiseController;
use App\Http\Controllers\DocumentReferenceController;
use App\Http\Controllers\BillingFormatController;

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Route pour rafraîchir le token CSRF
Route::get('/csrf-token', function () {
    // Régénérer le token CSRF
    $token = csrf_token();

    // Mettre à jour la session
    session()->regenerateToken();

    return response()->json([
        'token' => $token,
        'message' => 'Token CSRF rafraîchi avec succès'
    ]);
})->name('csrf.token');

// Routes API pour la gestion des mots de passe et des accès utilisateurs (placées tôt pour éviter les conflits)
Route::prefix('api/user-passwords')->middleware('auth')->group(function () {
    Route::get('/', [UserPasswordController::class, 'index']); // Liste tous les comptes
    Route::post('/reset', [UserPasswordController::class, 'resetPassword']); // Réinitialiser un mot de passe
    Route::post('/bulk-reset', [UserPasswordController::class, 'bulkReset']); // Réinitialisation en masse
    Route::get('/statistics', [UserPasswordController::class, 'statistics']); // Statistiques des comptes
    Route::post('/generate-report', [UserPasswordController::class, 'generateReport']); // Générer un rapport
    Route::post('/create-missing-accounts', [UserPasswordController::class, 'createMissingAccounts']); // Créer les comptes manquants
    Route::post('/cleanup-orphaned', [UserPasswordController::class, 'cleanupOrphanedAccounts']); // Nettoyer les comptes orphelins
});

Route::get('accueil', function () {
    return Inertia::render('Accueil');
})->middleware(['auth', 'verified'])->name('accueil');

Route::get('gestion-livraisons', function () {
    return Inertia::render('viewsExSafe/GestionLivraisons');
})->name('gestion-livraisons');

Route::get('ecritures-comptables', function () {
    return Inertia::render('EcrituresComptables');
})->name('ecritures-comptables');

Route::get('mode-paiements', function () {
    return Inertia::render('viewsExSafe/ModePaiement');
})->name('mode-paiements');

Route::get('taux-precomptes', function () {
    return Inertia::render('TauxPrecompte');
})->name('taux-precomptes');

Route::get('param-vendeur', function () {
    return Inertia::render('viewsExSafe/ParamVendeur');
})->name('param-vendeur');

Route::get('facture-avoir', function () {
    return Inertia::render('viewsExSafe/FactureAvoir');
})->name('facture-avoir');

Route::get('facture-manuelle', function () {
    return Inertia::render('viewsExSafe/SaisieFactureManuelle');
})->name('facture-manuelle');

Route::get('consultation-reglements', function () {
    return Inertia::render('viewsExSafe/ConsultReglement');
})->name('consultation-reglements');

Route::get('ecritures-comptables-gescom', function () {
    return Inertia::render('viewsExSafe/EcrituresComptablesGesCom');
})->name('ecritures-comptables-gescom');

Route::get('parametres-comptables-gescom', function () {
    return Inertia::render('viewsExSafe/ParametresComptablesGesCom');
})->name('parametres-comptables-gescom');

Route::get('parametres-comptables', function () {
    return Inertia::render('viewsExSafe/comptabilite/ParametresComptables');
})->name('parametres-comptables');

Route::get('gestion-comptes-standards', function () {
    return Inertia::render('viewsExSafe/GestionComptesStandards');
})->name('gestion-comptes-standards');

Route::get('parametres-facturation', function () {
    return Inertia::render('viewsExSafe/ParametresFacturation');
})->middleware(['auth', 'permission:view.parametres_facturation'])->name('parametres-facturation');

// Routes API pour les paramètres comptables GesCom
Route::prefix('api/parametres-comptables-gescom')->group(function () {
    Route::get('/', [ParametreComptableGesComController::class, 'index']);
    Route::get('/actifs', [ParametreComptableGesComController::class, 'getParametresActifs']);
    Route::get('/comptes-standards', [ParametreComptableGesComController::class, 'getComptesStandards']);
    Route::get('/all-comptes-standards', [ParametreComptableGesComController::class, 'getAllComptesStandards']);
    Route::get('/generer-numero', [ParametreComptableGesComController::class, 'genererProchainNumero']);
    Route::post('/', [ParametreComptableGesComController::class, 'store']);
    Route::post('/valider-ecriture', [ParametreComptableGesComController::class, 'validerEcriture']);
    Route::post('/formater-montant', [ParametreComptableGesComController::class, 'formaterMontant']);
    Route::post('/comptes-standards', [ParametreComptableGesComController::class, 'ajouterCompteStandard']);
    Route::put('/comptes-standards/{numero}', [ParametreComptableGesComController::class, 'modifierCompteStandard']);
    Route::delete('/comptes-standards/{numero}', [ParametreComptableGesComController::class, 'supprimerCompteStandard']);
    Route::get('/{id}', [ParametreComptableGesComController::class, 'show']);
    Route::put('/{id}', [ParametreComptableGesComController::class, 'update']);
    Route::delete('/{id}', [ParametreComptableGesComController::class, 'destroy']);
    Route::post('/{id}/activer', [ParametreComptableGesComController::class, 'activer']);
});

// Routes API pour les paramètres de facturation
// GET accessible avec paramètres facturation OU facture vente direct (pour charger les params dans le formulaire)
Route::prefix('api/parametres-facturation')->middleware(['auth'])->group(function () {
    Route::get('/', [ParametreFacturationController::class, 'get'])
        ->middleware('permission:view.parametres_facturation|facture_vente_direct.view|facture_vente_direct.create');
    Route::put('/', [ParametreFacturationController::class, 'update'])
        ->middleware('permission:view.parametres_facturation');
});

// Format de facturation (formats d'impression)
Route::middleware(['auth', 'permission:manage.billing_formats'])->prefix('settings')->name('settings.')->group(function () {
    Route::get('billing-formats/preview', [BillingFormatController::class, 'preview'])->name('billing-formats.preview');
    Route::post('billing-formats/{billing_format}/set-default', [BillingFormatController::class, 'setDefault'])->name('billing-formats.set-default');
    Route::resource('billing-formats', BillingFormatController::class);
});
Route::get('api/billing-formats', [BillingFormatController::class, 'listFormats'])->middleware('auth')->name('api.billing-formats.index');
Route::get('api/settings/billing-formats/page-data', [BillingFormatController::class, 'pageData'])
    ->middleware(['auth', 'permission:manage.billing_formats'])
    ->name('api.settings.billing-formats.page-data');

Route::get('param-taux-tva', function () {
    return Inertia::render('viewsExSafe/ParamTauxTVA');
})->name('param-taux-tva');

Route::get('param-taux-remise', function () {
    return Inertia::render('viewsExSafe/ParamTauxRemise');
})->name('param-taux-remise');

Route::get('param-type-avoir', function () {
    return Inertia::render('viewsExSafe/ParamTypeAvoir');
})->name('param-type-avoir');

Route::get('conditionnement', function () {
    return Inertia::render('Conditionnement');
})->name('conditionnement');

Route::get('categories-mp', function () {
    return Inertia::render('viewsExSafe/CategoriesMPForm');
})->name('categories-mp');

Route::get('categories-marchandises', function () {
    return Inertia::render('viewsExSafe/CategoriesMarchandisesForm');
})->name('categories-marchandises');

Route::get('categories', function () {
    return Inertia::render('viewsExSafe/CategoriesArticlesForm');
})->name('categories');

Route::get('articles/categorie/{id}', function ($id) {
    return Inertia::render('viewsExSafe/ArticlesCategorie', [
        'categorieId' => $id
    ]);
})->name('articles.categorie');

Route::get('marchandises', function () {
    return Inertia::render('viewsExSafe/ListeMarchandise');
})->name('marchandises');

Route::get('transporteurs', function () {
    return Inertia::render('viewsExSafe/Transporteur');
})->name('transporteurs');

Route::get('conversion-bl-facture', function () {
    return Inertia::render('viewsExSafe/ConversionBLFacture');
})->name('conversion-bl-facture');

Route::get('ordres-production-mp', function () {
    return Inertia::render('viewsExSafe/OrdreProductionMP');
})->name('ordres-production-mp');

Route::get('ordres-production-marchandise', function () {
    return Inertia::render('viewsExSafe/OrdreProductionMarchandise');
})->name('ordres-production-marchandise');

Route::get('productions-mp', function () {
    return Inertia::render('viewsExSafe/ProductionsMP');
})->name('productions-mp');

Route::get('productions-marchandise', function () {
    return Inertia::render('viewsExSafe/ProductionsMarchandise');
})->name('productions-marchandise');

Route::get('ecritures-comptables-production', function () {
    return Inertia::render('viewsExSafe/EcrituresComptablesProduction');
})->name('ecritures-comptables-production');


Route::get('/banques', [BanqueController::class, 'index']);
Route::post('/banques', [BanqueController::class, 'store']);
Route::put('/banques/{banque}', [BanqueController::class, 'update']);
Route::delete('/banques/{banque}', [BanqueController::class, 'destroy']);
Route::get('/banques/export', [BanqueController::class, 'export']);


Route::get('/agences', [AgenceController::class, 'index']);
Route::post('/agences', [AgenceController::class, 'store']);
Route::get('/agences/export', [AgenceController::class, 'export']);
Route::get('/agences/statistiques', [AgenceController::class, 'statistiques']);
Route::get('/agences/alertes', [AgenceController::class, 'alertes']);
Route::get('/agences/regions', [AgenceController::class, 'regions']);
Route::get('/agences/villes', [AgenceController::class, 'villes']);
Route::get('/agences/types', [AgenceController::class, 'types']);
Route::get('/agences/statuts', [AgenceController::class, 'statuts']);
Route::get('/agences/avec-articles', [AgenceController::class, 'agencesAvecArticles']);
Route::get('/agences/{agence}', [AgenceController::class, 'show']);
Route::put('/agences/{agence}', [AgenceController::class, 'update']);
Route::delete('/agences/{agence}', [AgenceController::class, 'destroy']);


Route::prefix('taux')->group(function () {
    Route::get('/', [TauxTvaController::class, 'index']);
    Route::get('/actifs', [TauxTvaController::class, 'getTauxActifs']);
    Route::get('/statistiques', [TauxTvaController::class, 'getStatistiques']);
    Route::post('/generer-code', [TauxTvaController::class, 'genererCode']);
    Route::post('/', [TauxTvaController::class, 'store']);
    Route::get('/{taux}', [TauxTvaController::class, 'show']);
    Route::put('/{taux}', [TauxTvaController::class, 'update']);
    Route::delete('/{taux}', [TauxTvaController::class, 'destroy']);
});

Route::prefix('remises')->group(function () {
    Route::get('/', [RemiseController::class, 'index']);
    Route::post('/', [RemiseController::class, 'store']);
    Route::get('/actifs', [RemiseController::class, 'getRemisesActives']);
    Route::get('/statistiques', [RemiseController::class, 'getStatistiques']);
    Route::post('/generer-code', [RemiseController::class, 'genererCodeRemise']);
    Route::get('/{remise}', [RemiseController::class, 'show']);
    Route::put('/{remise}', [RemiseController::class, 'update']);
    Route::delete('/{remise}', [RemiseController::class, 'destroy']);
    Route::patch('/{remise}/toggle-statut', [RemiseController::class, 'toggleStatut']);
});

Route::prefix('motifs-remise')->group(function () {
    Route::get('/', [MotifRemiseController::class, 'index']);
    Route::post('/', [MotifRemiseController::class, 'store']);
    Route::get('/actifs', [MotifRemiseController::class, 'getMotifsActifs']);
    Route::get('/statistiques', [MotifRemiseController::class, 'getStatistiques']);
    Route::get('/options', [MotifRemiseController::class, 'getOptions']);
    Route::get('/categorie/{categorie}', [MotifRemiseController::class, 'getMotifsParCategorie']);
    Route::get('/{motifRemise}', [MotifRemiseController::class, 'show']);
    Route::put('/{motifRemise}', [MotifRemiseController::class, 'update']);
    Route::delete('/{motifRemise}', [MotifRemiseController::class, 'destroy']);
    Route::patch('/{motifRemise}/toggle-statut', [MotifRemiseController::class, 'toggleStatut']);
});

Route::prefix('taux-remises')->group(function () {
    Route::get('/', [TauxRemiseController::class, 'index']);
    Route::post('/', [TauxRemiseController::class, 'store']);
    Route::get('/actifs', [TauxRemiseController::class, 'getActifs']);
    Route::get('/par-type', [TauxRemiseController::class, 'getParType']);
    Route::get('/par-categorie', [TauxRemiseController::class, 'getParCategorie']);
    Route::post('/calculer', [TauxRemiseController::class, 'calculerRemise']);
    Route::get('/{tauxRemise}', [TauxRemiseController::class, 'show']);
    Route::put('/{tauxRemise}', [TauxRemiseController::class, 'update']);
    Route::delete('/{tauxRemise}', [TauxRemiseController::class, 'destroy']);
    Route::patch('/{tauxRemise}/toggle-statut', [TauxRemiseController::class, 'toggleStatut']);
});

Route::prefix('taux-precomptes')->group(function () {
    Route::get('/', [TauxPrecompteController::class, 'index']);
    Route::post('/', [TauxPrecompteController::class, 'store']);
    Route::get('/actifs', [TauxPrecompteController::class, 'getActifs']);
    Route::get('/par-type', [TauxPrecompteController::class, 'getParType']);
    Route::get('/par-categorie', [TauxPrecompteController::class, 'getParCategorie']);
    Route::post('/calculer', [TauxPrecompteController::class, 'calculerPrecompte']);
    Route::post('/generer-code', [TauxPrecompteController::class, 'genererCode']);
    Route::get('/statistiques', [TauxPrecompteController::class, 'getStatistiques']);
    Route::get('/{tauxPrecompte}', [TauxPrecompteController::class, 'show']);
    Route::put('/{tauxPrecompte}', [TauxPrecompteController::class, 'update']);
    Route::delete('/{tauxPrecompte}', [TauxPrecompteController::class, 'destroy']);
    Route::patch('/{tauxPrecompte}/toggle-statut', [TauxPrecompteController::class, 'toggleStatut']);
});


Route::get('/entreprise', [ParametreSocieteController::class, 'show']);
Route::put('/entreprise', [ParametreSocieteController::class, 'update']);
Route::post('/entreprise', [ParametreSocieteController::class, 'update']); // Pour FormData avec _method=PUT
Route::post('/entreprise/{societe}/activer', [ParametreSocieteController::class, 'activate'])->middleware('auth');
Route::get('/entreprise/preview-pdf', [ParametreSocieteController::class, 'previewPdf'])->middleware('auth');

// Routes pour la configuration de la base de données
Route::get('parametre-reseau', [DatabaseSettingsController::class, 'index'])->name('parametre-reseau')->middleware('auth');
Route::prefix('api/database-settings')->group(function () {
    Route::get('/', [DatabaseSettingsController::class, 'show'])->middleware('auth');
    Route::get('/password', [DatabaseSettingsController::class, 'getPassword'])->middleware('auth');
    Route::post('/test', [DatabaseSettingsController::class, 'testConnection'])->middleware('auth');
    Route::post('/', [DatabaseSettingsController::class, 'store'])->middleware('auth');
    Route::post('/switch-to-online', [DatabaseSettingsController::class, 'switchToOnline'])->middleware('auth');
    Route::post('/migrate', [DatabaseSettingsController::class, 'migrate'])->middleware('auth');
    Route::get('/migration-history', [DatabaseSettingsController::class, 'getMigrationHistory'])->middleware('auth');
    Route::get('/last-migration-date', [DatabaseSettingsController::class, 'getLastMigrationDate'])->middleware('auth');
});


Route::get('/utilisateurs', action: [UtilisateurController::class, 'index']);
Route::post('/utilisateurs', [UtilisateurController::class, 'store']);
Route::put('/utilisateurs/{id}', [UtilisateurController::class, 'update']);
Route::delete('/utilisateurs/{id}', [UtilisateurController::class, 'destroy']);


Route::prefix('clients')->group(function () {
    Route::get('/', [ClientController::class, 'index']);
    Route::post('/', [ClientController::class, 'store']);
    Route::get('/form-data', [ClientController::class, 'getFormData']);
    Route::get('{id}', [ClientController::class, 'show']);
    Route::get('{id}/pdf', [ClientController::class, 'pdf']);
    Route::put('{id}', [ClientController::class, 'update']);
    Route::delete('{id}', [ClientController::class, 'destroy']);
});

// Route d'export pour les clients
Route::get('/export/clients.{format}', [ClientController::class, 'export'])
    ->where('format', 'pdf|csv|txt');


Route::get('/commerciaux', [CommerciauxController::class, 'index']);
Route::post('/commerciaux', [CommerciauxController::class, 'store']);
Route::put('/commerciaux/{commercial}', [CommerciauxController::class, 'update']);
Route::delete('/commerciaux/{commercial}', [CommerciauxController::class, 'destroy']);
Route::get('/export/commerciaux.{format}', [CommerciauxController::class, 'export']);

// Nouvelles routes pour les fonctionnalités avancées des commerciaux
Route::get('/commerciaux/{commercial}/rapport-performance', [CommerciauxController::class, 'rapportPerformance']);
Route::get('/commerciaux/{commercial}/calculer-commissions', [CommerciauxController::class, 'calculerCommissions']);
Route::put('/commerciaux/{commercial}/objectifs', [CommerciauxController::class, 'mettreAJourObjectifs']);
Route::get('/commerciaux/classement-performance', [CommerciauxController::class, 'classementPerformance']);
Route::get('/commerciaux/recherche', [CommerciauxController::class, 'rechercher']);
Route::patch('/commerciaux/{commercial}/toggle-statut', [CommerciauxController::class, 'toggleStatut']);
Route::get('/commerciaux/{commercial}/historique-ventes', [CommerciauxController::class, 'historiqueVentes']);
Route::get('/commerciaux-statistiques', [CommerciauxController::class, 'statistiques']);
Route::get('/commerciaux/statistiques-agence', [CommerciauxController::class, 'statistiquesAgence']);


Route::prefix('categories')->group(function () {
    Route::get('/', [CategorieArticleController::class, 'index']);
    Route::get('/all', [CategorieArticleController::class, 'getAll']); // Route pour récupérer toutes les catégories
    Route::get('/types-elements', [CategorieArticleController::class, 'getTypesElements']);
    Route::get('/taux-tva', [CategorieArticleController::class, 'getTauxTva']);
    Route::get('/utilisateurs', [CategorieArticleController::class, 'getUtilisateurs']);
    Route::post('/generer-compte', [CategorieArticleController::class, 'genererProchainCompte']);
    Route::post('/generer-code', [CategorieArticleController::class, 'genererCodeCategorie']);
    Route::post('/', [CategorieArticleController::class, 'store']);
    Route::put('/{categorie}', [CategorieArticleController::class, 'update']);
    Route::delete('/{categorie}', [CategorieArticleController::class, 'destroy']);
    Route::get('/export/{format}', [CategorieArticleController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/{categorie}/pdf', [CategorieArticleController::class, 'pdf']);
    Route::get('/{categorie}/sync-info', [CategorieArticleController::class, 'getSyncInfo']);
});

// Routes pour la gestion des types d'éléments et comptes
Route::prefix('types-elements')->group(function () {
    Route::get('/', [TypeElementCompteController::class, 'index']);
    Route::put('/{typeElement}', [TypeElementCompteController::class, 'update']);
    Route::post('/synchroniser-comptes', [TypeElementCompteController::class, 'synchroniserComptes']);
    Route::get('/comptes-actuels', [TypeElementCompteController::class, 'getComptesActuels']);
    Route::post('/mettre-a-jour-categories', [TypeElementCompteController::class, 'mettreAJourCategories']);
});

// Routes pour les modes de paiement
Route::get('/mode-paiements', [ModePaiementController::class, 'index']);
Route::post('/mode-paiements', [ModePaiementController::class, 'store']);
Route::get('/mode-paiements/{modePaiement}', [ModePaiementController::class, 'show']);
Route::put('/mode-paiements/{modePaiement}', [ModePaiementController::class, 'update']);
Route::delete('/mode-paiements/{modePaiement}', [ModePaiementController::class, 'destroy']);
Route::patch('/mode-paiements/{modePaiement}/desactiver', [ModePaiementController::class, 'desactiver']);
Route::patch('/mode-paiements/{modePaiement}/reactiver', [ModePaiementController::class, 'reactiver']);

// Routes pour les vendeurs
Route::get('/vendeurs', [VendeurController::class, 'index']);
Route::post('/vendeurs', [VendeurController::class, 'store']);
Route::get('/vendeurs/{vendeur}', [VendeurController::class, 'show']);
Route::put('/vendeurs/{vendeur}', [VendeurController::class, 'update']);
Route::delete('/vendeurs/{vendeur}', [VendeurController::class, 'destroy']);
Route::get('/export/vendeurs.{format}', [VendeurController::class, 'export'])
    ->where('format', 'pdf|csv|txt');
Route::get('/vendeurs-statistiques', [VendeurController::class, 'statistiques']);

// Nouvelles routes pour les fonctionnalités complémentaires
Route::get('/vendeurs/{vendeur}/rapport-performance', [VendeurController::class, 'rapportPerformance']);
Route::get('/vendeurs/{vendeur}/calculer-commissions', [VendeurController::class, 'calculerCommissions']);
Route::put('/vendeurs/{vendeur}/objectifs', [VendeurController::class, 'mettreAJourObjectifs']);
Route::post('/vendeurs/reinitialiser-ca', [VendeurController::class, 'reinitialiserChiffreAffaires']);
Route::get('/vendeurs/classement-performance', [VendeurController::class, 'classementPerformance']);
Route::get('/vendeurs/statistiques-agence', [VendeurController::class, 'statistiquesParAgence']);
Route::get('/vendeurs/recherche', [VendeurController::class, 'rechercher']);
Route::post('/vendeurs/import', [VendeurController::class, 'importer']);
Route::patch('/vendeurs/{vendeur}/toggle-statut', [VendeurController::class, 'toggleStatut']);
Route::get('/vendeurs/{vendeur}/historique-ventes', [VendeurController::class, 'historiqueVentes']);

// Routes pour les commissions
Route::prefix('commissions')->group(function () {
    Route::get('/vendeur/{vendeur}', [CommissionController::class, 'calculerCommissionsVendeur']);
    Route::get('/commercial/{commercial}', [CommissionController::class, 'calculerCommissionsCommercial']);
    Route::get('/vendeurs', [CommissionController::class, 'calculerCommissionsTousVendeurs']);
    Route::get('/commerciaux', [CommissionController::class, 'calculerCommissionsTousCommerciaux']);
    Route::get('/vendeur/{vendeur}/bonus', [CommissionController::class, 'calculerCommissionsAvecBonus']);
    Route::get('/rapport', [CommissionController::class, 'genererRapportCommissions']);
    Route::get('/par-agence', [CommissionController::class, 'commissionsParAgence']);
    Route::get('/par-zone', [CommissionController::class, 'commissionsParZone']);
    Route::get('/export/pdf', [CommissionController::class, 'exporterRapportPDF']);
    Route::get('/export/csv', [CommissionController::class, 'exporterRapportCSV']);
    Route::get('/statistiques', [CommissionController::class, 'statistiquesGlobales']);
});


Route::prefix('chiffre-affaire')->group(function () {
    Route::get('/analyser', [ChiffresAffairesController::class, 'analyser']);
    Route::get('/pdf', [ChiffresAffairesController::class, 'exportPDF']);
    Route::get('/export/{format}', [ChiffresAffairesController::class, 'export']);
});


Route::prefix('articles')->group(function () {
    Route::get('/', [ArticleController::class, 'index']);
    Route::get('/categorie/{categorie}', [ArticleController::class, 'articlesByCategorie']);
    Route::post('/generer-compte', [ArticleController::class, 'genererCompte']);
    Route::post('/generer-code', [ArticleController::class, 'genererCodeArticle']);
    Route::post('/', [ArticleController::class, 'store']);
    Route::put('/{article}', [ArticleController::class, 'update']);
    Route::delete('/{article}', [ArticleController::class, 'destroy']);
    Route::get('/export/{format}', [ArticleController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/{article}/pdf', [ArticleController::class, 'pdf']);
    Route::get('/{article}/sync-info', [ArticleController::class, 'getSyncInfo']);
});


// Routes pour les entrées de stock
Route::prefix('entrees-stock')->group(function () {
    Route::get('/', [EntreeStockController::class, 'index']);
    Route::post('/', [EntreeStockController::class, 'store']);
    Route::get('/en-attente', [EntreeStockController::class, 'enAttente']);
    Route::get('/validees', [EntreeStockController::class, 'validees']);
    Route::get('/rejetees', [EntreeStockController::class, 'rejetees']);
    Route::get('/motif-options', [EntreeStockController::class, 'getMotifOptions']);
    Route::get('/productions-approvisionnement', [EntreeStockController::class, 'getProductionsApprovisionnement']);
    Route::post('/deduire-production', [EntreeStockController::class, 'deduireQuantiteProduction']);
    Route::get('/generer-numero', [EntreeStockController::class, 'genererNumero']);
    Route::get('/export/{format}', [EntreeStockController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/{entree_stock}', [EntreeStockController::class, 'show']);
    Route::put('/{entree_stock}', [EntreeStockController::class, 'update']);
    Route::delete('/{entree_stock}', [EntreeStockController::class, 'destroy']);
    Route::post('/{entree_stock}/valider', [EntreeStockController::class, 'valider']);
    Route::post('/{entree_stock}/rejeter', [EntreeStockController::class, 'rejeter']);
    Route::get('/{entree_stock}/pdf', [EntreeStockController::class, 'pdf']);
});


Route::prefix('sorties-stock')->group(function () {
    Route::get('/', [SortieStockController::class, 'index']);
    Route::post('/', [SortieStockController::class, 'store']);
    Route::get('/motif-options', [SortieStockController::class, 'getMotifOptions']);
    Route::get('/generer-numero', [SortieStockController::class, 'genererNumero']);
    Route::get('/entrepots-avec-stock', [SortieStockController::class, 'getEntrepotsAvecStock']);
    Route::get('/articles-par-entrepot/{entrepotId}', [SortieStockController::class, 'getArticlesParEntrepot']);
    Route::get('/export/{format}', [SortieStockController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::put('/{sortie_stock}', [SortieStockController::class, 'update']);
    Route::delete('/{sortie_stock}', [SortieStockController::class, 'destroy']);
    Route::post('/{sortie_stock}/valider', [SortieStockController::class, 'valider']);
    Route::post('/{sortie_stock}/rejeter', [SortieStockController::class, 'rejeter']);
    Route::get('/{sortie_stock}/pdf', [SortieStockController::class, 'pdf']);
});


// Route pour la liste des mouvements entrée/sortie
Route::get('liste-mouvements-stock', function () {
    return Inertia::render('viewsExSafe/ListeMouvementsEntreeSortieStock');
})->name('liste-mouvements-stock');

Route::get('/mouvements-stock', [MouvementStockController::class, 'index']);
Route::get('/mouvements-stock/export/{format}', [MouvementStockController::class, 'export'])
    ->where('format', 'pdf|csv|txt');
Route::get('/mouvements-stock/fiche-pdf', [MouvementStockController::class, 'fichePdf']);


Route::prefix('vente-articles')->group(function () {
    Route::get('/', [FactureVenteDirectController::class, 'index']);
    Route::post('/', [FactureVenteDirectController::class, 'store']);
    Route::put('/{article}', [FactureVenteDirectController::class, 'update']);
    Route::delete('/{article}', [FactureVenteDirectController::class, 'destroy']);
    Route::get('/export/{format}', [FactureVenteDirectController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
});

// Routes pour les proformas
Route::prefix('proforma')->group(function () {
    Route::get('/', [ProformaController::class, 'index']);
    Route::post('/', [ProformaController::class, 'store']);
    Route::get('/{facture}', [ProformaController::class, 'show']);
    Route::put('/{facture}', [ProformaController::class, 'update']);
    Route::post('/{proforma}/confirmer', [ProformaController::class, 'confirmer']);
    Route::get('/{proforma}/imprimer', [ProformaController::class, 'imprimer']);
    Route::put('/{facture}/valider', [ProformaController::class, 'valider']);
    Route::put('/{facture}/annuler', [ProformaController::class, 'annuler']);
});

// Route pour la consultation des proformas
Route::get('consultation-proforma', function () {
    return Inertia::render('viewsExSafe/ConsultProforma');
})->name('consultation-proforma');

// API pour les agences
Route::prefix('api/agences')->group(function () {
    Route::get('/', [AgenceController::class, 'index']);
    Route::post('/', [AgenceController::class, 'store']);
    Route::put('/{agence}', [AgenceController::class, 'update']);
    Route::delete('/{agence}', [AgenceController::class, 'destroy']);
    Route::get('/export', [AgenceController::class, 'export']);
});

// API pour les villes
Route::prefix('api/villes')->group(function () {
    Route::get('/', [VilleController::class, 'index']);
    Route::post('/', [VilleController::class, 'store']);
    Route::get('/statistiques', [VilleController::class, 'statistiques']);
    Route::get('/autocomplete', [VilleController::class, 'autocomplete']);
    Route::get('/pays', [VilleController::class, 'pays']);
    Route::get('/export', [VilleController::class, 'export']);
    Route::get('/{ville}', [VilleController::class, 'show']);
    Route::put('/{ville}', [VilleController::class, 'update']);
    Route::delete('/{ville}', [VilleController::class, 'destroy']);
});

// API pour les catégories d'articles
Route::prefix('api/categories')->group(function () {
    Route::get('/', [CategorieArticleController::class, 'index']);
    Route::get('/types-elements', [CategorieArticleController::class, 'getTypesElements']);
    Route::get('/utilisateurs', [CategorieArticleController::class, 'getUtilisateurs']);
    Route::post('/generer-code', [CategorieArticleController::class, 'genererCodeCategorie']);
    Route::post('/', [CategorieArticleController::class, 'store']);
    Route::put('/{categorie}', [CategorieArticleController::class, 'update']);
    Route::delete('/{categorie}', [CategorieArticleController::class, 'destroy']);
    Route::get('/export/{format}', [CategorieArticleController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/{categorie}/sync-info', [CategorieArticleController::class, 'getSyncInfo']);
});

// API pour la consultation des proformas
Route::prefix('api/proformas')->group(function () {
    Route::get('/consultation', [ProformaController::class, 'consultation']);
    Route::get('/stats', [ProformaController::class, 'stats']);
    Route::get('/agences', [ProformaController::class, 'getAgences']);
    Route::get('/taux-tva', [ProformaController::class, 'getTauxTVA']);
    Route::get('/taux-remise', [ProformaController::class, 'getTauxRemise']);
    Route::get('/modes-paiement', [ProformaController::class, 'getModesPaiement']);
    Route::get('/articles', [ProformaController::class, 'getArticles']);
    Route::get('/clients', [ProformaController::class, 'getClients']);
    Route::get('/commerciaux', [ProformaController::class, 'getCommerciaux']);
    Route::get('/vendeurs', [ProformaController::class, 'getVendeurs']);
    Route::get('/codes-factures', [ProformaController::class, 'getCodesFactures']);
    Route::get('/{proforma}/commentaire-impression', [ProformaController::class, 'getCommentaireImpression']);
    Route::put('/{proforma}/commentaire-impression', [ProformaController::class, 'updateCommentaireImpression']);
});

// Route pour le PDF de liste des proformas
Route::get('proformas/liste/pdf', [ProformaController::class, 'pdfListe']);


Route::prefix('factures')->group(function () {
    Route::get('/', [FactureVenteDirectController::class, 'listFactures']);
    Route::get('/recherche', [FactureVenteDirectController::class, 'recherche']);
    Route::get('/generer-code', [FactureVenteDirectController::class, 'genererCode']);
    Route::get('/liste/pdf', [FactureVenteDirectController::class, 'pdfListe']);
    Route::get('/{facture}/pdf', [FactureVenteDirectController::class, 'pdf']);
    Route::put('/{facture}/commentaire-impression', [FactureVenteDirectController::class, 'updateCommentaireImpression']);
    Route::post('/{facture}/annuler', [FactureVenteDirectController::class, 'annuler']);
    Route::post('/{facture}/confirmer', [FactureVenteDirectController::class, 'confirmer']);
    Route::post('/{facture}/valider', [FactureVenteDirectController::class, 'valider']);
    Route::put('/{facture}/modifier-brouillon', [FactureVenteDirectController::class, 'updateDraft']);
    Route::put('/{article}', [FactureVenteDirectController::class, 'update']);
    Route::get('/{facture}', [FactureVenteDirectController::class, 'showFacture']);
});

// Routes pour les créances (factures vente directe - ancien système)
Route::prefix('factures-vente-direct')->group(function () {
    Route::get('/creances', [FactureVenteDirectController::class, 'creances']);
    Route::post('/paiement', [FactureVenteDirectController::class, 'paiement']);
    Route::get('/creances/export', [FactureVenteDirectController::class, 'exportCreances']);
});

// Route API pour le tableau de bord vendeur
Route::prefix('api/vendeur')->group(function () {
    Route::get('/dashboard', [VendeurDashboardController::class, 'index']);
});

// Routes pour les écritures comptables
Route::prefix('ecritures-comptables')->group(function () {
    Route::get('/', [EcritureComptableController::class, 'index']);
    Route::get('/production', [EcritureComptableController::class, 'getEcrituresProduction']);
    Route::get('/achat-mp', [EcritureComptableController::class, 'getEcrituresAchatMP']);
    Route::get('/consommation-production', [EcritureComptableController::class, 'getEcrituresConsommationProduction']);
    Route::get('/sorties-ponctuelles', [EcritureComptableController::class, 'getEcrituresSortiesPonctuelles']);
    Route::post('/regenerer', [EcritureComptableController::class, 'regenererEcritures']);
    Route::get('/solde', [EcritureComptableController::class, 'getSoldeCompte']);
    Route::get('/grand-livre', [EcritureComptableController::class, 'getGrandLivre']);
    Route::get('/{ecritureComptable}', [EcritureComptableController::class, 'show']);
});

// Routes pour le plan comptable
Route::prefix('plan-comptable')->group(function () {
    Route::get('/actif', [PlanComptableController::class, 'getActif']);
    Route::get('/comptes', [PlanComptableController::class, 'getComptes']);
});

// Routes pour la comptabilisation
Route::prefix('comptabilite')->group(function () {
    Route::get('/regles', [ComptabilisationController::class, 'getRegles']);
    Route::post('/regles', [ComptabilisationController::class, 'saveRegles']);
    Route::post('/generer-compte-client', [ComptabilisationController::class, 'genererCompteClient']);
    Route::post('/generer-code-commercial', [ComptabilisationController::class, 'genererCodeCommercial']);
    Route::post('/generer-code-vendeur', [ComptabilisationController::class, 'genererCodeVendeur']);
    Route::post('/mettre-a-jour-tous-comptes', [ComptabilisationController::class, 'mettreAJourTousComptes']);
});

// Routes pour la gestion des comptes standards
Route::prefix('comptes-standards')->group(function () {
    Route::get('/', [CompteStandardController::class, 'index']);
    Route::post('/', [CompteStandardController::class, 'store']);
    Route::put('/{id}', [CompteStandardController::class, 'update']);
    Route::delete('/{id}', [CompteStandardController::class, 'destroy']);
    Route::get('/types', [CompteStandardController::class, 'getTypes']);
    Route::get('/parents', [CompteStandardController::class, 'getComptesParents']);
});

// Routes pour l'inventaire
Route::get('saisie-inventaire', function () {
    return Inertia::render('viewsExSafe/SaisieInventaire');
})->name('saisie-inventaire');

Route::get('liste-inventaires', function () {
    return Inertia::render('viewsExSafe/ListeInventaires');
})->name('liste-inventaires');

Route::prefix('inventaire')->group(function () {
    Route::get('/', [InventaireController::class, 'index']);
    Route::get('/liste', [InventaireController::class, 'liste']);
    Route::get('/{id}', [InventaireController::class, 'show']);
    Route::post('/valider', [InventaireController::class, 'valider']);
    Route::get('/statistiques', [InventaireController::class, 'statistiques']);
    Route::get('/{id}/export/pdf', [InventaireController::class, 'exporterPDF']);
    Route::post('/exporter', [InventaireController::class, 'exporter']);
});

// Routes pour les stocks par entrepôt
Route::get('stocks-par-entrepot', function () {
    return Inertia::render('viewsExSafe/StocksParEntrepot');
})->name('stocks-par-entrepot');

Route::get('alertes-stock', function () {
    return Inertia::render('viewsExSafe/AlertesStock');
})->name('alertes-stock');

Route::get('suivi-des-articles', function () {
    return Inertia::render('viewsExSafe/SuiviDesArticles');
})->name('suivi-des-articles');

// Routes pour le chiffre mensuel comptable
Route::prefix('chiffre-mensuel-comptable')->group(function () {
    Route::get('/indicateurs', [ChiffreMensuelComptableController::class, 'indicateurs']);
    Route::get('/repartition', [ChiffreMensuelComptableController::class, 'repartition']);
    Route::get('/top-clients', [ChiffreMensuelComptableController::class, 'topClients']);
    Route::get('/ecritures', [ChiffreMensuelComptableController::class, 'ecritures']);
    Route::get('/evolution', [ChiffreMensuelComptableController::class, 'evolution']);
});

// Routes pour le suivi des échéances
Route::prefix('echeances')->group(function () {
    Route::get('/', [FactureVenteDirectController::class, 'getEcheances']);
    Route::get('/clients', [FactureVenteDirectController::class, 'getClientsEcheances']);
    Route::get('/paiements', [FactureVenteDirectController::class, 'getPaiementsEcheances']);
    Route::get('/alertes', [FactureVenteDirectController::class, 'getAlertes']);
    Route::post('/{id}/rappel', [FactureVenteDirectController::class, 'envoyerRappel']);
    Route::post('/{id}/relance', [FactureVenteDirectController::class, 'envoyerRelance']);
    Route::post('/{id}/recouvrement', [FactureVenteDirectController::class, 'miseEnRecouvrement']);
    Route::put('/{id}/modifier', [FactureVenteDirectController::class, 'modifierEcheance']);
});

// Route pour la vue suivi des échéances
Route::get('gestion-creances', function () {
    return Inertia::render('viewsExSafe/GestionCreances');
})->middleware('auth')->name('gestion-creances');

// Route pour la saisie manuelle de créances
Route::get('saisie-creance-manuelle', function () {
    return Inertia::render('viewsExSafe/SaisieCreanceManuelle');
})->middleware('auth')->name('saisie-creance-manuelle');

Route::get('taux-remise', function () {
    return Inertia::render('viewsExSafe/ListeTauxRemise');
})->name('taux-remise');

// Routes pour les matières premières
Route::prefix('matieres-premieres')->group(function () {
    Route::get('/', [MatierePremiereController::class, 'index']);
    Route::post('/', [MatierePremiereController::class, 'store']);
    Route::get('/{matierePremiere}', [MatierePremiereController::class, 'show']);
    Route::put('/{matierePremiere}', [MatierePremiereController::class, 'update']);
    Route::delete('/{matierePremiere}', [MatierePremiereController::class, 'destroy']);
    Route::get('/{matierePremiere}/series', [MatierePremiereController::class, 'getSeries']);
    Route::get('/{matierePremiere}/mouvements', [MatierePremiereController::class, 'getMouvements']);
    Route::get('/export/{format}', [MatierePremiereController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
});

// Routes pour les séries/lots
Route::prefix('series')->group(function () {
    Route::get('/', [SerieLotController::class, 'index']);
    Route::post('/', [SerieLotController::class, 'store']);
    Route::get('/{serieLot}', [SerieLotController::class, 'show']);
    Route::put('/{serieLot}', [SerieLotController::class, 'update']);
    Route::delete('/{serieLot}', [SerieLotController::class, 'destroy']);
    Route::get('/{serieLot}/mouvements', [SerieLotController::class, 'getMouvements']);
    Route::get('/export/{format}', [SerieLotController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
});

// Routes pour les ordres de production
Route::prefix('ordres-production')->group(function () {
    Route::get('/', [OrdreProductionController::class, 'index']);
    Route::post('/', [OrdreProductionController::class, 'store']);
    Route::get('/{ordreProduction}', [OrdreProductionController::class, 'show']);
    Route::put('/{ordreProduction}', [OrdreProductionController::class, 'update']);
    Route::delete('/{ordreProduction}', [OrdreProductionController::class, 'destroy']);
    Route::post('/{ordreProduction}/demarrer', [OrdreProductionController::class, 'demarrer']);
    Route::post('/{ordreProduction}/terminer', [OrdreProductionController::class, 'terminer']);
    Route::get('/produits', [OrdreProductionController::class, 'getProduits']);
    Route::get('/matieres-premieres', [OrdreProductionController::class, 'getMatieresPremieres']);
    Route::get('/export/{format}', [OrdreProductionController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
});

// Route pour obtenir les produits (alias pour les ordres de production)
Route::get('/produits', [OrdreProductionController::class, 'getProduits']);



// Routes pour les catégories de matières premières
Route::prefix('categories-mp')->group(function () {
    Route::get('/', [CategorieMPController::class, 'index']);
    Route::post('/', [CategorieMPController::class, 'store']);
    Route::get('/{categorieMP}', [CategorieMPController::class, 'show']);
    Route::put('/{categorieMP}', [CategorieMPController::class, 'update']);
    Route::delete('/{categorieMP}', [CategorieMPController::class, 'destroy']);
    Route::get('/export/{format}', [CategorieMPController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/categories-parentes', [CategorieMPController::class, 'getCategoriesParentes']);
    Route::get('/utilisateurs', [CategorieMPController::class, 'getUtilisateurs']);
    Route::get('/statistiques', [CategorieMPController::class, 'getStatistiques']);
    Route::get('/recherche', [CategorieMPController::class, 'rechercher']);
    Route::get('/generer-code', [CategorieMPController::class, 'genererCode']);
});

// Routes pour les catégories de marchandises
Route::prefix('categories-marchandises')->group(function () {
    Route::get('/', [CategorieMarchandiseController::class, 'index']);
    Route::post('/', [CategorieMarchandiseController::class, 'store']);
    Route::get('/{categorieMarchandise}', [CategorieMarchandiseController::class, 'show']);
    Route::put('/{categorieMarchandise}', [CategorieMarchandiseController::class, 'update']);
    Route::delete('/{categorieMarchandise}', [CategorieMarchandiseController::class, 'destroy']);
    Route::get('/export/{format}', [CategorieMarchandiseController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/categories-parentes', [CategorieMarchandiseController::class, 'categoriesParentes']);
    Route::get('/utilisateurs', [CategorieMarchandiseController::class, 'getUtilisateurs']);
    Route::get('/statistiques', [CategorieMarchandiseController::class, 'getStatistiques']);
    Route::get('/recherche', [CategorieMarchandiseController::class, 'rechercher']);
    Route::get('/generer-code', [CategorieMarchandiseController::class, 'genererCode']);
});

// Routes pour les marchandises
Route::prefix('marchandises')->group(function () {
    Route::get('/', [MarchandiseController::class, 'index']);
    Route::post('/', [MarchandiseController::class, 'store']);
    Route::get('/{marchandise}', [MarchandiseController::class, 'show']);
    Route::put('/{marchandise}', [MarchandiseController::class, 'update']);
    Route::delete('/{marchandise}', [MarchandiseController::class, 'destroy']);
    Route::get('/export/{format}', [MarchandiseController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/categories', [MarchandiseController::class, 'getCategories']);
    Route::get('/utilisateurs', [MarchandiseController::class, 'getUtilisateurs']);
    Route::get('/statistiques', [MarchandiseController::class, 'getStatistiques']);
    Route::get('/recherche', [MarchandiseController::class, 'rechercher']);
    Route::get('/generer-code', [MarchandiseController::class, 'genererCode']);
});

// Routes pour les sorties de stock MP
Route::prefix('sorties-stock-mp')->group(function () {
    Route::get('/', [SortieStockMPController::class, 'index']);
    Route::get('/{sortieStockMP}', [SortieStockMPController::class, 'show']);
    Route::post('/', [SortieStockMPController::class, 'store']);
    Route::put('/{sortieStockMP}', [SortieStockMPController::class, 'update']);
    Route::delete('/{sortieStockMP}', [SortieStockMPController::class, 'destroy']);
    Route::get('/export/{format}', [SortieStockMPController::class, 'export']);
});

// Route pour obtenir le token CSRF
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
});

// API pour les utilisateurs
Route::get('/api/utilisateurs', [CategorieMPController::class, 'getUtilisateurs']);

// API pour les taux de TVA
Route::get('/api/taux-tva', [TauxTvaController::class, 'index']);

// API pour les stocks par entrepôt
Route::prefix('api/stock-movements')->middleware('auth')->group(function () {
    Route::get('/filter-options', [SuiviArticlesController::class, 'getFilterOptions']);
    Route::get('/', [SuiviArticlesController::class, 'index']);
    Route::get('/export-pdf', [SuiviArticlesController::class, 'exportPdf']);
});

Route::prefix('api/stocks-par-entrepot')->group(function () {
    Route::get('/', [StockParEntrepotController::class, 'index']);
    Route::get('/statistiques', [StockParEntrepotController::class, 'statistiques']);
    Route::get('/alertes', [StockParEntrepotController::class, 'alertes']);
    Route::get('/export/{format}', [StockParEntrepotController::class, 'export'])
        ->where('format', 'pdf|csv|txt');
    Route::get('/filter-options', [StockParEntrepotController::class, 'getFilterOptions']);
    Route::post('/synchroniser', [StockParEntrepotController::class, 'synchroniser']);
    Route::post('/envoyer-alertes', [StockParEntrepotController::class, 'envoyerAlertesEmail']);
    Route::get('/{id}', [StockParEntrepotController::class, 'show']);
    Route::put('/{id}', [StockParEntrepotController::class, 'update']);
    Route::get('/{id}/mouvements/export-pdf', [StockParEntrepotController::class, 'exporterMouvementsStockPDF']);
    Route::get('/{id}/mouvements', [StockParEntrepotController::class, 'mouvements']);
});

// Route pour récupérer les articles par agence (pour FactureVenteDirect)
Route::get('/stock-par-agence/{agenceId}/articles', [StockParEntrepotController::class, 'getArticlesParAgence']);
Route::get('/stocks-par-agence/{articleId}/{agenceId}', [StockParEntrepotController::class, 'getStockParArticleEtAgence']);
Route::get('/stocks-par-entrepot/par-agence', [StockParEntrepotController::class, 'getStocksMultiplesParAgence']);



// API pour les utilisateurs
Route::get('/api/utilisateurs', function () {
    return response()->json(\App\Models\User::select('id', 'name')->get());
});

// API pour la recherche de références de documents (auto-suggestion)
Route::get('/api/documents/search', [App\Http\Controllers\DocumentReferenceController::class, 'search']);

// API pour les catégories MP
Route::prefix('api/categories-mp')->group(function () {
    Route::get('/generer-code', [CategorieMPController::class, 'genererCode']);
    Route::get('/prochain-compte-comptable', [CategorieMPController::class, 'prochainCompteComptable']);
    Route::get('/debug', function () {
        return response()->json([
            'categories' => \App\Models\CategorieMP::all(),
            'count' => \App\Models\CategorieMP::count()
        ]);
    });
});

// API pour les statistiques de synchronisation
Route::prefix('api/sync')->group(function () {
    Route::get('/stats', function () {
        $syncService = new \App\Services\CategorieSyncService();
        return response()->json($syncService->getSyncStats());
    });

    Route::post('/sync-all', function () {
        $syncService = new \App\Services\CategorieSyncService();
        $results = [
            'mp' => $syncService->syncAllCategoriesMP(),
            'marchandises' => $syncService->syncAllCategoriesMarchandises()
        ];
        return response()->json($results);
    });

    Route::post('/cleanup', function () {
        $syncService = new \App\Services\CategorieSyncService();
        $results = $syncService->cleanupOrphanedCategories();
        return response()->json($results);
    });
});

// API pour les catégories de marchandises
Route::prefix('api/categories-marchandises')->group(function () {
    Route::get('/generer-code', [CategorieMarchandiseController::class, 'genererCode']);
    Route::get('/prochain-compte-comptable', [CategorieMarchandiseController::class, 'prochainCompteComptable']);
    Route::get('/categories-parentes', [CategorieMarchandiseController::class, 'categoriesParentes']);
    Route::put('/{id}/toggle-actif', [CategorieMarchandiseController::class, 'toggleActif']);
});

// API pour les matières premières
Route::prefix('api/matieres-premieres')->group(function () {
    Route::get('/generer-code', [MatierePremiereController::class, 'genererCode']);
});

// API pour les marchandises
Route::prefix('api/marchandises')->group(function () {
    Route::get('/generer-code', [MarchandiseController::class, 'genererCode']);
    Route::get('/categories', [MarchandiseController::class, 'getCategories']);
    Route::get('/utilisateurs', [MarchandiseController::class, 'getUtilisateurs']);
    Route::get('/statistiques', [MarchandiseController::class, 'getStatistiques']);
    Route::get('/rechercher', [MarchandiseController::class, 'rechercher']);
});

// API pour les ordres de production MP
Route::prefix('api/ordres-production-mp')->group(function () {
    Route::get('/', [OrdreProductionMPController::class, 'index']);
    Route::post('/', [OrdreProductionMPController::class, 'store']);
    Route::get('/generer-code', [OrdreProductionMPController::class, 'genererCode']);
    Route::get('/matieres-premieres', [OrdreProductionMPController::class, 'getMatieresPremieres']);
    Route::get('/composants', [OrdreProductionMPController::class, 'getComposants']);
    Route::get('/utilisateurs', [OrdreProductionMPController::class, 'getUtilisateurs']);
    Route::get('/{id}', [OrdreProductionMPController::class, 'show']);
    Route::put('/{id}', [OrdreProductionMPController::class, 'update']);
    Route::delete('/{id}', [OrdreProductionMPController::class, 'destroy']);
    Route::post('/{id}/demarrer', [OrdreProductionMPController::class, 'demarrer']);
    Route::post('/{id}/terminer', [OrdreProductionMPController::class, 'terminer']);
});

// API pour les ordres de production Marchandise
Route::prefix('api/ordres-production-marchandise')->group(function () {
    Route::get('/', [OrdreProductionMarchandiseController::class, 'index']);
    Route::post('/', [OrdreProductionMarchandiseController::class, 'store']);
    Route::get('/generer-code', [OrdreProductionMarchandiseController::class, 'genererNumero']);
    Route::get('/marchandises', [OrdreProductionMarchandiseController::class, 'getMarchandises']);
    Route::get('/matieres-premieres', [OrdreProductionMarchandiseController::class, 'getMatieresPremieres']);
    Route::get('/responsables', [OrdreProductionMarchandiseController::class, 'getResponsables']);
    Route::get('/statistiques', [OrdreProductionMarchandiseController::class, 'statistiques']);
    Route::get('/export', [OrdreProductionMarchandiseController::class, 'export']);
    Route::get('/{id}', [OrdreProductionMarchandiseController::class, 'show']);
    Route::put('/{id}', [OrdreProductionMarchandiseController::class, 'update']);
    Route::delete('/{id}', [OrdreProductionMarchandiseController::class, 'destroy']);
    Route::post('/{id}/demarrer', [OrdreProductionMarchandiseController::class, 'demarrer']);
    Route::post('/{id}/terminer', [OrdreProductionMarchandiseController::class, 'terminer']);
    Route::post('/{id}/annuler', [OrdreProductionMarchandiseController::class, 'annuler']);
    Route::post('/{id}/reprendre', [OrdreProductionMarchandiseController::class, 'reprendre']);
});

// API pour les productions de matières premières
Route::prefix('api/productions-mp')->group(function () {
    Route::get('/', [MatierePremiereProduiteController::class, 'index']);
    Route::get('/statistiques', [MatierePremiereProduiteController::class, 'statistiques']);
    Route::get('/export', [MatierePremiereProduiteController::class, 'export']);
});

// API pour les matières premières
Route::prefix('api/matieres-premieres')->group(function () {
    Route::get('/', [MatierePremiereController::class, 'index']);
    Route::get('/{id}', [MatierePremiereController::class, 'show']);
    Route::post('/', [MatierePremiereController::class, 'store']);
    Route::put('/{id}', [MatierePremiereController::class, 'update']);
    Route::delete('/{id}', [MatierePremiereController::class, 'destroy']);
    Route::get('/generer-code', [MatierePremiereController::class, 'genererCode']);
    Route::get('/categories', [MatierePremiereController::class, 'getCategories']);
    Route::get('/responsables', [MatierePremiereController::class, 'getResponsables']);
    Route::get('/statistiques', [MatierePremiereController::class, 'statistiques']);
    Route::get('/export', [MatierePremiereController::class, 'export']);
});

// API pour les marchandises
Route::prefix('api/marchandises')->group(function () {
    Route::get('/', [MarchandiseController::class, 'index']);
    Route::get('/{id}', [MarchandiseController::class, 'show']);
    Route::post('/', [MarchandiseController::class, 'store']);
    Route::put('/{id}', [MarchandiseController::class, 'update']);
    Route::delete('/{id}', [MarchandiseController::class, 'destroy']);
    Route::get('/generer-code', [MarchandiseController::class, 'genererCode']);
    Route::get('/categories', [MarchandiseController::class, 'getCategories']);
    Route::get('/responsables', [MarchandiseController::class, 'getResponsables']);
    Route::get('/statistiques', [MarchandiseController::class, 'statistiques']);
    Route::get('/export', [MarchandiseController::class, 'export']);
});

// API pour les productions de marchandises
Route::prefix('api/productions-marchandise')->group(function () {
    Route::get('/', [MarchandiseProduiteController::class, 'index']);
    Route::get('/{id}', [MarchandiseProduiteController::class, 'show']);
    Route::post('/', [MarchandiseProduiteController::class, 'store']);
    Route::put('/{id}', [MarchandiseProduiteController::class, 'update']);
    Route::delete('/{id}', [MarchandiseProduiteController::class, 'destroy']);
    Route::get('/statistiques', [MarchandiseProduiteController::class, 'statistiques']);
    Route::get('/export', [MarchandiseProduiteController::class, 'export']);
});

// API pour les écritures comptables de production MP
Route::prefix('api/ecritures-comptables-production-mp')->group(function () {
    Route::get('/', [EcritureComptableProductionController::class, 'indexMP']);
    Route::get('/{id}', [EcritureComptableProductionController::class, 'showMP']);
    Route::post('/', [EcritureComptableProductionController::class, 'storeMP']);
    Route::put('/{id}', [EcritureComptableProductionController::class, 'updateMP']);
    Route::delete('/{id}', [EcritureComptableProductionController::class, 'destroyMP']);
    Route::post('/{id}/valider', [EcritureComptableProductionController::class, 'validerMP']);
    Route::post('/{id}/annuler', [EcritureComptableProductionController::class, 'annulerMP']);
    Route::get('/statistiques', [EcritureComptableProductionController::class, 'statistiquesMP']);
    Route::get('/export', [EcritureComptableProductionController::class, 'exportMP']);
});

// API pour les écritures comptables de production Marchandise
Route::prefix('api/ecritures-comptables-production-marchandise')->group(function () {
    Route::get('/', [EcritureComptableProductionController::class, 'indexMarchandise']);
    Route::get('/{id}', [EcritureComptableProductionController::class, 'showMarchandise']);
    Route::post('/', [EcritureComptableProductionController::class, 'storeMarchandise']);
    Route::put('/{id}', [EcritureComptableProductionController::class, 'updateMarchandise']);
    Route::delete('/{id}', [EcritureComptableProductionController::class, 'destroyMarchandise']);
    Route::post('/{id}/valider', [EcritureComptableProductionController::class, 'validerMarchandise']);
    Route::post('/{id}/annuler', [EcritureComptableProductionController::class, 'annulerMarchandise']);
    Route::get('/statistiques', [EcritureComptableProductionController::class, 'statistiquesMarchandise']);
    Route::get('/export', [EcritureComptableProductionController::class, 'exportMarchandise']);
});

// API pour les écritures comptables de production (général)
Route::prefix('api/ecritures-comptables-production')->group(function () {
    Route::get('/', [EcritureComptableProductionController::class, 'index']);
    Route::get('/{id}', [EcritureComptableProductionController::class, 'show']);
    Route::post('/', [EcritureComptableProductionController::class, 'store']);
    Route::put('/{id}', [EcritureComptableProductionController::class, 'update']);
    Route::delete('/{id}', [EcritureComptableProductionController::class, 'destroy']);
    Route::post('/{id}/valider', [EcritureComptableProductionController::class, 'valider']);
    Route::post('/{id}/annuler', [EcritureComptableProductionController::class, 'annuler']);
    Route::post('/generer/{matierePremiereProduiteId}', [EcritureComptableProductionController::class, 'genererEcrituresProduction']);
    Route::get('/statistiques', [EcritureComptableProductionController::class, 'statistiques']);
    Route::get('/export', [EcritureComptableProductionController::class, 'export']);
});

// Routes pour les paramètres comptables MP
Route::prefix('parametres-comptables-mp')->group(function () {
    Route::get('/', [ParametreComptableMPController::class, 'index']);
    Route::post('/', [ParametreComptableMPController::class, 'store']);
    Route::put('/{parametreComptableMP}', [ParametreComptableMPController::class, 'update']);
    Route::get('/statistiques', [ParametreComptableMPController::class, 'getStatistiques']);
    Route::get('/comptes-manquants', [ParametreComptableMPController::class, 'getComptesManquants']);
    Route::post('/reinitialiser', [ParametreComptableMPController::class, 'reinitialiser']);
    Route::get('/valider', [ParametreComptableMPController::class, 'validerConfiguration']);
    Route::get('/export/{format}', [ParametreComptableMPController::class, 'export']);
    Route::get('/comptes-defaut', [ParametreComptableMPController::class, 'getComptesDefaut']);
    Route::get('/comptes-standards', [ParametreComptableMPController::class, 'getComptesStandards']);
    Route::post('/appliquer-comptes-defaut', [ParametreComptableMPController::class, 'appliquerComptesDefaut']);
});

// Route pour vérifier un compte
Route::get('/verifier-compte/{compte}', [ParametreComptableMPController::class, 'verifierCompte']);



// Routes pour les avoirs
Route::middleware('auth')->prefix('avoirs')->group(function () {
    Route::get('/', [AvoirController::class, 'index']);
    Route::post('/', [AvoirController::class, 'store']);
    Route::get('/statistiques', [AvoirController::class, 'statistiques']);
    Route::get('/liste/pdf', [AvoirController::class, 'pdfListe']);
    Route::get('/clients/{clientId}/factures', [AvoirController::class, 'facturesClient']);
    Route::get('/factures/{factureId}', [AvoirController::class, 'detailsFacture']);
    Route::get('/{id}/pdf', [AvoirController::class, 'pdf']);
    Route::get('/{id}', [AvoirController::class, 'show']);
    Route::put('/{id}', [AvoirController::class, 'update']);
    Route::put('/{id}/valider', [AvoirController::class, 'valider']);
    Route::post('/{id}/annuler', [AvoirController::class, 'annuler']);
});

// API pour la consultation des avoirs
Route::prefix('api/avoirs')->group(function () {
    Route::get('/consultation', [AvoirController::class, 'index']);
    Route::get('/stats', [AvoirController::class, 'statistiques']);
    Route::get('/{id}/pdf', [AvoirController::class, 'pdf']);
    Route::get('/{id}/commentaire-impression', [AvoirController::class, 'getCommentaireImpression']);
    Route::put('/{id}/commentaire-impression', [AvoirController::class, 'updateCommentaireImpression']);
});

// Routes pour les règlements (Gestion Financière)
Route::prefix('reglements')->group(function () {
    Route::get('/', [ReglementController::class, 'index']);
    Route::post('/', [ReglementController::class, 'store']);
    Route::get('/statistiques', [ReglementController::class, 'statistiques']);
    Route::get('/{reglement}', [ReglementController::class, 'show']);
    Route::put('/{reglement}', [ReglementController::class, 'update']);
    Route::delete('/{reglement}', [ReglementController::class, 'destroy']);
});

// API pour la consultation des règlements
Route::prefix('api/reglements')->group(function () {
    Route::get('/consultation', [ReglementController::class, 'index']);
    Route::get('/stats', [ReglementController::class, 'statistiques']);
});

// API pour les types d'avoir
Route::prefix('api/types-avoir')->group(function () {
    Route::get('/', [TypeAvoirController::class, 'index']);
    Route::get('/stats', [TypeAvoirController::class, 'getStatistiques']);
});

// API pour les taux de remise
Route::prefix('api/taux-remise')->group(function () {
    Route::get('/', [TauxRemiseController::class, 'index']);
    Route::get('/stats', [TauxRemiseController::class, 'getStatistiques']);
});

// Routes API pour l'autocomplétion des proformas
// NOTE: Ce groupe a été supprimé car il créait des conflits avec le groupe api/proformas défini plus haut (ligne 545)
// Toutes les routes sont maintenant gérées par ProformaController dans le premier groupe

// Routes pour les transporteurs
Route::prefix('transporteurs')->group(function () {
    Route::get('/', [TransporteurController::class, 'index']);
    Route::post('/', [TransporteurController::class, 'store']);
    Route::get('/statistiques', [TransporteurController::class, 'statistiques']);
    Route::get('/{transporteur}', [TransporteurController::class, 'show']);
    Route::put('/{transporteur}', [TransporteurController::class, 'update']);
    Route::delete('/{transporteur}', [TransporteurController::class, 'destroy']);
});

// Routes pour les bordereaux de livraison
Route::prefix('bordereaux-livraison')->group(function () {
    Route::get('/', [BordereauLivraisonController::class, 'index']);
    Route::post('/', [BordereauLivraisonController::class, 'store']);
    Route::get('/generer-numero', [BordereauLivraisonController::class, 'genererNumero']);
    Route::get('/verifier-numero', [BordereauLivraisonController::class, 'verifierNumero']);
    Route::get('/rechercher-documents', [BordereauLivraisonController::class, 'rechercherDocuments']);
    Route::get('/statistiques', [BordereauLivraisonController::class, 'statistiques']);
    Route::get('/bordereaux-valides', [BordereauLivraisonController::class, 'bordereauxValides']);
    Route::get('/liste/pdf', [BordereauLivraisonController::class, 'pdfListe']);
    Route::get('/{bordereau}/pdf', [BordereauLivraisonController::class, 'pdf']);
    Route::get('/{id}', [BordereauLivraisonController::class, 'show'])->where('id', '[0-9]+');
    Route::put('/{bordereau}/valider', [BordereauLivraisonController::class, 'valider']);
    Route::put('/{bordereau}/annuler', [BordereauLivraisonController::class, 'annuler']);
    Route::put('/{id}/marquer-livre', [BordereauLivraisonController::class, 'marquerLivre']);
});

// API pour les bordereaux de livraison
Route::prefix('api/bordereaux')->group(function () {
    Route::get('/{bordereau}/commentaire-impression', [BordereauLivraisonController::class, 'getCommentaireImpression']);
    Route::put('/{bordereau}/commentaire-impression', [BordereauLivraisonController::class, 'updateCommentaireImpression']);
});

// Routes pour les conversions bordereau → facture
Route::prefix('conversions-bordereau-facture')->group(function () {
    Route::get('/statistiques', [BordereauLivraisonController::class, 'statistiquesConversions']);
    Route::get('/bordereaux/pdf', [BordereauLivraisonController::class, 'pdfListe']);
    Route::get('/liste/pdf', [BordereauLivraisonController::class, 'pdfConversionsListe']);
    Route::get('/{id}', [BordereauLivraisonController::class, 'showConversion']);
    Route::get('/', [BordereauLivraisonController::class, 'conversions']);
    Route::post('/', [BordereauLivraisonController::class, 'convertirEnFacture']);
});

// Routes pour les articles
Route::prefix('articles')->group(function () {
    Route::get('/recherche', [ArticleController::class, 'recherche']);
});

// Route pour récupérer les articles par ville
Route::get('/articles-par-ville/{ville}', [ArticleController::class, 'getArticlesParVille']);

// Routes pour les livraisons
Route::prefix('livraisons')->group(function () {
    Route::get('/statistiques', [LivraisonController::class, 'statistiques']);
    Route::get('/', [LivraisonController::class, 'index']);
    Route::post('/', [LivraisonController::class, 'store']);
    Route::get('/liste/pdf', [LivraisonController::class, 'pdfListe']);
    Route::get('/{livraison}/pdf', [LivraisonController::class, 'pdf']);
    Route::get('/{livraison}', [LivraisonController::class, 'show']);
    Route::put('/{livraison}/commencer', [LivraisonController::class, 'commencer']);
    Route::put('/{livraison}/terminer', [LivraisonController::class, 'terminer']);
    Route::put('/{livraison}/annuler', [LivraisonController::class, 'annuler']);
});

// API pour les livraisons
Route::prefix('api/livraisons')->group(function () {
    Route::get('/{livraison}/commentaire-impression', [LivraisonController::class, 'getCommentaireImpression']);
    Route::put('/{livraison}/commentaire-impression', [LivraisonController::class, 'updateCommentaireImpression']);
});

// Routes pour les types d'avoir
Route::prefix('types-avoir')->group(function () {
    Route::get('/', [TypeAvoirController::class, 'index']);
    Route::post('/', [TypeAvoirController::class, 'store']);
    Route::get('/actifs', [TypeAvoirController::class, 'getActifs']);
    Route::get('/par-validation', [TypeAvoirController::class, 'getParValidation']);
    Route::get('/statistiques', [TypeAvoirController::class, 'getStatistiques']);
    Route::post('/generer-code', [TypeAvoirController::class, 'genererCode']);
    Route::get('/{typeAvoir}', [TypeAvoirController::class, 'show']);
    Route::put('/{typeAvoir}', [TypeAvoirController::class, 'update']);
    Route::delete('/{typeAvoir}', [TypeAvoirController::class, 'destroy']);
    Route::patch('/{typeAvoir}/toggle-statut', [TypeAvoirController::class, 'toggleStatut']);
});

// Routes pour les taux de remise
Route::prefix('taux-remise')->group(function () {
    Route::get('/', [TauxRemiseController::class, 'index']);
    Route::post('/', [TauxRemiseController::class, 'store']);
    Route::get('/actifs', [TauxRemiseController::class, 'getActifs']);
    Route::get('/par-type', [TauxRemiseController::class, 'getParType']);
    Route::get('/par-categorie', [TauxRemiseController::class, 'getParCategorie']);
    Route::get('/statistiques', [TauxRemiseController::class, 'getStatistiques']);
    Route::post('/calculer-remise', [TauxRemiseController::class, 'calculerRemise']);
    Route::post('/generer-code', [TauxRemiseController::class, 'genererCode']);
    Route::get('/{tauxRemise}', [TauxRemiseController::class, 'show']);
    Route::put('/{tauxRemise}', [TauxRemiseController::class, 'update']);
    Route::delete('/{tauxRemise}', [TauxRemiseController::class, 'destroy']);
    Route::patch('/{tauxRemise}/toggle-statut', [TauxRemiseController::class, 'toggleStatut']);
});

// Routes pour les caissiers
Route::prefix('caissiers')->group(function () {
    Route::get('/', [App\Http\Controllers\CaissierController::class, 'index']);
    Route::post('/', [App\Http\Controllers\CaissierController::class, 'store']);
    Route::get('/statistiques', [App\Http\Controllers\CaissierController::class, 'statistiques']);
    Route::get('/{caissier}', [App\Http\Controllers\CaissierController::class, 'show']);
    Route::put('/{caissier}', [App\Http\Controllers\CaissierController::class, 'update']);
    Route::delete('/{caissier}', [App\Http\Controllers\CaissierController::class, 'destroy']);
    Route::put('/{caissier}/suspendre', [App\Http\Controllers\CaissierController::class, 'suspendre']);
});

// Routes pour les magasiniers
Route::prefix('magasiniers')->group(function () {
    Route::get('/', [App\Http\Controllers\MagasinierController::class, 'index']);
    Route::post('/', [App\Http\Controllers\MagasinierController::class, 'store']);
    Route::get('/statistiques', [App\Http\Controllers\MagasinierController::class, 'statistiques']);
    Route::get('/{magasinier}', [App\Http\Controllers\MagasinierController::class, 'show']);
    Route::put('/{magasinier}', [App\Http\Controllers\MagasinierController::class, 'update']);
    Route::delete('/{magasinier}', [App\Http\Controllers\MagasinierController::class, 'destroy']);
    Route::put('/{magasinier}/suspendre', [App\Http\Controllers\MagasinierController::class, 'suspendre']);
});

// Route pour récupérer les agences (pour le formulaire caissiers)
Route::get('/agences', [App\Http\Controllers\CaissierController::class, 'agences']);

// Routes pour les caisses
Route::prefix('caisses')->group(function () {
    Route::get('/', [App\Http\Controllers\CaisseController::class, 'index']);
    Route::get('/actives', [App\Http\Controllers\CaisseController::class, 'caissesActives']);
    Route::post('/', [App\Http\Controllers\CaisseController::class, 'store']);
    Route::get('/statistiques', [App\Http\Controllers\CaisseController::class, 'statistiques']);
    Route::get('/agences', [App\Http\Controllers\CaisseController::class, 'agences']);
    Route::get('/caissiers', [App\Http\Controllers\CaisseController::class, 'caissiers']);
    Route::get('/{caisse}/historique', [App\Http\Controllers\CaisseController::class, 'historiqueMouvements']);
    Route::get('/{caisse}', [App\Http\Controllers\CaisseController::class, 'show']);
    Route::put('/{caisse}', [App\Http\Controllers\CaisseController::class, 'update']);
    Route::delete('/{caisse}', [App\Http\Controllers\CaisseController::class, 'destroy']);
});

// Routes pour les mouvements de caisse
Route::prefix('mouvements-caisse')->group(function () {
    Route::get('/', [App\Http\Controllers\MouvementCaisseController::class, 'index']);
    Route::get('/export/{format}', [App\Http\Controllers\MouvementCaisseController::class, 'export'])->name('mouvements-caisse.export');
    Route::post('/', [App\Http\Controllers\MouvementCaisseController::class, 'store']);
    Route::get('/statistiques', [App\Http\Controllers\MouvementCaisseController::class, 'statistiques']);
    Route::get('/documents-disponibles', [App\Http\Controllers\MouvementCaisseController::class, 'getDocumentsDisponibles']);
    Route::get('/{mouvement}/recu/pdf', [App\Http\Controllers\MouvementCaisseController::class, 'printRecu'])->name('mouvements-caisse.recu.pdf');
    Route::post('/{mouvement}/valider', [App\Http\Controllers\MouvementCaisseController::class, 'valider'])->name('mouvements-caisse.valider');
    Route::put('/{mouvement}', [App\Http\Controllers\MouvementCaisseController::class, 'update'])->name('mouvements-caisse.update');
    Route::patch('/{mouvement}', [App\Http\Controllers\MouvementCaisseController::class, 'update'])->name('mouvements-caisse.update');
    Route::get('/{mouvement}', [App\Http\Controllers\MouvementCaisseController::class, 'show']);

    // Routes spécifiques pour chaque type de mouvement
    Route::post('/avance', [App\Http\Controllers\MouvementCaisseController::class, 'storeAvance']);
    Route::post('/encaissement', [App\Http\Controllers\MouvementCaisseController::class, 'storeEncaissement']);
    Route::post('/decaissement', [App\Http\Controllers\MouvementCaisseController::class, 'storeDecaissement']);
    Route::post('/transfert', [App\Http\Controllers\MouvementCaisseController::class, 'storeTransfert']);
});

// Routes pour la clôture journalière
Route::get('/mouvements-journee', [App\Http\Controllers\MouvementCaisseController::class, 'mouvementsJournee']);
Route::get('/rapprochements-journee', [App\Http\Controllers\MouvementCaisseController::class, 'rapprochementsJournee']);
Route::get('/cloture-journee/statistiques', [App\Http\Controllers\MouvementCaisseController::class, 'statistiquesJournee']);
Route::get('/cloture-journee/statut', [App\Http\Controllers\MouvementCaisseController::class, 'statutCloture']);
Route::get('/cloture-journee/factures', [App\Http\Controllers\MouvementCaisseController::class, 'facturesJournee']);
Route::get('/cloture-journee/encaissements-par-mode', [App\Http\Controllers\MouvementCaisseController::class, 'encaissementsParMode']);
Route::get('/cloture-journee/decaissements-par-nature', [App\Http\Controllers\MouvementCaisseController::class, 'decaissementsParNature']);
Route::get('/cloture-journee/etat-synthese', [App\Http\Controllers\MouvementCaisseController::class, 'etatSynthese']);
Route::get('/cloture-journee/arrete-caisses', [App\Http\Controllers\MouvementCaisseController::class, 'arreteCaisses']);
Route::get('/cloture-journee/rapport-pdf', [App\Http\Controllers\MouvementCaisseController::class, 'genererRapportCloture']);
Route::post('/cloture-journaliere/ouvrir', [App\Http\Controllers\MouvementCaisseController::class, 'ouvrirCloture']);
Route::post('/cloture-journaliere/fermer', [App\Http\Controllers\MouvementCaisseController::class, 'fermerCloture']);
Route::get('/cloture-journee/detecter-ecarts', [App\Http\Controllers\MouvementCaisseController::class, 'detecterEcarts']);
Route::get('/cloture-journee/historique', [App\Http\Controllers\MouvementCaisseController::class, 'historiqueClotures']);
Route::post('/cloture-journaliere/valider', [App\Http\Controllers\MouvementCaisseController::class, 'validerCloture']);

// Route pour la gestion des mouvements de caisse
Route::get('gestion-mouvements-caisse', function () {
    return Inertia::render('viewsExSafe/GestionMouvementsCaisse');
})->name('gestion-mouvements-caisse');

// Routes pour la gestion des super utilisateurs (ROOT)
Route::prefix('super-utilisateurs')->group(function () {
    Route::get('/', [SuperUtilisateurController::class, 'index']); // Liste des super utilisateurs
    Route::post('/', [SuperUtilisateurController::class, 'store']); // Créer un super utilisateur
    Route::put('/{id}', [SuperUtilisateurController::class, 'update']); // Modifier un super utilisateur
    Route::delete('/{id}', [SuperUtilisateurController::class, 'destroy']); // Supprimer un super utilisateur
    Route::put('/{id}/password', [SuperUtilisateurController::class, 'updatePassword']); // Mettre à jour le mot de passe
    Route::get('/statistics', [SuperUtilisateurController::class, 'statistics']); // Statistiques
});

// Routes pour la gestion des autres utilisateurs (avec rôles personnalisés)
Route::prefix('autres-utilisateurs')->group(function () {
    Route::get('/', [\App\Http\Controllers\AutresUtilisateursController::class, 'index']); // Liste des utilisateurs
    Route::get('/roles', [\App\Http\Controllers\AutresUtilisateursController::class, 'getRoles']); // Liste des rôles existants
    Route::post('/', [\App\Http\Controllers\AutresUtilisateursController::class, 'store']); // Créer un utilisateur
    Route::get('/{id}', [\App\Http\Controllers\AutresUtilisateursController::class, 'show']); // Détails d'un utilisateur
    Route::put('/{id}', [\App\Http\Controllers\AutresUtilisateursController::class, 'update']); // Modifier un utilisateur
    Route::delete('/{id}', [\App\Http\Controllers\AutresUtilisateursController::class, 'destroy']); // Supprimer un utilisateur
});

// ==================== NOUVEAUX MODULES - DOCUMENTS SÉPARÉS ====================

// Routes pour les nouvelles factures (nouveau système)
Route::prefix('api/new-factures')->group(function () {
    Route::get('/', [\App\Http\Controllers\FactureController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\FactureController::class, 'store']);
    Route::get('/data', [\App\Http\Controllers\FactureController::class, 'getData']);
    Route::get('/statistiques', [\App\Http\Controllers\FactureController::class, 'statistiques']);
    Route::get('/{facture}/commentaire-impression', [\App\Http\Controllers\FactureController::class, 'getCommentaireImpression']);
    Route::put('/{facture}/commentaire-impression', [\App\Http\Controllers\FactureController::class, 'updateCommentaireImpression']);
    Route::get('/{facture}/pdf', [\App\Http\Controllers\FactureController::class, 'pdf']);
    Route::get('/{facture}', [\App\Http\Controllers\FactureController::class, 'show']);
    Route::put('/{facture}/valider', [\App\Http\Controllers\FactureController::class, 'valider']);
    Route::post('/{facture}/annuler', [\App\Http\Controllers\FactureController::class, 'annuler']);
});

// Routes pour les nouveaux proformas (nouveau système - à adapter)
Route::prefix('api/new-proformas')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProformaController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\ProformaController::class, 'store']);
    Route::get('/{proforma}', [\App\Http\Controllers\ProformaController::class, 'show']);
    Route::put('/{proforma}', [\App\Http\Controllers\ProformaController::class, 'update']);
    Route::put('/{proforma}/valider', [\App\Http\Controllers\ProformaController::class, 'valider']);
    Route::post('/{proforma}/annuler', [\App\Http\Controllers\ProformaController::class, 'annuler']);
    Route::post('/{proforma}/convertir-facture', [\App\Http\Controllers\ProformaController::class, 'convertirEnFacture']);
});

// Routes pour les bons de commande (nouveau système)
Route::prefix('api/bons-commande')->group(function () {
    Route::get('/', [\App\Http\Controllers\BonCommandeController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\BonCommandeController::class, 'store']);
    Route::get('/data', [\App\Http\Controllers\BonCommandeController::class, 'getData']);
    Route::get('/articles-par-agence', [\App\Http\Controllers\BonCommandeController::class, 'getArticlesParAgence']);
    Route::get('/statistiques', [\App\Http\Controllers\BonCommandeController::class, 'statistiques']);
    Route::get('/{bonCommande}', [\App\Http\Controllers\BonCommandeController::class, 'show']);
    Route::get('/{bonCommande}/pdf', [\App\Http\Controllers\BonCommandeController::class, 'pdf']);
    Route::get('/{bonCommande}/commentaire-impression', [\App\Http\Controllers\BonCommandeController::class, 'getCommentaireImpression']);
    Route::put('/{bonCommande}/commentaire-impression', [\App\Http\Controllers\BonCommandeController::class, 'updateCommentaireImpression']);
    Route::put('/{bonCommande}', [\App\Http\Controllers\BonCommandeController::class, 'update']);
    Route::put('/{bonCommande}/confirmer', [\App\Http\Controllers\BonCommandeController::class, 'confirmer']);
    Route::put('/{bonCommande}/valider', [\App\Http\Controllers\BonCommandeController::class, 'valider']);
    Route::post('/{bonCommande}/annuler', [\App\Http\Controllers\BonCommandeController::class, 'annuler']);
});

// Route pour le PDF de liste des bons de commande
Route::get('bons-commande/liste/pdf', [\App\Http\Controllers\BonCommandeController::class, 'pdfListe']);

// Duplication des documents commerciaux en conservant leur contenu et en recréant un brouillon numéroté.
Route::post('api/documents/{type}/{id}/dupliquer', \App\Http\Controllers\DocumentDuplicationController::class)
    ->where('type', 'facture|proforma|avoir|bon-commande')
    ->whereNumber('id');
