<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgFormation\Controllers\ModuleController;

// Routes de gestion de l'entité Module (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgFormation')->group(function () {
        Route::get('modules/{id}/field/{field}/meta', [ModuleController::class, 'fieldMeta'])
            ->name('modules.field.meta');
        Route::patch('modules/{id}/inline', [ModuleController::class, 'patchInline'])
            ->name('modules.patchInline');

        Route::get('modules/getData', [ModuleController::class, 'getData'])
            ->name('modules.getData');

        Route::post('modules/bulk-delete', [ModuleController::class, 'bulkDelete'])
            ->name('modules.bulkDelete');
        Route::post('modules/bulk-update', [ModuleController::class, 'bulkUpdate'])
            ->name('modules.bulkUpdate');
        Route::post('modules/data-calcul', [ModuleController::class, 'dataCalcul'])
            ->name('modules.dataCalcul');
        Route::post('modules/update-attributes', [ModuleController::class, 'updateAttributes'])
            ->name('modules.updateAttributes');

        Route::resource('modules', ModuleController::class)
            ->parameters(['modules' => 'module']);

        Route::prefix('data')->group(function () {
            Route::post('modules/import', [ModuleController::class, 'import'])
                ->name('modules.import');
            Route::get('modules/export/{format}', [ModuleController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('modules.export');
        });
    });
});
