<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\EMetadatumController;

// Routes de gestion de l'entité EMetadatum (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('eMetadata/{id}/field/{field}/meta', [EMetadatumController::class, 'fieldMeta'])
            ->name('eMetadata.field.meta');
        Route::patch('eMetadata/{id}/inline', [EMetadatumController::class, 'patchInline'])
            ->name('eMetadata.patchInline');

        Route::get('eMetadata/getData', [EMetadatumController::class, 'getData'])
            ->name('eMetadata.getData');

        Route::post('eMetadata/bulk-delete', [EMetadatumController::class, 'bulkDelete'])
            ->name('eMetadata.bulkDelete');
        Route::post('eMetadata/bulk-update', [EMetadatumController::class, 'bulkUpdate'])
            ->name('eMetadata.bulkUpdate');
        Route::post('eMetadata/data-calcul', [EMetadatumController::class, 'dataCalcul'])
            ->name('eMetadata.dataCalcul');
        Route::post('eMetadata/update-attributes', [EMetadatumController::class, 'updateAttributes'])
            ->name('eMetadata.updateAttributes');

        Route::resource('eMetadata', EMetadatumController::class)
            ->parameters(['eMetadata' => 'eMetadatum']);

        Route::prefix('data')->group(function () {
            Route::post('eMetadata/import', [EMetadatumController::class, 'import'])
                ->name('eMetadata.import');
            Route::get('eMetadata/export/{format}', [EMetadatumController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('eMetadata.export');
        });
    });
});
