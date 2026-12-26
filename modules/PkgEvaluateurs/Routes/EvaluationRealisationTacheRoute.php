<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgEvaluateurs\Controllers\EvaluationRealisationTacheController;

// Routes de gestion de l'entité EvaluationRealisationTache (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgEvaluateurs')->group(function () {
        Route::get('evaluationRealisationTaches/{id}/field/{field}/meta', [EvaluationRealisationTacheController::class, 'fieldMeta'])
            ->name('evaluationRealisationTaches.field.meta');
        Route::patch('evaluationRealisationTaches/{id}/inline', [EvaluationRealisationTacheController::class, 'patchInline'])
            ->name('evaluationRealisationTaches.patchInline');

        Route::get('evaluationRealisationTaches/getData', [EvaluationRealisationTacheController::class, 'getData'])
            ->name('evaluationRealisationTaches.getData');

        Route::post('evaluationRealisationTaches/bulk-delete', [EvaluationRealisationTacheController::class, 'bulkDelete'])
            ->name('evaluationRealisationTaches.bulkDelete');
        Route::post('evaluationRealisationTaches/bulk-update', [EvaluationRealisationTacheController::class, 'bulkUpdate'])
            ->name('evaluationRealisationTaches.bulkUpdate');
        Route::post('evaluationRealisationTaches/data-calcul', [EvaluationRealisationTacheController::class, 'dataCalcul'])
            ->name('evaluationRealisationTaches.dataCalcul');
        Route::post('evaluationRealisationTaches/update-attributes', [EvaluationRealisationTacheController::class, 'updateAttributes'])
            ->name('evaluationRealisationTaches.updateAttributes');

        Route::resource('evaluationRealisationTaches', EvaluationRealisationTacheController::class)
            ->parameters(['evaluationRealisationTaches' => 'evaluationRealisationTache']);

        Route::prefix('data')->group(function () {
            Route::post('evaluationRealisationTaches/import', [EvaluationRealisationTacheController::class, 'import'])
                ->name('evaluationRealisationTaches.import');
            Route::get('evaluationRealisationTaches/export/{format}', [EvaluationRealisationTacheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('evaluationRealisationTaches.export');
        });
    });
});
