<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgSessions\Controllers\SessionFormationController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgSessions')->group(function () {
        Route::get('sessionFormations/import-web/{niveau}', [SessionFormationController::class, 'previewWebImport'])
            ->where('niveau', 'N1|N2|N3')
            ->name('sessionFormations.importWeb.preview');

        Route::post('sessionFormations/import-web/{niveau}', [SessionFormationController::class, 'applyWebImport'])
            ->where('niveau', 'N1|N2|N3')
            ->name('sessionFormations.importWeb.apply');
    });
});
