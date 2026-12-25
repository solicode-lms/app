<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAutorisation\Controllers\ProfileController;

// Routes de gestion de l'entité Profile (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAutorisation')->group(function () {
        Route::get('profiles/{id}/field/{field}/meta', [ProfileController::class, 'fieldMeta'])
            ->name('profiles.field.meta');
        Route::patch('profiles/{id}/inline', [ProfileController::class, 'patchInline'])
            ->name('profiles.patchInline');

        Route::get('profiles/getData', [ProfileController::class, 'getData'])
            ->name('profiles.getData');

        Route::post('profiles/bulk-delete', [ProfileController::class, 'bulkDelete'])
            ->name('profiles.bulkDelete');
        Route::post('profiles/bulk-update', [ProfileController::class, 'bulkUpdate'])
            ->name('profiles.bulkUpdate');
        Route::post('profiles/data-calcul', [ProfileController::class, 'dataCalcul'])
            ->name('profiles.dataCalcul');
        Route::post('profiles/update-attributes', [ProfileController::class, 'updateAttributes'])
            ->name('profiles.updateAttributes');

        Route::resource('profiles', ProfileController::class)
            ->parameters(['profiles' => 'profile']);

        Route::prefix('data')->group(function () {
            Route::post('profiles/import', [ProfileController::class, 'import'])
                ->name('profiles.import');
            Route::get('profiles/export/{format}', [ProfileController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('profiles.export');
        });
    });
});
