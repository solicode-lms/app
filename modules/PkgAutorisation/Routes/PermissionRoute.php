<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAutorisation\Controllers\PermissionController;

// Routes de gestion de l'entité Permission (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAutorisation')->group(function () {
        Route::get('permissions/{id}/field/{field}/meta', [PermissionController::class, 'fieldMeta'])
            ->name('permissions.field.meta');
        Route::patch('permissions/{id}/inline', [PermissionController::class, 'patchInline'])
            ->name('permissions.patchInline');

        Route::get('permissions/getData', [PermissionController::class, 'getData'])
            ->name('permissions.getData');

        Route::post('permissions/bulk-delete', [PermissionController::class, 'bulkDelete'])
            ->name('permissions.bulkDelete');
        Route::post('permissions/bulk-update', [PermissionController::class, 'bulkUpdate'])
            ->name('permissions.bulkUpdate');
        Route::post('permissions/data-calcul', [PermissionController::class, 'dataCalcul'])
            ->name('permissions.dataCalcul');
        Route::post('permissions/update-attributes', [PermissionController::class, 'updateAttributes'])
            ->name('permissions.updateAttributes');

        Route::resource('permissions', PermissionController::class)
            ->parameters(['permissions' => 'permission']);

        Route::prefix('data')->group(function () {
            Route::post('permissions/import', [PermissionController::class, 'import'])
                ->name('permissions.import');
            Route::get('permissions/export/{format}', [PermissionController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('permissions.export');
        });
    });
});
