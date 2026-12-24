<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\EMetadataDefinitionController;

// Routes de gestion de l'entité EMetadataDefinition (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('eMetadataDefinitions/{id}/field/{field}/meta', [EMetadataDefinitionController::class, 'fieldMeta'])
            ->name('eMetadataDefinitions.field.meta');
        Route::patch('eMetadataDefinitions/{id}/inline', [EMetadataDefinitionController::class, 'patchInline'])
            ->name('eMetadataDefinitions.patchInline');

        Route::get('eMetadataDefinitions/getData', [EMetadataDefinitionController::class, 'getData'])
            ->name('eMetadataDefinitions.getData');

        Route::post('eMetadataDefinitions/bulk-delete', [EMetadataDefinitionController::class, 'bulkDelete'])
            ->name('eMetadataDefinitions.bulkDelete');
        Route::post('eMetadataDefinitions/bulk-update', [EMetadataDefinitionController::class, 'bulkUpdate'])
            ->name('eMetadataDefinitions.bulkUpdate');
        Route::post('eMetadataDefinitions/data-calcul', [EMetadataDefinitionController::class, 'dataCalcul'])
            ->name('eMetadataDefinitions.dataCalcul');
        Route::post('eMetadataDefinitions/update-attributes', [EMetadataDefinitionController::class, 'updateAttributes'])
            ->name('eMetadataDefinitions.updateAttributes');

        Route::resource('eMetadataDefinitions', EMetadataDefinitionController::class)
            ->parameters(['eMetadataDefinitions' => 'eMetadataDefinition']);

        Route::prefix('data')->group(function () {
            Route::post('eMetadataDefinitions/import', [EMetadataDefinitionController::class, 'import'])
                ->name('eMetadataDefinitions.import');
            Route::get('eMetadataDefinitions/export/{format}', [EMetadataDefinitionController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('eMetadataDefinitions.export');
        });
    });
});
