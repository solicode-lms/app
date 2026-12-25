<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\WorkflowTacheController;

// Routes de gestion de l'entité WorkflowTache (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::get('workflowTaches/{id}/field/{field}/meta', [WorkflowTacheController::class, 'fieldMeta'])
            ->name('workflowTaches.field.meta');
        Route::patch('workflowTaches/{id}/inline', [WorkflowTacheController::class, 'patchInline'])
            ->name('workflowTaches.patchInline');

        Route::get('workflowTaches/resyncEtatsFormateurs', [WorkflowTacheController::class, 'resyncEtatsFormateurs'])
            ->name('workflowTaches.resyncEtatsFormateurs');
        Route::get('workflowTaches/getData', [WorkflowTacheController::class, 'getData'])
            ->name('workflowTaches.getData');

        Route::post('workflowTaches/bulk-delete', [WorkflowTacheController::class, 'bulkDelete'])
            ->name('workflowTaches.bulkDelete');
        Route::post('workflowTaches/bulk-update', [WorkflowTacheController::class, 'bulkUpdate'])
            ->name('workflowTaches.bulkUpdate');
        Route::post('workflowTaches/data-calcul', [WorkflowTacheController::class, 'dataCalcul'])
            ->name('workflowTaches.dataCalcul');
        Route::post('workflowTaches/update-attributes', [WorkflowTacheController::class, 'updateAttributes'])
            ->name('workflowTaches.updateAttributes');

        Route::resource('workflowTaches', WorkflowTacheController::class)
            ->parameters(['workflowTaches' => 'workflowTache']);

        Route::prefix('data')->group(function () {
            Route::post('workflowTaches/import', [WorkflowTacheController::class, 'import'])
                ->name('workflowTaches.import');
            Route::get('workflowTaches/export/{format}', [WorkflowTacheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('workflowTaches.export');
        });
    });
});
