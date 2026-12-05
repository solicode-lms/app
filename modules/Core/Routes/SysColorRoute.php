<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\SysColorController;

// Routes de gestion de l'entité SysColor (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/Core')->group(function () {
        Route::get('sysColors/{id}/field/{field}/meta', [SysColorController::class, 'fieldMeta'])
            ->name('sysColors.field.meta');
        Route::patch('sysColors/{id}/inline', [SysColorController::class, 'patchInline'])
            ->name('sysColors.patchInline');

        Route::get('sysColors/getData', [SysColorController::class, 'getData'])
            ->name('sysColors.getData');

        Route::post('sysColors/bulk-delete', [SysColorController::class, 'bulkDelete'])
            ->name('sysColors.bulkDelete');
        Route::post('sysColors/bulk-update', [SysColorController::class, 'bulkUpdate'])
            ->name('sysColors.bulkUpdate');
        Route::post('sysColors/data-calcul', [SysColorController::class, 'dataCalcul'])
            ->name('sysColors.dataCalcul');
        Route::post('sysColors/update-attributes', [SysColorController::class, 'updateAttributes'])
            ->name('sysColors.updateAttributes');

        Route::resource('sysColors', SysColorController::class)
            ->parameters(['sysColors' => 'sysColor']);

        Route::prefix('data')->group(function () {
            Route::post('sysColors/import', [SysColorController::class, 'import'])
                ->name('sysColors.import');
            Route::get('sysColors/export/{format}', [SysColorController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('sysColors.export');
        });
    });
});
