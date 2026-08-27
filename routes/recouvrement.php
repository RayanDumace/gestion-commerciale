<?php

/**
 * Routes pour la gestion du recouvrement et génération de données de test
 */

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CreerProformasRecouvrementController;

// Route pour créer des données de test de recouvrement
Route::post('/api/recouvrement/creer-donnees-test', [CreerProformasRecouvrementController::class, 'creerProformasRecouvrement'])
    ->name('recouvrement.creer-donnees-test');

// Route pour obtenir les informations sur les niveaux de recouvrement
Route::get('/api/recouvrement/niveaux', function () {
    return response()->json([
        'success' => true,
        'niveaux' => CreerProformasRecouvrementController::getNiveauxRecouvrement()
    ]);
})->name('recouvrement.niveaux');

// Route pour calculer le niveau d'une créance
Route::post('/api/recouvrement/calculer-niveau', function (Illuminate\Http\Request $request) {
    $request->validate([
        'jours_retard' => 'required|integer|min:0'
    ]);

    $niveau = CreerProformasRecouvrementController::calculerNiveauCreance($request->jours_retard);
    $niveaux = CreerProformasRecouvrementController::getNiveauxRecouvrement();

    return response()->json([
        'success' => true,
        'niveau' => $niveau,
        'config' => $niveaux[$niveau] ?? null,
        'jours_retard' => $request->jours_retard
    ]);
})->name('recouvrement.calculer-niveau');