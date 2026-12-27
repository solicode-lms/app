<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\CatalogueDirectiveController;

// Routes de gestion de l'entité CatalogueDirective (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('catalogueDirectives/{id}/field/{field}/meta', [CatalogueDirectiveController::class, 'fieldMeta'])
            ->name('catalogueDirectives.field.meta');
        Route::patch('catalogueDirectives/{id}/inline', [CatalogueDirectiveController::class, 'patchInline'])
            ->name('catalogueDirectives.patchInline');

        Route::get('catalogueDirectives/getData', [CatalogueDirectiveController::class, 'getData'])
            ->name('catalogueDirectives.getData');

        Route::post('catalogueDirectives/bulk-delete', [CatalogueDirectiveController::class, 'bulkDelete'])
            ->name('catalogueDirectives.bulkDelete');
        Route::post('catalogueDirectives/bulk-update', [CatalogueDirectiveController::class, 'bulkUpdate'])
            ->name('catalogueDirectives.bulkUpdate');
        Route::post('catalogueDirectives/data-calcul', [CatalogueDirectiveController::class, 'dataCalcul'])
            ->name('catalogueDirectives.dataCalcul');
        Route::post('catalogueDirectives/update-attributes', [CatalogueDirectiveController::class, 'updateAttributes'])
            ->name('catalogueDirectives.updateAttributes');

        Route::resource('catalogueDirectives', CatalogueDirectiveController::class)
            ->parameters(['catalogueDirectives' => 'catalogueDirective']);

        Route::prefix('data')->group(function () {
            Route::post('catalogueDirectives/import', [CatalogueDirectiveController::class, 'import'])
                ->name('catalogueDirectives.import');
            Route::get('catalogueDirectives/export/{format}', [CatalogueDirectiveController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('catalogueDirectives.export');
        });
    });
});
