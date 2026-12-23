<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgCreationProjet\Controllers\MobilisationUaController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationProjet')->group(function () {
        Route::get('mobilisationUas/unite-apprentissages-by-projet', [MobilisationUaController::class, 'uniteApprentissagesByProjet'])
            ->name('mobilisationUas.uniteApprentissagesByProjet');
    });
});
