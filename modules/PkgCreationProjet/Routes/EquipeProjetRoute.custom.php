<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgCreationProjet\Controllers\EquipeProjetController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationProjet')->group(function () {
        Route::get('equipeProjets/apprenants-by-projet', [EquipeProjetController::class, 'apprenantsByProjet'])
            ->name('equipeProjets.apprenantsByProjet');
    });
});
