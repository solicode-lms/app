<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\RealisationTacheController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::post('realisationTaches/{id}/demander-aide-remediation', [RealisationTacheController::class, 'demanderAideRemediation'])
            ->whereNumber('id')
            ->name('realisationTaches.demanderAideRemediation');

        Route::post('realisationTaches/{id}/reprendre-depuis-absent', [RealisationTacheController::class, 'reprendreDepuisAbsent'])
            ->whereNumber('id')
            ->name('realisationTaches.reprendreDepuisAbsent');

        Route::post('realisationTaches/{id}/passer-en-evaluation', [RealisationTacheController::class, 'passerEnEvaluation'])
            ->whereNumber('id')
            ->name('realisationTaches.passerEnEvaluation');

        Route::post('realisationTaches/{id}/valider-live-coding-tutoriel', [RealisationTacheController::class, 'validerLiveCodingTutoriel'])
            ->whereNumber('id')
            ->name('realisationTaches.validerLiveCodingTutoriel');
    });
});
