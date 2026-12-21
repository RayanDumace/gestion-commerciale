<?php

use App\Http\Controllers\BanqueController;
use App\Http\Controllers\CompteBancaireController;
use App\Http\Controllers\CompteComptableTresorerieController;
use App\Http\Controllers\DatabaseBackupRestoreController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\OperationBancaireController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/.well-known/appspecific/{path?}', fn () => response()->noContent())->where('path', '.*');

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return redirect()->route('accueil');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/company-logo/{filename}', function (string $filename) {
    abort_unless(preg_match('/\Alogo-entreprise-[A-Za-z0-9_-]+\.(jpg|png|jpeg)\z/i', $filename), 404);

    $path = storage_path('app/public/company-logos/'.$filename);

    if (! is_file($path)) {
        $legacy = public_path('images/logo/'.$filename);
        if (is_file($legacy)) {
            $path = $legacy;
        } else {
            abort(404);
        }
    }

    return response()->file($path, [
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->where('filename', '.*')->name('company-logo.show');

// Route pour la gestion des accès utilisateurs
Route::get('gestion-acces', function () {
    return Inertia::render('viewsExSafe/GestionAcces');
})->name('gestion-acces');

// Route de debug pour les permissions
Route::get('debug-permissions', function () {
    return response()->json([
        'user' => auth()->user(),
        'permissions' => auth()->user() ? auth()->user()->getAllPermissions() : [],
        'roles' => auth()->user() ? auth()->user()->roles : [],
        'timestamp' => now(),
    ]);
})->middleware('auth')->name('debug-permissions');

// Route pour la gestion des rôles et permissions
Route::get('gestion-roles-permissions', function () {
    return Inertia::render('components/viewsExSafe/GestionRolesPermissions');
})->name('gestion-roles-permissions');

// Route pour les logs d'activité
Route::get('logs-activite', function () {
    return Inertia::render('LogsActivite');
})
    ->middleware(['auth', 'permission:view.gestion_acces'])
    ->name('logs-activite');

Route::get('cours1', function () {
    return Inertia::render('cours/Cours1');
});

Route::get('export', [ExportController::class, 'index'])->name('exports.index');
Route::post('export', [ExportController::class, 'export'])->name('exports.export');

// Route pour la correction des mappings d'import
Route::get('import-mapping', [App\Http\Controllers\ImportMappingController::class, 'index'])
    ->name('import-mapping')
    ->middleware(['auth', 'permission:view.import_mapping']);

Route::get('sauvegarde', [DatabaseBackupRestoreController::class, 'sauvegarde'])
    ->middleware(['auth', 'permission:view.export'])
    ->name('sauvegarde');

Route::get('restauration', [DatabaseBackupRestoreController::class, 'restauration'])
    ->middleware(['auth', 'permission:view.import'])
    ->name('restauration');

// Routes publiques pour la configuration de la base de données (sans authentification)
// Ces routes permettent de configurer la DB même si la connexion échoue
Route::prefix('api/public/database-config')->group(function () {
    Route::get('/', [App\Http\Controllers\PublicDatabaseConfigController::class, 'show']);
    Route::get('/password', [App\Http\Controllers\PublicDatabaseConfigController::class, 'getPassword']);
    Route::post('/test', [App\Http\Controllers\PublicDatabaseConfigController::class, 'testConnection']);
    Route::post('/switch-to-online', [App\Http\Controllers\PublicDatabaseConfigController::class, 'switchToOnline']);
    Route::post('/switch-to-offline', [App\Http\Controllers\PublicDatabaseConfigController::class, 'switchToOffline']);
    Route::post('/', [App\Http\Controllers\PublicDatabaseConfigController::class, 'store']);
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

require __DIR__.'/exsafe.php';
require __DIR__.'/api.php';
require __DIR__.'/recouvrement.php';
require __DIR__.'/projets.php';

// Routes du module bancaire (sans middleware auth pour le développement)
// Routes des banques
Route::resource('banques', BanqueController::class);
Route::patch('banques/{banque}/toggle-status', [BanqueController::class, 'toggleStatus'])->name('banques.toggle-status');
Route::get('banques/{banque}/export', [BanqueController::class, 'export'])->name('banques.export');

// Routes des comptes bancaires
Route::resource('comptes-bancaires', CompteBancaireController::class);
Route::patch('comptes-bancaires/{compteBancaire}/fermer', [CompteBancaireController::class, 'fermer'])->name('comptes-bancaires.fermer');
Route::patch('comptes-bancaires/{compteBancaire}/reactiver', [CompteBancaireController::class, 'reactiver'])->name('comptes-bancaires.reactiver');

// Routes des opérations bancaires
Route::resource('operations-bancaires', OperationBancaireController::class);
Route::patch('operations-bancaires/{operationBancaire}/valider', [OperationBancaireController::class, 'valider'])->name('operations-bancaires.valider');
Route::patch('operations-bancaires/{operationBancaire}/rejeter', [OperationBancaireController::class, 'rejeter'])->name('operations-bancaires.rejeter');

// Routes des comptes comptables de trésorerie
Route::post('comptes-comptables-tresorerie/initialiser-comptes-defaut', [CompteComptableTresorerieController::class, 'initialiserComptesDefaut'])->name('comptes-comptables-tresorerie.initialiser-comptes-defaut');
Route::get('comptes-comptables-tresorerie/types', [CompteComptableTresorerieController::class, 'getTypes'])->name('comptes-comptables-tresorerie.types');
Route::get('comptes-comptables-tresorerie/classes', [CompteComptableTresorerieController::class, 'getClasses'])->name('comptes-comptables-tresorerie.classes');
Route::resource('comptes-comptables-tresorerie', CompteComptableTresorerieController::class);
Route::patch('comptes-comptables-tresorerie/{compteComptableTresorerie}/toggle-status', [CompteComptableTresorerieController::class, 'toggleStatus'])->name('comptes-comptables-tresorerie.toggle-status');
Route::get('comptes-comptables-tresorerie/{compteComptableTresorerie}/export', [CompteComptableTresorerieController::class, 'export'])->name('comptes-comptables-tresorerie.export');

// Activation licence (desktop)
Route::get('/activation-licence', [\App\Http\Controllers\LicenseActivationController::class, 'show'])->name('license.activation.show');
Route::post('/activation-licence', [\App\Http\Controllers\LicenseActivationController::class, 'store'])->name('license.activation.store');
Route::post('/activation-licence/revalider', [\App\Http\Controllers\LicenseActivationController::class, 'revalidate'])->name('license.activation.revalidate');
Route::post('/activation-licence/demande', [\App\Http\Controllers\LicenseActivationController::class, 'request'])->name('license.activation.request');
Route::post('/activation-licence/effacer', [\App\Http\Controllers\LicenseActivationController::class, 'clear'])->name('license.activation.clear');
Route::get('/conditions-utilisation', [\App\Http\Controllers\LicenseActivationController::class, 'openTerms'])->name('license.terms');
// Routes admin licences (temporaire: chemin caché, à sécuriser)
Route::prefix('raduma')->name('raduma.')->group(function () {
    Route::get('/', fn () => redirect()->route('raduma.licenses.index'));
    Route::get('/licenses', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'index'])->name('licenses.index');
    Route::post('/licenses', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'store'])->name('licenses.store');
    Route::get('/licenses/{license}', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'show'])->name('licenses.show');
    Route::put('/licenses/{license}', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'update'])->name('licenses.update');
    Route::post('/licenses/{license}/revoke', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'revoke'])->name('licenses.revoke');
    Route::post('/licenses/{license}/restore', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'restore'])->name('licenses.restore');
    Route::post('/licenses/{license}/activations/{activation}/revoke', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'revokeActivation'])->name('licenses.activations.revoke');
    Route::post('/licenses/{license}/activations/{activation}/restore', [\App\Http\Controllers\Raduma\LicenseAdminController::class, 'reactivateActivation'])->name('licenses.activations.restore');
});
