<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgConsolePilotage\Controllers\ConsoleAbsentsJourController;

// Routes de gestion de l'entité ConsoleAbsentsJour (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgConsolePilotage')->group(function () {
        Route::get('consoleAbsentsJours/{id}/field/{field}/meta', [ConsoleAbsentsJourController::class, 'fieldMeta'])
            ->name('consoleAbsentsJours.field.meta');
        Route::patch('consoleAbsentsJours/{id}/inline', [ConsoleAbsentsJourController::class, 'patchInline'])
            ->name('consoleAbsentsJours.patchInline');

        Route::get('consoleAbsentsJours/getData', [ConsoleAbsentsJourController::class, 'getData'])
            ->name('consoleAbsentsJours.getData');

        Route::post('consoleAbsentsJours/bulk-delete', [ConsoleAbsentsJourController::class, 'bulkDelete'])
            ->name('consoleAbsentsJours.bulkDelete');
        Route::post('consoleAbsentsJours/bulk-update', [ConsoleAbsentsJourController::class, 'bulkUpdate'])
            ->name('consoleAbsentsJours.bulkUpdate');
        Route::post('consoleAbsentsJours/data-calcul', [ConsoleAbsentsJourController::class, 'dataCalcul'])
            ->name('consoleAbsentsJours.dataCalcul');
        Route::post('consoleAbsentsJours/update-attributes', [ConsoleAbsentsJourController::class, 'updateAttributes'])
            ->name('consoleAbsentsJours.updateAttributes');

        Route::resource('consoleAbsentsJours', ConsoleAbsentsJourController::class)
            ->parameters(['consoleAbsentsJours' => 'consoleAbsentsJour']);

        Route::prefix('data')->group(function () {
            Route::post('consoleAbsentsJours/import', [ConsoleAbsentsJourController::class, 'import'])
                ->name('consoleAbsentsJours.import');
            Route::get('consoleAbsentsJours/export/{format}', [ConsoleAbsentsJourController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('consoleAbsentsJours.export');
        });
    });
});
