<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCreationProjet\Controllers\ResourceController;

// Routes de gestion de l'entité Resource (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationProjet')->group(function () {
        Route::get('resources/{id}/field/{field}/meta', [ResourceController::class, 'fieldMeta'])
            ->name('resources.field.meta');
        Route::patch('resources/{id}/inline', [ResourceController::class, 'patchInline'])
            ->name('resources.patchInline');

        Route::get('resources/getData', [ResourceController::class, 'getData'])
            ->name('resources.getData');

        Route::post('resources/bulk-delete', [ResourceController::class, 'bulkDelete'])
            ->name('resources.bulkDelete');
        Route::post('resources/bulk-update', [ResourceController::class, 'bulkUpdate'])
            ->name('resources.bulkUpdate');
        Route::post('resources/data-calcul', [ResourceController::class, 'dataCalcul'])
            ->name('resources.dataCalcul');
        Route::post('resources/update-attributes', [ResourceController::class, 'updateAttributes'])
            ->name('resources.updateAttributes');

        Route::resource('resources', ResourceController::class)
            ->parameters(['resources' => 'resource']);

        Route::prefix('data')->group(function () {
            Route::post('resources/import', [ResourceController::class, 'import'])
                ->name('resources.import');
            Route::get('resources/export/{format}', [ResourceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('resources.export');
        });
    });
});
