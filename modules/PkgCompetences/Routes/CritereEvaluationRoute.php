<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCompetences\Controllers\CritereEvaluationController;

// Routes de gestion de l'entité CritereEvaluation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCompetences')->group(function () {
        Route::get('critereEvaluations/{id}/field/{field}/meta', [CritereEvaluationController::class, 'fieldMeta'])
            ->name('critereEvaluations.field.meta');
        Route::patch('critereEvaluations/{id}/inline', [CritereEvaluationController::class, 'patchInline'])
            ->name('critereEvaluations.patchInline');

        Route::get('critereEvaluations/getData', [CritereEvaluationController::class, 'getData'])
            ->name('critereEvaluations.getData');

        Route::post('critereEvaluations/bulk-delete', [CritereEvaluationController::class, 'bulkDelete'])
            ->name('critereEvaluations.bulkDelete');
        Route::post('critereEvaluations/bulk-update', [CritereEvaluationController::class, 'bulkUpdate'])
            ->name('critereEvaluations.bulkUpdate');
        Route::post('critereEvaluations/data-calcul', [CritereEvaluationController::class, 'dataCalcul'])
            ->name('critereEvaluations.dataCalcul');
        Route::post('critereEvaluations/update-attributes', [CritereEvaluationController::class, 'updateAttributes'])
            ->name('critereEvaluations.updateAttributes');

        Route::resource('critereEvaluations', CritereEvaluationController::class)
            ->parameters(['critereEvaluations' => 'critereEvaluation']);

        Route::prefix('data')->group(function () {
            Route::post('critereEvaluations/import', [CritereEvaluationController::class, 'import'])
                ->name('critereEvaluations.import');
            Route::get('critereEvaluations/export/{format}', [CritereEvaluationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('critereEvaluations.export');
        });
    });
});
