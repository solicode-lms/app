<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAutorisation\Controllers\UserController;

// Routes de gestion de l'entité User (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAutorisation')->group(function () {
        Route::get('users/{id}/field/{field}/meta', [UserController::class, 'fieldMeta'])
            ->name('users.field.meta');
        Route::patch('users/{id}/inline', [UserController::class, 'patchInline'])
            ->name('users.patchInline');

        Route::get('users/getData', [UserController::class, 'getData'])
            ->name('users.getData');

        Route::post('users/bulk-delete', [UserController::class, 'bulkDelete'])
            ->name('users.bulkDelete');
        Route::post('users/bulk-update', [UserController::class, 'bulkUpdate'])
            ->name('users.bulkUpdate');
        Route::post('users/data-calcul', [UserController::class, 'dataCalcul'])
            ->name('users.dataCalcul');
        Route::post('users/update-attributes', [UserController::class, 'updateAttributes'])
            ->name('users.updateAttributes');

        Route::resource('users', UserController::class)
            ->parameters(['users' => 'user']);

        Route::prefix('data')->group(function () {
            Route::post('users/import', [UserController::class, 'import'])
                ->name('users.import');
            Route::get('users/export/{format}', [UserController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('users.export');
        });

        Route::get('users/initPassword/{id}', [UserController::class, 'initPassword'])
            ->name('users.initPassword');
    });
});
