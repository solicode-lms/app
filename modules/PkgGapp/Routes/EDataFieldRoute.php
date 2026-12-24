<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\EDataFieldController;

// Routes de gestion de l'entité EDataField (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('eDataFields/{id}/field/{field}/meta', [EDataFieldController::class, 'fieldMeta'])
            ->name('eDataFields.field.meta');
        Route::patch('eDataFields/{id}/inline', [EDataFieldController::class, 'patchInline'])
            ->name('eDataFields.patchInline');

        Route::get('eDataFields/getData', [EDataFieldController::class, 'getData'])
            ->name('eDataFields.getData');

        Route::post('eDataFields/bulk-delete', [EDataFieldController::class, 'bulkDelete'])
            ->name('eDataFields.bulkDelete');
        Route::post('eDataFields/bulk-update', [EDataFieldController::class, 'bulkUpdate'])
            ->name('eDataFields.bulkUpdate');
        Route::post('eDataFields/data-calcul', [EDataFieldController::class, 'dataCalcul'])
            ->name('eDataFields.dataCalcul');
        Route::post('eDataFields/update-attributes', [EDataFieldController::class, 'updateAttributes'])
            ->name('eDataFields.updateAttributes');

        Route::resource('eDataFields', EDataFieldController::class)
            ->parameters(['eDataFields' => 'eDataField']);

        Route::prefix('data')->group(function () {
            Route::post('eDataFields/import', [EDataFieldController::class, 'import'])
                ->name('eDataFields.import');
            Route::get('eDataFields/export/{format}', [EDataFieldController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('eDataFields.export');
        });
    });
});
