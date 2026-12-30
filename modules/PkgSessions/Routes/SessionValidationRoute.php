<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgSessions\Controllers\SessionValidationController;

// Routes de gestion de l'entité SessionValidation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgSessions')->group(function () {
        Route::get('sessionValidations/{id}/field/{field}/meta', [SessionValidationController::class, 'fieldMeta'])
            ->name('sessionValidations.field.meta');
        Route::patch('sessionValidations/{id}/inline', [SessionValidationController::class, 'patchInline'])
            ->name('sessionValidations.patchInline');

        Route::get('sessionValidations/getData', [SessionValidationController::class, 'getData'])
            ->name('sessionValidations.getData');

        Route::post('sessionValidations/bulk-delete', [SessionValidationController::class, 'bulkDelete'])
            ->name('sessionValidations.bulkDelete');
        Route::post('sessionValidations/bulk-update', [SessionValidationController::class, 'bulkUpdate'])
            ->name('sessionValidations.bulkUpdate');
        Route::post('sessionValidations/data-calcul', [SessionValidationController::class, 'dataCalcul'])
            ->name('sessionValidations.dataCalcul');
        Route::post('sessionValidations/update-attributes', [SessionValidationController::class, 'updateAttributes'])
            ->name('sessionValidations.updateAttributes');

        Route::resource('sessionValidations', SessionValidationController::class)
            ->parameters(['sessionValidations' => 'sessionValidation']);

        Route::prefix('data')->group(function () {
            Route::post('sessionValidations/import', [SessionValidationController::class, 'import'])
                ->name('sessionValidations.import');
            Route::get('sessionValidations/export/{format}', [SessionValidationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('sessionValidations.export');
        });
    });
});
