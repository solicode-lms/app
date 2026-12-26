<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgEvaluateurs\Controllers\EvaluateurController;

// Routes de gestion de l'entité Evaluateur (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgEvaluateurs')->group(function () {
        Route::get('evaluateurs/{id}/field/{field}/meta', [EvaluateurController::class, 'fieldMeta'])
            ->name('evaluateurs.field.meta');
        Route::patch('evaluateurs/{id}/inline', [EvaluateurController::class, 'patchInline'])
            ->name('evaluateurs.patchInline');

        Route::get('evaluateurs/getData', [EvaluateurController::class, 'getData'])
            ->name('evaluateurs.getData');

        Route::post('evaluateurs/bulk-delete', [EvaluateurController::class, 'bulkDelete'])
            ->name('evaluateurs.bulkDelete');
        Route::post('evaluateurs/bulk-update', [EvaluateurController::class, 'bulkUpdate'])
            ->name('evaluateurs.bulkUpdate');
        Route::post('evaluateurs/data-calcul', [EvaluateurController::class, 'dataCalcul'])
            ->name('evaluateurs.dataCalcul');
        Route::post('evaluateurs/update-attributes', [EvaluateurController::class, 'updateAttributes'])
            ->name('evaluateurs.updateAttributes');

        Route::resource('evaluateurs', EvaluateurController::class)
            ->parameters(['evaluateurs' => 'evaluateur']);

        Route::prefix('data')->group(function () {
            Route::post('evaluateurs/import', [EvaluateurController::class, 'import'])
                ->name('evaluateurs.import');
            Route::get('evaluateurs/export/{format}', [EvaluateurController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('evaluateurs.export');
        });

        Route::get('evaluateurs/initPassword/{id}', [EvaluateurController::class, 'initPassword'])
            ->name('evaluateurs.initPassword');
    });
});
