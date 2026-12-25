<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\LiveCodingController;

// Routes de gestion de l'entité LiveCoding (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::get('liveCodings/{id}/field/{field}/meta', [LiveCodingController::class, 'fieldMeta'])
            ->name('liveCodings.field.meta');
        Route::patch('liveCodings/{id}/inline', [LiveCodingController::class, 'patchInline'])
            ->name('liveCodings.patchInline');

        Route::get('liveCodings/getData', [LiveCodingController::class, 'getData'])
            ->name('liveCodings.getData');

        Route::post('liveCodings/bulk-delete', [LiveCodingController::class, 'bulkDelete'])
            ->name('liveCodings.bulkDelete');
        Route::post('liveCodings/bulk-update', [LiveCodingController::class, 'bulkUpdate'])
            ->name('liveCodings.bulkUpdate');
        Route::post('liveCodings/data-calcul', [LiveCodingController::class, 'dataCalcul'])
            ->name('liveCodings.dataCalcul');
        Route::post('liveCodings/update-attributes', [LiveCodingController::class, 'updateAttributes'])
            ->name('liveCodings.updateAttributes');

        Route::resource('liveCodings', LiveCodingController::class)
            ->parameters(['liveCodings' => 'liveCoding']);

        Route::prefix('data')->group(function () {
            Route::post('liveCodings/import', [LiveCodingController::class, 'import'])
                ->name('liveCodings.import');
            Route::get('liveCodings/export/{format}', [LiveCodingController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('liveCodings.export');
        });
    });
});
