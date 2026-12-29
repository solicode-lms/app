<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\TacheAffectationController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::post('tacheAffectations/{id}/seuil-live-coding', [TacheAffectationController::class, 'updateSeuilLiveCoding'])
            ->whereNumber('id')
            ->name('tacheAffectations.updateSeuilLiveCoding');

        Route::post('tacheAffectations/{id}/live-coding-action', [TacheAffectationController::class, 'liveCodingAction'])
            ->whereNumber('id')
            ->name('tacheAffectations.liveCodingAction');
    });
});
