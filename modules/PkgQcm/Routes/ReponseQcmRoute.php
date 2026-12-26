<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgQcm\Controllers\ReponseQcmController;

// Routes de gestion de l'entité ReponseQcm (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgQcm')->group(function () {
        Route::get('reponseQcms/{id}/field/{field}/meta', [ReponseQcmController::class, 'fieldMeta'])
            ->name('reponseQcms.field.meta');
        Route::patch('reponseQcms/{id}/inline', [ReponseQcmController::class, 'patchInline'])
            ->name('reponseQcms.patchInline');

        Route::get('reponseQcms/getData', [ReponseQcmController::class, 'getData'])
            ->name('reponseQcms.getData');

        Route::post('reponseQcms/bulk-delete', [ReponseQcmController::class, 'bulkDelete'])
            ->name('reponseQcms.bulkDelete');
        Route::post('reponseQcms/bulk-update', [ReponseQcmController::class, 'bulkUpdate'])
            ->name('reponseQcms.bulkUpdate');
        Route::post('reponseQcms/data-calcul', [ReponseQcmController::class, 'dataCalcul'])
            ->name('reponseQcms.dataCalcul');
        Route::post('reponseQcms/update-attributes', [ReponseQcmController::class, 'updateAttributes'])
            ->name('reponseQcms.updateAttributes');

        Route::resource('reponseQcms', ReponseQcmController::class)
            ->parameters(['reponseQcms' => 'reponseQcm']);

        Route::prefix('data')->group(function () {
            Route::post('reponseQcms/import', [ReponseQcmController::class, 'import'])
                ->name('reponseQcms.import');
            Route::get('reponseQcms/export/{format}', [ReponseQcmController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('reponseQcms.export');
        });
    });
});
