<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgTableauBord\Controllers\BordereauxOfficielController;

// Routes de gestion de l'entité BordereauxOfficiel (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgTableauBord')->group(function () {
        Route::get('bordereauxOfficiels/{id}/field/{field}/meta', [BordereauxOfficielController::class, 'fieldMeta'])
            ->name('bordereauxOfficiels.field.meta');
        Route::patch('bordereauxOfficiels/{id}/inline', [BordereauxOfficielController::class, 'patchInline'])
            ->name('bordereauxOfficiels.patchInline');

        Route::get('bordereauxOfficiels/getData', [BordereauxOfficielController::class, 'getData'])
            ->name('bordereauxOfficiels.getData');

        Route::post('bordereauxOfficiels/bulk-delete', [BordereauxOfficielController::class, 'bulkDelete'])
            ->name('bordereauxOfficiels.bulkDelete');
        Route::post('bordereauxOfficiels/bulk-update', [BordereauxOfficielController::class, 'bulkUpdate'])
            ->name('bordereauxOfficiels.bulkUpdate');
        Route::post('bordereauxOfficiels/data-calcul', [BordereauxOfficielController::class, 'dataCalcul'])
            ->name('bordereauxOfficiels.dataCalcul');
        Route::post('bordereauxOfficiels/update-attributes', [BordereauxOfficielController::class, 'updateAttributes'])
            ->name('bordereauxOfficiels.updateAttributes');

        Route::resource('bordereauxOfficiels', BordereauxOfficielController::class)
            ->parameters(['bordereauxOfficiels' => 'bordereauxOfficiel']);

        Route::prefix('data')->group(function () {
            Route::post('bordereauxOfficiels/import', [BordereauxOfficielController::class, 'import'])
                ->name('bordereauxOfficiels.import');
            Route::get('bordereauxOfficiels/export/{format}', [BordereauxOfficielController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('bordereauxOfficiels.export');
        });
    });
});
