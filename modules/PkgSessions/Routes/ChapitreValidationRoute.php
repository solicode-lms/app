<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgSessions\Controllers\ChapitreValidationController;

// Routes de gestion de l'entité ChapitreValidation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgSessions')->group(function () {
        Route::get('chapitreValidations/{id}/field/{field}/meta', [ChapitreValidationController::class, 'fieldMeta'])
            ->name('chapitreValidations.field.meta');
        Route::patch('chapitreValidations/{id}/inline', [ChapitreValidationController::class, 'patchInline'])
            ->name('chapitreValidations.patchInline');

        Route::get('chapitreValidations/getData', [ChapitreValidationController::class, 'getData'])
            ->name('chapitreValidations.getData');

        Route::post('chapitreValidations/bulk-delete', [ChapitreValidationController::class, 'bulkDelete'])
            ->name('chapitreValidations.bulkDelete');
        Route::post('chapitreValidations/bulk-update', [ChapitreValidationController::class, 'bulkUpdate'])
            ->name('chapitreValidations.bulkUpdate');
        Route::post('chapitreValidations/data-calcul', [ChapitreValidationController::class, 'dataCalcul'])
            ->name('chapitreValidations.dataCalcul');
        Route::post('chapitreValidations/update-attributes', [ChapitreValidationController::class, 'updateAttributes'])
            ->name('chapitreValidations.updateAttributes');

        Route::resource('chapitreValidations', ChapitreValidationController::class)
            ->parameters(['chapitreValidations' => 'chapitreValidation']);

        Route::prefix('data')->group(function () {
            Route::post('chapitreValidations/import', [ChapitreValidationController::class, 'import'])
                ->name('chapitreValidations.import');
            Route::get('chapitreValidations/export/{format}', [ChapitreValidationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('chapitreValidations.export');
        });
    });
});
