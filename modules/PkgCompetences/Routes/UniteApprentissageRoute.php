<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCompetences\Controllers\UniteApprentissageController;

// Routes de gestion de l'entité UniteApprentissage (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCompetences')->group(function () {
        Route::get('uniteApprentissages/{id}/field/{field}/meta', [UniteApprentissageController::class, 'fieldMeta'])
            ->name('uniteApprentissages.field.meta');
        Route::patch('uniteApprentissages/{id}/inline', [UniteApprentissageController::class, 'patchInline'])
            ->name('uniteApprentissages.patchInline');

        Route::get('uniteApprentissages/getData', [UniteApprentissageController::class, 'getData'])
            ->name('uniteApprentissages.getData');

        Route::post('uniteApprentissages/bulk-delete', [UniteApprentissageController::class, 'bulkDelete'])
            ->name('uniteApprentissages.bulkDelete');
        Route::post('uniteApprentissages/bulk-update', [UniteApprentissageController::class, 'bulkUpdate'])
            ->name('uniteApprentissages.bulkUpdate');
        Route::post('uniteApprentissages/data-calcul', [UniteApprentissageController::class, 'dataCalcul'])
            ->name('uniteApprentissages.dataCalcul');
        Route::post('uniteApprentissages/update-attributes', [UniteApprentissageController::class, 'updateAttributes'])
            ->name('uniteApprentissages.updateAttributes');

        Route::resource('uniteApprentissages', UniteApprentissageController::class)
            ->parameters(['uniteApprentissages' => 'uniteApprentissage']);

        Route::prefix('data')->group(function () {
            Route::post('uniteApprentissages/import', [UniteApprentissageController::class, 'import'])
                ->name('uniteApprentissages.import');
            Route::get('uniteApprentissages/export/{format}', [UniteApprentissageController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('uniteApprentissages.export');
        });
    });
});
