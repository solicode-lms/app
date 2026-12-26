<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgQcm\Controllers\AffectationQcmProjetController;

// Regroupement identique au fichier natif pour préserver la sécurité et les URLs
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgQcm')->group(function () {
        
        // Routes personnalisées chargées en PRIORITÉ (Assistant IA QCM & Modales)
        Route::get('affectationQcmProjets/{id}/prompt', [AffectationQcmProjetController::class, 'prompt'])
            ->whereNumber('id')
            ->name('affectationQcmProjets.prompt');

        Route::get('affectationQcmProjets/{id}/prompt-data', [AffectationQcmProjetController::class, 'promptData'])
            ->whereNumber('id')
            ->name('affectationQcmProjets.promptData');

        Route::get('affectationQcmProjets/{id}/questions', [AffectationQcmProjetController::class, 'questions'])
            ->whereNumber('id')
            ->name('affectationQcmProjets.questions');

        Route::post('affectationQcmProjets/{id}/import-ia', [AffectationQcmProjetController::class, 'importIaProcess'])
            ->whereNumber('id')
            ->name('affectationQcmProjets.importIaProcess');

        Route::get('affectationQcmProjets/{id}/questions-count', [AffectationQcmProjetController::class, 'getQuestionsCount'])
            ->whereNumber('id')
            ->name('affectationQcmProjets.getQuestionsCount');
    });
});
