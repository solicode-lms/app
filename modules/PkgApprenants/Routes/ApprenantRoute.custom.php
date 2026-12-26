<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgApprenants\Controllers\ApprenantController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprenants')->group(function () {
        Route::prefix('data')->group(function () {
            Route::post('apprenants/import-konosys', [ApprenantController::class, 'importKonosys'])
                ->name('apprenants.importKonosys');
            Route::get('apprenants/reinscription/candidats', [ApprenantController::class, 'reinscriptionCandidates'])
                ->name('apprenants.reinscription.candidats');
            Route::post('apprenants/reinscription', [ApprenantController::class, 'reinscrireExistants'])
                ->name('apprenants.reinscription.store');
        });
    });
});
