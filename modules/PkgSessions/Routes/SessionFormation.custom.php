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

        Route::get('sessionFormations/{sessionFormation}/tutoriels-validation', [SessionFormationController::class, 'tutorielsValidation'])
            ->whereNumber('sessionFormation')
            ->name('sessionFormations.tutorielsValidation');

        Route::post('sessionFormations/{sessionFormation}/toggle-session-validation', [SessionFormationController::class, 'toggleSessionValidation'])
            ->whereNumber('sessionFormation')
            ->name('sessionFormations.toggleSessionValidation');

        Route::post('chapitres/{chapitre}/toggle-validation', [SessionFormationController::class, 'toggleChapitreValidation'])
            ->whereNumber('chapitre')
            ->name('sessionFormations.toggleChapitreValidation');

        Route::post('preferences/seuil-validation', [SessionFormationController::class, 'setSeuilValidation'])
            ->name('sessionFormations.setSeuilValidation');

        Route::post('workflow-validation-sessions/proposer', [SessionFormationController::class, 'proposeWorkflowStep'])
            ->name('workflowValidationSessions.proposer');
    });
});
