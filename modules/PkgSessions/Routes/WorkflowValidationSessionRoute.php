<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgSessions\Controllers\WorkflowValidationSessionController;

// Routes de gestion de l'entité WorkflowValidationSession (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgSessions')->group(function () {
        Route::get('workflowValidationSessions/{id}/field/{field}/meta', [WorkflowValidationSessionController::class, 'fieldMeta'])
            ->name('workflowValidationSessions.field.meta');
        Route::patch('workflowValidationSessions/{id}/inline', [WorkflowValidationSessionController::class, 'patchInline'])
            ->name('workflowValidationSessions.patchInline');

        Route::get('workflowValidationSessions/getData', [WorkflowValidationSessionController::class, 'getData'])
            ->name('workflowValidationSessions.getData');

        Route::post('workflowValidationSessions/bulk-delete', [WorkflowValidationSessionController::class, 'bulkDelete'])
            ->name('workflowValidationSessions.bulkDelete');
        Route::post('workflowValidationSessions/bulk-update', [WorkflowValidationSessionController::class, 'bulkUpdate'])
            ->name('workflowValidationSessions.bulkUpdate');
        Route::post('workflowValidationSessions/data-calcul', [WorkflowValidationSessionController::class, 'dataCalcul'])
            ->name('workflowValidationSessions.dataCalcul');
        Route::post('workflowValidationSessions/update-attributes', [WorkflowValidationSessionController::class, 'updateAttributes'])
            ->name('workflowValidationSessions.updateAttributes');

        Route::resource('workflowValidationSessions', WorkflowValidationSessionController::class)
            ->parameters(['workflowValidationSessions' => 'workflowValidationSession']);

        Route::prefix('data')->group(function () {
            Route::post('workflowValidationSessions/import', [WorkflowValidationSessionController::class, 'import'])
                ->name('workflowValidationSessions.import');
            Route::get('workflowValidationSessions/export/{format}', [WorkflowValidationSessionController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('workflowValidationSessions.export');
        });
    });
});
