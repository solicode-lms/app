<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprenants\Controllers\NationaliteController;

// Routes de gestion de l'entité Nationalite (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprenants')->group(function () {
        Route::get('nationalites/{id}/field/{field}/meta', [NationaliteController::class, 'fieldMeta'])
            ->name('nationalites.field.meta');
        Route::patch('nationalites/{id}/inline', [NationaliteController::class, 'patchInline'])
            ->name('nationalites.patchInline');

        Route::get('nationalites/getData', [NationaliteController::class, 'getData'])
            ->name('nationalites.getData');

        Route::post('nationalites/bulk-delete', [NationaliteController::class, 'bulkDelete'])
            ->name('nationalites.bulkDelete');
        Route::post('nationalites/bulk-update', [NationaliteController::class, 'bulkUpdate'])
            ->name('nationalites.bulkUpdate');
        Route::post('nationalites/data-calcul', [NationaliteController::class, 'dataCalcul'])
            ->name('nationalites.dataCalcul');
        Route::post('nationalites/update-attributes', [NationaliteController::class, 'updateAttributes'])
            ->name('nationalites.updateAttributes');

        Route::resource('nationalites', NationaliteController::class)
            ->parameters(['nationalites' => 'nationalite']);

        Route::prefix('data')->group(function () {
            Route::post('nationalites/import', [NationaliteController::class, 'import'])
                ->name('nationalites.import');
            Route::get('nationalites/export/{format}', [NationaliteController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('nationalites.export');
        });
    });
});
