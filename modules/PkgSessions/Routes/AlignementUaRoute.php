<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgSessions\Controllers\AlignementUaController;

// Routes de gestion de l'entité AlignementUa (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgSessions')->group(function () {
        Route::get('alignementUas/{id}/field/{field}/meta', [AlignementUaController::class, 'fieldMeta'])
            ->name('alignementUas.field.meta');
        Route::patch('alignementUas/{id}/inline', [AlignementUaController::class, 'patchInline'])
            ->name('alignementUas.patchInline');

        Route::get('alignementUas/getData', [AlignementUaController::class, 'getData'])
            ->name('alignementUas.getData');

        Route::post('alignementUas/bulk-delete', [AlignementUaController::class, 'bulkDelete'])
            ->name('alignementUas.bulkDelete');
        Route::post('alignementUas/bulk-update', [AlignementUaController::class, 'bulkUpdate'])
            ->name('alignementUas.bulkUpdate');
        Route::post('alignementUas/data-calcul', [AlignementUaController::class, 'dataCalcul'])
            ->name('alignementUas.dataCalcul');
        Route::post('alignementUas/update-attributes', [AlignementUaController::class, 'updateAttributes'])
            ->name('alignementUas.updateAttributes');

        Route::resource('alignementUas', AlignementUaController::class)
            ->parameters(['alignementUas' => 'alignementUa']);

        Route::prefix('data')->group(function () {
            Route::post('alignementUas/import', [AlignementUaController::class, 'import'])
                ->name('alignementUas.import');
            Route::get('alignementUas/export/{format}', [AlignementUaController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('alignementUas.export');
        });
    });
});
