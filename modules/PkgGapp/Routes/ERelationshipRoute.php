<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\ERelationshipController;

// Routes de gestion de l'entité ERelationship (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('eRelationships/{id}/field/{field}/meta', [ERelationshipController::class, 'fieldMeta'])
            ->name('eRelationships.field.meta');
        Route::patch('eRelationships/{id}/inline', [ERelationshipController::class, 'patchInline'])
            ->name('eRelationships.patchInline');

        Route::get('eRelationships/getData', [ERelationshipController::class, 'getData'])
            ->name('eRelationships.getData');

        Route::post('eRelationships/bulk-delete', [ERelationshipController::class, 'bulkDelete'])
            ->name('eRelationships.bulkDelete');
        Route::post('eRelationships/bulk-update', [ERelationshipController::class, 'bulkUpdate'])
            ->name('eRelationships.bulkUpdate');
        Route::post('eRelationships/data-calcul', [ERelationshipController::class, 'dataCalcul'])
            ->name('eRelationships.dataCalcul');
        Route::post('eRelationships/update-attributes', [ERelationshipController::class, 'updateAttributes'])
            ->name('eRelationships.updateAttributes');

        Route::resource('eRelationships', ERelationshipController::class)
            ->parameters(['eRelationships' => 'eRelationship']);

        Route::prefix('data')->group(function () {
            Route::post('eRelationships/import', [ERelationshipController::class, 'import'])
                ->name('eRelationships.import');
            Route::get('eRelationships/export/{format}', [ERelationshipController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('eRelationships.export');
        });
    });
});
