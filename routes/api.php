<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\BanqueController;
use App\Http\Controllers\CompteBancaireController;
use App\Http\Controllers\ConditionnementController;
use App\Http\Controllers\DatabaseBackupRestoreController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\OperationBancaireController;
use App\Http\Controllers\OrdreProductionController;
use App\Http\Controllers\ParametreComptableGesproController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/api/online-users', [\App\Http\Controllers\OnlineUserController::class, 'index'])->name('online-users.index');
    Route::get('/api/online-users/roles', [\App\Http\Controllers\OnlineUserController::class, 'roles'])->name('online-users.roles');
    Route::put('/api/online-users/roles', [\App\Http\Controllers\OnlineUserController::class, 'updateRoles'])->name('online-users.roles.update');
    Route::post('/api/presence', [\App\Http\Controllers\OnlineUserController::class, 'heartbeat'])->name('presence.heartbeat');
});

// Routes API pour le système de production unifié
Route::prefix('api/ordres-production')->group(function () {
    Route::get('/', [OrdreProductionController::class, 'index']);
    Route::post('/', [OrdreProductionController::class, 'store']);
    Route::get('/generer-numero', [OrdreProductionController::class, 'genererNumero']);
    Route::get('/statistiques', [OrdreProductionController::class, 'getStatistiques']);
    Route::get('/export/csv', [OrdreProductionController::class, 'exportCSV']);
    Route::get('/{id}', [OrdreProductionController::class, 'show']);
    Route::put('/{id}', [OrdreProductionController::class, 'update']);
    Route::delete('/{id}', [OrdreProductionController::class, 'destroy']);
    Route::get('/{id}/composants', [OrdreProductionController::class, 'getComposants']);
    Route::post('/{id}/demarrer', [OrdreProductionController::class, 'demarrer']);
    Route::post('/{id}/terminer', [OrdreProductionController::class, 'terminer']);
});

// Routes pour les productions
Route::prefix('api/productions')->group(function () {
    Route::get('/', [ProductionController::class, 'index']);
    Route::post('/', [ProductionController::class, 'store']);
    Route::get('/generer-numero', [ProductionController::class, 'genererNumero']);
    Route::get('/statistiques', [ProductionController::class, 'getStatistiques']);
    Route::get('/export/csv', [ProductionController::class, 'exportCSV']);
    Route::get('/{id}', [ProductionController::class, 'show']);
    Route::put('/{id}', [ProductionController::class, 'update']);
    Route::delete('/{id}', [ProductionController::class, 'destroy']);
});

Route::prefix('api/parametres-comptables-gespro')->group(function () {
    Route::get('/', [ParametreComptableGesproController::class, 'index']);
    Route::post('/', [ParametreComptableGesproController::class, 'store']);
    Route::get('/comptes-production', [ParametreComptableGesproController::class, 'getComptesProduction']);
    Route::get('/export', [ParametreComptableGesproController::class, 'export']);
    Route::post('/test', [ParametreComptableGesproController::class, 'tester']);
    Route::get('/categorie/{categorie}', [ParametreComptableGesproController::class, 'getParametresByCategorie']);
    Route::post('/sauvegarder', [ParametreComptableGesproController::class, 'sauvegarderParametres']);
    Route::post('/tester-configuration', [ParametreComptableGesproController::class, 'testerConfiguration']);
    Route::get('/{parametre}', [ParametreComptableGesproController::class, 'show']);
    Route::put('/{parametre}', [ParametreComptableGesproController::class, 'update']);
    Route::delete('/{parametre}', [ParametreComptableGesproController::class, 'destroy']);
});

// Route pour les paramètres comptables de production (alias)
Route::prefix('api/parametres-comptables-production')->group(function () {
    Route::get('/', [ParametreComptableGesproController::class, 'getComptesProduction']);
    Route::post('/', [ParametreComptableGesproController::class, 'sauvegarderParametres']);
});

// Routes pour les articles (composants de production)
Route::prefix('api/articles')->group(function () {
    Route::get('/{article}/composants', [ArticleController::class, 'getComposants']);
});

// Routes pour les entrepôts (si nécessaire)
Route::prefix('api/entrepots')->group(function () {
    Route::get('/', function () {
        // Placeholder pour les entrepôts
        return response()->json([]);
    });
});

// Routes pour les utilisateurs (responsables)
Route::prefix('api/utilisateurs')->group(function () {
    Route::get('/', function () {
        // Placeholder pour les utilisateurs
        return response()->json([]);
    });
});

// Routes pour le suivi avancé des créances
Route::middleware(['auth'])->prefix('api/suivi-creances')->group(function () {
    Route::get('/', [App\Http\Controllers\SuiviCreancesController::class, 'index']);
    Route::post('/', [App\Http\Controllers\SuiviCreancesController::class, 'store']);
    Route::get('/tableau-bord', [App\Http\Controllers\SuiviCreancesController::class, 'tableauBord']);
    Route::get('/soldees', [App\Http\Controllers\SuiviCreancesController::class, 'creancesSoldees']);
    Route::get('/recu-acompte/{factureId}/pdf', [App\Http\Controllers\SuiviCreancesController::class, 'pdfRecuAcompte']);
    Route::get('/{id}', [App\Http\Controllers\SuiviCreancesController::class, 'show']);
    Route::get('/{id}/historique', [App\Http\Controllers\SuiviCreancesController::class, 'historique']);
    Route::post('/paiement', [App\Http\Controllers\SuiviCreancesController::class, 'enregistrerPaiement']);
    Route::post('/alerte', [App\Http\Controllers\SuiviCreancesController::class, 'creerAlerte']);
    Route::patch('/alerte/{id}/marquer', [App\Http\Controllers\SuiviCreancesController::class, 'marquerAlerte']);
    Route::get('/statistiques/export', [App\Http\Controllers\SuiviCreancesController::class, 'statistiques']);
    Route::get('/export/excel', [App\Http\Controllers\SuiviCreancesController::class, 'exporter']);
});

// Routes API pour le module bancaire
Route::middleware(['auth'])->prefix('api/bancaire')->group(function () {
    // Routes des banques
    Route::prefix('banques')->group(function () {
        Route::get('/', [BanqueController::class, 'index']);
        Route::post('/', [BanqueController::class, 'store']);
        Route::get('/{banque}', [BanqueController::class, 'show']);
        Route::put('/{banque}', [BanqueController::class, 'update']);
        Route::delete('/{banque}', [BanqueController::class, 'destroy']);
        Route::patch('/{banque}/toggle-status', [BanqueController::class, 'toggleStatus']);
        Route::get('/{banque}/export', [BanqueController::class, 'export']);
    });

    // Routes des comptes bancaires
    Route::prefix('comptes-bancaires')->group(function () {
        Route::get('/', [CompteBancaireController::class, 'index']);
        Route::post('/', [CompteBancaireController::class, 'store']);
        Route::get('/{compteBancaire}', [CompteBancaireController::class, 'show']);
        Route::put('/{compteBancaire}', [CompteBancaireController::class, 'update']);
        Route::delete('/{compteBancaire}', [CompteBancaireController::class, 'destroy']);
        Route::patch('/{compteBancaire}/fermer', [CompteBancaireController::class, 'fermer']);
        Route::patch('/{compteBancaire}/reactiver', [CompteBancaireController::class, 'reactiver']);
    });

    // Routes des opérations bancaires
    Route::prefix('operations-bancaires')->group(function () {
        Route::get('/', [OperationBancaireController::class, 'index']);
        Route::post('/', [OperationBancaireController::class, 'store']);
        Route::get('/{operationBancaire}', [OperationBancaireController::class, 'show']);
        Route::put('/{operationBancaire}', [OperationBancaireController::class, 'update']);
        Route::delete('/{operationBancaire}', [OperationBancaireController::class, 'destroy']);
        Route::patch('/{operationBancaire}/valider', [OperationBancaireController::class, 'valider']);
        Route::patch('/{operationBancaire}/rejeter', [OperationBancaireController::class, 'rejeter']);
    });
});

// Routes API pour les conditionnements
Route::prefix('api/conditionnements')->group(function () {
    Route::get('/', [ConditionnementController::class, 'index']);
    Route::post('/', [ConditionnementController::class, 'store']);
    Route::get('/{conditionnement}', [ConditionnementController::class, 'show']);
    Route::put('/{conditionnement}', [ConditionnementController::class, 'update']);
    Route::delete('/{conditionnement}', [ConditionnementController::class, 'destroy']);
});

// Route pour récupérer l'utilisateur connecté
Route::get('/api/user', function () {
    return response()->json(auth()->user());
})->middleware('auth');

// Routes API pour la sécurité et gestion des rôles/permissions (temporairement sans auth)
Route::prefix('api/security')->group(function () {
    // Dashboard et statistiques
    Route::get('/dashboard', [SecurityController::class, 'dashboard']);
    Route::get('/stats', [SecurityController::class, 'getSecurityStats']);

    // Gestion des rôles
    Route::get('/roles', [SecurityController::class, 'getRoles']);
    Route::post('/roles', [SecurityController::class, 'storeRole']);
    Route::put('/roles/{role}', [SecurityController::class, 'updateRole']);
    Route::delete('/roles/{role}', [SecurityController::class, 'destroyRole']);

    // Gestion des permissions
    Route::get('/permissions', [SecurityController::class, 'getPermissions']);
    Route::put('/roles/{role}/permissions', [SecurityController::class, 'updateRolePermissions']);

    // Gestion des utilisateurs
    Route::get('/users', [SecurityController::class, 'getUsers']);
    Route::put('/users/{user}/roles', [SecurityController::class, 'assignUserRoles']);
    Route::get('/users/{user}/roles', [SecurityController::class, 'getUserRoles']);
    Route::get('/users/{user}/permissions', [SecurityController::class, 'getUserPermissions']);
    Route::delete('/users/cleanup-orphaned', [SecurityController::class, 'cleanupOrphanedUsers']);
    Route::delete('/users/{user}/force-delete', [SecurityController::class, 'forceDeleteUser']);
    Route::delete('/users/cleanup-invalid-commercials', [SecurityController::class, 'cleanupInvalidCommercialUsers']);
    Route::delete('/users/cleanup-invalid-vendeurs', [SecurityController::class, 'cleanupInvalidVendeurUsers']);
    Route::delete('/users/cleanup-invalid-caissiers', [SecurityController::class, 'cleanupInvalidCaissierUsers']);

    // Logs d'activité - accès réservé aux utilisateurs autorisés
    Route::middleware(['auth', 'permission:view.gestion_acces'])->group(function () {
        Route::get('/activity-logs', [SecurityController::class, 'getActivityLogs']);

        Route::prefix('activity-logs')->group(function () {
            Route::get('/', [App\Http\Controllers\ActivityLogController::class, 'index']);
            Route::get('/statistics', [App\Http\Controllers\ActivityLogController::class, 'statistics']);
            Route::get('/recent', [App\Http\Controllers\ActivityLogController::class, 'recent']);
            Route::get('/export', [App\Http\Controllers\ActivityLogController::class, 'export']);
            Route::delete('/cleanup', [App\Http\Controllers\ActivityLogController::class, 'cleanup']);
            Route::get('/user/{userId}', [App\Http\Controllers\ActivityLogController::class, 'userLogs']);
            Route::get('/resource/{modelType}/{modelId}', [App\Http\Controllers\ActivityLogController::class, 'resourceLogs']);
        });
    });
});

// Routes API pour le tableau de bord des commerciaux
Route::middleware(['auth'])->prefix('api/dashboard-commercial')->group(function () {
    Route::get('/', [App\Http\Controllers\DashboardCommercialController::class, 'index']);
    Route::get('/document/{id}', [App\Http\Controllers\DashboardCommercialController::class, 'showDocument']);
});

// Routes API pour les factures/documents (détails et PDF)
Route::middleware(['auth'])->prefix('api/factures-vente-direct')->group(function () {
    Route::get('/{id}/historique-paiements', [App\Http\Controllers\FactureVenteDirectController::class, 'historiquePaiements']);
    Route::get('/{facture}', [App\Http\Controllers\FactureVenteDirectController::class, 'showFacture']);
    Route::get('/{id}/pdf', [App\Http\Controllers\FactureVenteDirectController::class, 'pdf']);
});

// Route pour obtenir le token CSRF courant (doit être avant les routes protégées par auth).
// Important : ne jamais régénérer le token ici. Le token renvoyé doit rester
// celui de la session, sinon la requête rejouée par le client échoue à nouveau en 419.
Route::get('/api/csrf-token', function () {
    return response()->json([
        'token' => csrf_token(),
        'message' => 'Token CSRF récupéré avec succès',
    ]);
})->name('api.csrf.token');

// Routes API pour l'importation de données
Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('/import/catalog', [ImportController::class, 'catalog']);
    Route::get('/import/mapping/{table}', [ImportController::class, 'listIdsForMapping']);
    Route::post('/import/generate-mapping', [ImportController::class, 'generateIdMapping']);
    Route::post('/import', [ImportController::class, 'import']);
});

// Routes API pour la correction des mappings d'import
Route::middleware(['auth', 'permission:view.import_mapping'])->prefix('api/import-mapping')->group(function () {
    Route::get('/unmapped', [App\Http\Controllers\ImportMappingController::class, 'getUnmappedRecords']);
    Route::get('/targets', [App\Http\Controllers\ImportMappingController::class, 'getAvailableTargets']);
    Route::post('/update', [App\Http\Controllers\ImportMappingController::class, 'updateMapping']);
    Route::post('/update-bulk', [App\Http\Controllers\ImportMappingController::class, 'updateBulkMapping']);
});

// Routes API pour la sauvegarde et la restauration de la base de données
Route::middleware(['auth', 'permission:view.export'])->prefix('api/utilitaires')->group(function () {
    Route::get('/sauvegarde', [DatabaseBackupRestoreController::class, 'preview']);
    Route::get('/sauvegarde/telecharger', [DatabaseBackupRestoreController::class, 'download']);
});

Route::middleware(['auth', 'permission:view.import'])->prefix('api/utilitaires')->group(function () {
    Route::post('/restauration/chunk', [DatabaseBackupRestoreController::class, 'uploadChunk']);
    Route::post('/restauration', [DatabaseBackupRestoreController::class, 'restore']);
});

// Routes API pour les factures (table factures)
Route::prefix('api/factures')->group(function () {
    Route::get('/', [App\Http\Controllers\FactureController::class, 'index']);
    Route::post('/', [App\Http\Controllers\FactureController::class, 'store']);
    Route::get('/data', [App\Http\Controllers\FactureController::class, 'getData']);
    Route::get('/statistiques', [App\Http\Controllers\FactureController::class, 'statistiques']);
    Route::get('/{id}', [App\Http\Controllers\FactureController::class, 'show']);
    Route::post('/{id}/valider', [App\Http\Controllers\FactureController::class, 'valider']);
    Route::post('/{id}/annuler', [App\Http\Controllers\FactureController::class, 'annuler']);

    // Routes pour les créances
    Route::get('/creances/liste', [App\Http\Controllers\FactureController::class, 'getCreances']);
    Route::get('/creances/liste/pdf', [App\Http\Controllers\FactureController::class, 'pdfListeCreances']);
    Route::get('/creances/echeances', [App\Http\Controllers\FactureController::class, 'getEcheances']);
    Route::get('/creances/clients', [App\Http\Controllers\FactureController::class, 'getClientsAvecCreances']);
    Route::get('/creances/clients/pdf', [App\Http\Controllers\FactureController::class, 'pdfListeClients']);
    Route::get('/creances/client/{clientId}/pdf', [App\Http\Controllers\FactureController::class, 'pdfCreancesClient']);
    Route::get('/creances/soldees', [App\Http\Controllers\FactureController::class, 'getCreancesSoldees']);
    Route::get('/creances/soldees/pdf', [App\Http\Controllers\FactureController::class, 'pdfListeCreancesSoldees']);
    Route::get('/creances/recouvrement', [App\Http\Controllers\FactureController::class, 'getCreancesRecouvrement']);
    Route::get('/creances/recouvrement/pdf', [App\Http\Controllers\FactureController::class, 'pdfListeCreancesRecouvrement']);
    Route::get('/creances/export', [App\Http\Controllers\FactureController::class, 'exporterCreances']);
    Route::post('/creances/paiement', [App\Http\Controllers\FactureController::class, 'enregistrerPaiement']);
    Route::get('/paiements/liste', [App\Http\Controllers\FactureController::class, 'getPaiements']);
    Route::get('/paiements/liste/pdf', [App\Http\Controllers\FactureController::class, 'pdfListePaiements']);
    Route::get('/{id}/historique-paiements', [App\Http\Controllers\FactureController::class, 'historiquePaiements']);
    Route::get('/{id}/detail-creance/pdf', [App\Http\Controllers\FactureController::class, 'pdfDetailCreance']);
});

// Route pour télécharger le reçu de paiement
Route::middleware(['auth'])->prefix('api/paiements')->group(function () {
    Route::get('/{paiementId}/recu/pdf', [App\Http\Controllers\FactureController::class, 'pdfRecuPaiement']);
});

// Routes API pour les caisses
Route::prefix('api/caisses')->group(function () {
    Route::get('/actives', [App\Http\Controllers\CaisseController::class, 'caissesActives']);
    Route::get('/agences', [App\Http\Controllers\CaisseController::class, 'agences']);
    Route::get('/caissiers', [App\Http\Controllers\CaisseController::class, 'caissiers']);
    Route::get('/statistiques', [App\Http\Controllers\CaisseController::class, 'statistiques']);
    Route::get('/', [App\Http\Controllers\CaisseController::class, 'index']);
    Route::post('/', [App\Http\Controllers\CaisseController::class, 'store']);
    Route::get('/{id}', [App\Http\Controllers\CaisseController::class, 'show']);
    Route::put('/{id}', [App\Http\Controllers\CaisseController::class, 'update']);
    Route::delete('/{id}', [App\Http\Controllers\CaisseController::class, 'destroy']);
});

// Routes API pour le dashboard général
Route::middleware(['auth', 'permission:view.tableau_de_bord|view.vue_ensemble'])->prefix('api/dashboard')->group(function () {
    Route::get('/', [App\Http\Controllers\DashboardController::class, 'index']);
    Route::get('/indicateurs-detailles', [App\Http\Controllers\DashboardController::class, 'indicateursDetailles']);
    Route::get('/alertes-critiques', [App\Http\Controllers\DashboardController::class, 'alertesCritiques']);
    Route::get('/statistiques', [App\Http\Controllers\DashboardController::class, 'statistiques']);
    Route::get('/alerte/{type}/{id}', [App\Http\Controllers\DashboardController::class, 'detailAlerte']);
});

// Routes API de synchronisation (même codebase, local SQLite <-> en ligne MySQL)
Route::prefix('api/sync')->group(function () {
    Route::post('/push', [\App\Http\Controllers\Api\SyncController::class, 'push']);
    Route::get('/pull', [\App\Http\Controllers\Api\SyncController::class, 'pull']);
    Route::get('/snapshot', [\App\Http\Controllers\Api\SyncController::class, 'snapshot']);
});

// Activation licence (desktop)
Route::post('/api/license/request', [\App\Http\Controllers\Api\LicenseController::class, 'requestLicense']);
Route::post('/api/license/activate', [\App\Http\Controllers\Api\LicenseController::class, 'activate']);
Route::post('/api/license/validate', [\App\Http\Controllers\Api\LicenseController::class, 'validateLicense']);
Route::post('/api/license/deactivate', [\App\Http\Controllers\Api\LicenseController::class, 'deactivate']);
