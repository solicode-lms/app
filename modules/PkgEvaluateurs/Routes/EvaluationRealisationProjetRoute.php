<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgEvaluateurs\Controllers\EvaluationRealisationProjetController;

// Routes de gestion de l'entité EvaluationRealisationProjet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgEvaluateurs')->group(function () {
        Route::get('evaluationRealisationProjets/{id}/field/{field}/meta', [EvaluationRealisationProjetController::class, 'fieldMeta'])
            ->name('evaluationRealisationProjets.field.meta');
        Route::patch('evaluationRealisationProjets/{id}/inline', [EvaluationRealisationProjetController::class, 'patchInline'])
            ->name('evaluationRealisationProjets.patchInline');

        Route::get('evaluationRealisationProjets/getData', [EvaluationRealisationProjetController::class, 'getData'])
            ->name('evaluationRealisationProjets.getData');

        Route::post('evaluationRealisationProjets/bulk-delete', [EvaluationRealisationProjetController::class, 'bulkDelete'])
            ->name('evaluationRealisationProjets.bulkDelete');
        Route::post('evaluationRealisationProjets/bulk-update', [EvaluationRealisationProjetController::class, 'bulkUpdate'])
            ->name('evaluationRealisationProjets.bulkUpdate');
        Route::post('evaluationRealisationProjets/data-calcul', [EvaluationRealisationProjetController::class, 'dataCalcul'])
            ->name('evaluationRealisationProjets.dataCalcul');
        Route::post('evaluationRealisationProjets/update-attributes', [EvaluationRealisationProjetController::class, 'updateAttributes'])
            ->name('evaluationRealisationProjets.updateAttributes');

        Route::resource('evaluationRealisationProjets', EvaluationRealisationProjetController::class)
            ->parameters(['evaluationRealisationProjets' => 'evaluationRealisationProjet']);

        Route::prefix('data')->group(function () {
            Route::post('evaluationRealisationProjets/import', [EvaluationRealisationProjetController::class, 'import'])
                ->name('evaluationRealisationProjets.import');
            Route::get('evaluationRealisationProjets/export/{format}', [EvaluationRealisationProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('evaluationRealisationProjets.export');
        });
    });
});
