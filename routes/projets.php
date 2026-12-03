<?php

use App\Http\Controllers\Projets\EtapeController;
use App\Http\Controllers\Projets\ProjetController;
use App\Http\Controllers\Projets\TacheController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/projets')->middleware('auth')->group(function () {
    Route::middleware('permission:view.projets')->group(function () {
        Route::get('/', [ProjetController::class, 'index']);
        Route::get('/codes/{type}', [ProjetController::class, 'codes']);
        Route::get('/{projet}', [ProjetController::class, 'show']);
        Route::get('/{projet}/gantt', [ProjetController::class, 'gantt']);
        Route::get('/{projet}/board', [ProjetController::class, 'board']);
        Route::get('/taches/{tache}/documents', [TacheController::class, 'documents']);
    });

    Route::middleware('permission:create.projets')->group(function () {
        Route::post('/', [ProjetController::class, 'store']);
        Route::post('/{projet}/cloner', [ProjetController::class, 'cloner']);
        Route::post('/{projet}/etapes', [EtapeController::class, 'store']);
        Route::post('/etapes/{etape}/taches', [TacheController::class, 'store']);
    });

    Route::middleware('permission:action.projets|cloturer.projets')->group(function () {
        Route::put('/{projet}', [ProjetController::class, 'update']);
        Route::delete('/{projet}', [ProjetController::class, 'destroy']);
        Route::post('/{projet}/demarrer', [ProjetController::class, 'demarrer']);
        Route::post('/{projet}/annuler', [ProjetController::class, 'annuler']);
        Route::post('/{projet}/arreter', [ProjetController::class, 'arreter']);
        Route::post('/{projet}/archiver', [ProjetController::class, 'archiver']);
        Route::post('/{projet}/desarchiver', [ProjetController::class, 'desarchiver']);
        Route::put('/etapes/{etape}', [EtapeController::class, 'update']);
        Route::delete('/etapes/{etape}', [EtapeController::class, 'destroy']);
        Route::put('/taches/{tache}', [TacheController::class, 'update']);
        Route::delete('/taches/{tache}', [TacheController::class, 'destroy']);
        Route::post('/taches/{tache}/affecter', [TacheController::class, 'affecter']);
        Route::post('/taches/{tache}/articles', [TacheController::class, 'articles']);
        Route::post('/taches/{tache}/demarrer', [TacheController::class, 'demarrer']);
        Route::post('/taches/{tache}/cloturer', [TacheController::class, 'cloturer']);
        Route::post('/taches/{tache}/statut', [TacheController::class, 'statut']);
    });
});
