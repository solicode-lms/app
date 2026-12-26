<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgQcm\Controllers\QcmController;

// Routes de gestion de l'entité Qcm (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgQcm')->group(function () {
        Route::get('qcms/{id}/field/{field}/meta', [QcmController::class, 'fieldMeta'])
            ->name('qcms.field.meta');
        Route::patch('qcms/{id}/inline', [QcmController::class, 'patchInline'])
            ->name('qcms.patchInline');

        Route::get('qcms/getData', [QcmController::class, 'getData'])
            ->name('qcms.getData');

        Route::post('qcms/bulk-delete', [QcmController::class, 'bulkDelete'])
            ->name('qcms.bulkDelete');
        Route::post('qcms/bulk-update', [QcmController::class, 'bulkUpdate'])
            ->name('qcms.bulkUpdate');
        Route::post('qcms/data-calcul', [QcmController::class, 'dataCalcul'])
            ->name('qcms.dataCalcul');
        Route::post('qcms/update-attributes', [QcmController::class, 'updateAttributes'])
            ->name('qcms.updateAttributes');

        Route::resource('qcms', QcmController::class)
            ->parameters(['qcms' => 'qcm']);

        Route::prefix('data')->group(function () {
            Route::post('qcms/import', [QcmController::class, 'import'])
                ->name('qcms.import');
            Route::get('qcms/export/{format}', [QcmController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('qcms.export');
        });
    });
});
