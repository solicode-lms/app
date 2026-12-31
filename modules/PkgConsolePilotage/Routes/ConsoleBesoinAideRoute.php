<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgConsolePilotage\Controllers\ConsoleBesoinAideController;

// Routes de gestion de l'entité ConsoleBesoinAide (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgConsolePilotage')->group(function () {
        Route::get('consoleBesoinAides/{id}/field/{field}/meta', [ConsoleBesoinAideController::class, 'fieldMeta'])
            ->name('consoleBesoinAides.field.meta');
        Route::patch('consoleBesoinAides/{id}/inline', [ConsoleBesoinAideController::class, 'patchInline'])
            ->name('consoleBesoinAides.patchInline');

        Route::get('consoleBesoinAides/getData', [ConsoleBesoinAideController::class, 'getData'])
            ->name('consoleBesoinAides.getData');

        Route::post('consoleBesoinAides/bulk-delete', [ConsoleBesoinAideController::class, 'bulkDelete'])
            ->name('consoleBesoinAides.bulkDelete');
        Route::post('consoleBesoinAides/bulk-update', [ConsoleBesoinAideController::class, 'bulkUpdate'])
            ->name('consoleBesoinAides.bulkUpdate');
        Route::post('consoleBesoinAides/data-calcul', [ConsoleBesoinAideController::class, 'dataCalcul'])
            ->name('consoleBesoinAides.dataCalcul');
        Route::post('consoleBesoinAides/update-attributes', [ConsoleBesoinAideController::class, 'updateAttributes'])
            ->name('consoleBesoinAides.updateAttributes');

        Route::resource('consoleBesoinAides', ConsoleBesoinAideController::class)
            ->parameters(['consoleBesoinAides' => 'consoleBesoinAide']);

        Route::prefix('data')->group(function () {
            Route::post('consoleBesoinAides/import', [ConsoleBesoinAideController::class, 'import'])
                ->name('consoleBesoinAides.import');
            Route::get('consoleBesoinAides/export/{format}', [ConsoleBesoinAideController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('consoleBesoinAides.export');
        });
    });
});
