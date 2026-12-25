<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAutorisation\Controllers\RoleController;

// Routes de gestion de l'entité Role (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAutorisation')->group(function () {
        Route::get('roles/{id}/field/{field}/meta', [RoleController::class, 'fieldMeta'])
            ->name('roles.field.meta');
        Route::patch('roles/{id}/inline', [RoleController::class, 'patchInline'])
            ->name('roles.patchInline');

        Route::get('roles/getData', [RoleController::class, 'getData'])
            ->name('roles.getData');

        Route::post('roles/bulk-delete', [RoleController::class, 'bulkDelete'])
            ->name('roles.bulkDelete');
        Route::post('roles/bulk-update', [RoleController::class, 'bulkUpdate'])
            ->name('roles.bulkUpdate');
        Route::post('roles/data-calcul', [RoleController::class, 'dataCalcul'])
            ->name('roles.dataCalcul');
        Route::post('roles/update-attributes', [RoleController::class, 'updateAttributes'])
            ->name('roles.updateAttributes');

        Route::resource('roles', RoleController::class)
            ->parameters(['roles' => 'role']);

        Route::prefix('data')->group(function () {
            Route::post('roles/import', [RoleController::class, 'import'])
                ->name('roles.import');
            Route::get('roles/export/{format}', [RoleController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('roles.export');
        });
    });
});
