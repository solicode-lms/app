<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappPackageController;

// Routes de gestion de l'entité GappPackage (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('gappPackages/{id}/field/{field}/meta', [GappPackageController::class, 'fieldMeta'])
            ->name('gappPackages.field.meta');
        Route::patch('gappPackages/{id}/inline', [GappPackageController::class, 'patchInline'])
            ->name('gappPackages.patchInline');

        Route::get('gappPackages/getData', [GappPackageController::class, 'getData'])
            ->name('gappPackages.getData');

        Route::post('gappPackages/bulk-delete', [GappPackageController::class, 'bulkDelete'])
            ->name('gappPackages.bulkDelete');
        Route::post('gappPackages/bulk-update', [GappPackageController::class, 'bulkUpdate'])
            ->name('gappPackages.bulkUpdate');
        Route::post('gappPackages/data-calcul', [GappPackageController::class, 'dataCalcul'])
            ->name('gappPackages.dataCalcul');
        Route::post('gappPackages/update-attributes', [GappPackageController::class, 'updateAttributes'])
            ->name('gappPackages.updateAttributes');

        Route::resource('gappPackages', GappPackageController::class)
            ->parameters(['gappPackages' => 'gappPackage']);

        Route::prefix('data')->group(function () {
            Route::post('gappPackages/import', [GappPackageController::class, 'import'])
                ->name('gappPackages.import');
            Route::get('gappPackages/export/{format}', [GappPackageController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('gappPackages.export');
        });
    });
});
