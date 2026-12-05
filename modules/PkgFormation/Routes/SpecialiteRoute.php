<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgFormation\Controllers\SpecialiteController;

// Routes de gestion de l'entité Specialite (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgFormation')->group(function () {
        Route::get('specialites/{id}/field/{field}/meta', [SpecialiteController::class, 'fieldMeta'])
            ->name('specialites.field.meta');
        Route::patch('specialites/{id}/inline', [SpecialiteController::class, 'patchInline'])
            ->name('specialites.patchInline');

        Route::get('specialites/getData', [SpecialiteController::class, 'getData'])
            ->name('specialites.getData');

        Route::post('specialites/bulk-delete', [SpecialiteController::class, 'bulkDelete'])
            ->name('specialites.bulkDelete');
        Route::post('specialites/bulk-update', [SpecialiteController::class, 'bulkUpdate'])
            ->name('specialites.bulkUpdate');
        Route::post('specialites/data-calcul', [SpecialiteController::class, 'dataCalcul'])
            ->name('specialites.dataCalcul');
        Route::post('specialites/update-attributes', [SpecialiteController::class, 'updateAttributes'])
            ->name('specialites.updateAttributes');

        Route::resource('specialites', SpecialiteController::class)
            ->parameters(['specialites' => 'specialite']);

        Route::prefix('data')->group(function () {
            Route::post('specialites/import', [SpecialiteController::class, 'import'])
                ->name('specialites.import');
            Route::get('specialites/export/{format}', [SpecialiteController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('specialites.export');
        });
    });
});
