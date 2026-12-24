<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\EPackageController;

// Routes de gestion de l'entité EPackage (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('ePackages/{id}/field/{field}/meta', [EPackageController::class, 'fieldMeta'])
            ->name('ePackages.field.meta');
        Route::patch('ePackages/{id}/inline', [EPackageController::class, 'patchInline'])
            ->name('ePackages.patchInline');

        Route::get('ePackages/getData', [EPackageController::class, 'getData'])
            ->name('ePackages.getData');

        Route::post('ePackages/bulk-delete', [EPackageController::class, 'bulkDelete'])
            ->name('ePackages.bulkDelete');
        Route::post('ePackages/bulk-update', [EPackageController::class, 'bulkUpdate'])
            ->name('ePackages.bulkUpdate');
        Route::post('ePackages/data-calcul', [EPackageController::class, 'dataCalcul'])
            ->name('ePackages.dataCalcul');
        Route::post('ePackages/update-attributes', [EPackageController::class, 'updateAttributes'])
            ->name('ePackages.updateAttributes');

        Route::resource('ePackages', EPackageController::class)
            ->parameters(['ePackages' => 'ePackage']);

        Route::prefix('data')->group(function () {
            Route::post('ePackages/import', [EPackageController::class, 'import'])
                ->name('ePackages.import');
            Route::get('ePackages/export/{format}', [EPackageController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('ePackages.export');
        });
    });
});
