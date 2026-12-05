<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgFormation\Controllers\FormateurController;

// Routes de gestion de l'entité Formateur (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgFormation')->group(function () {
        Route::get('formateurs/{id}/field/{field}/meta', [FormateurController::class, 'fieldMeta'])
            ->name('formateurs.field.meta');
        Route::patch('formateurs/{id}/inline', [FormateurController::class, 'patchInline'])
            ->name('formateurs.patchInline');

        Route::get('formateurs/getData', [FormateurController::class, 'getData'])
            ->name('formateurs.getData');

        Route::post('formateurs/bulk-delete', [FormateurController::class, 'bulkDelete'])
            ->name('formateurs.bulkDelete');
        Route::post('formateurs/bulk-update', [FormateurController::class, 'bulkUpdate'])
            ->name('formateurs.bulkUpdate');
        Route::post('formateurs/data-calcul', [FormateurController::class, 'dataCalcul'])
            ->name('formateurs.dataCalcul');
        Route::post('formateurs/update-attributes', [FormateurController::class, 'updateAttributes'])
            ->name('formateurs.updateAttributes');

        Route::resource('formateurs', FormateurController::class)
            ->parameters(['formateurs' => 'formateur']);

        Route::prefix('data')->group(function () {
            Route::post('formateurs/import', [FormateurController::class, 'import'])
                ->name('formateurs.import');
            Route::get('formateurs/export/{format}', [FormateurController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('formateurs.export');
        });

        Route::get('formateurs/initPassword/{id}', [FormateurController::class, 'initPassword'])
            ->name('formateurs.initPassword');
    });
});
