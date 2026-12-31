<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgConsolePilotage\Controllers\ConsoleEncadrementTutoController;

// Routes de gestion de l'entité ConsoleEncadrementTuto (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgConsolePilotage')->group(function () {
        Route::get('consoleEncadrementTutos/{id}/field/{field}/meta', [ConsoleEncadrementTutoController::class, 'fieldMeta'])
            ->name('consoleEncadrementTutos.field.meta');
        Route::patch('consoleEncadrementTutos/{id}/inline', [ConsoleEncadrementTutoController::class, 'patchInline'])
            ->name('consoleEncadrementTutos.patchInline');

        Route::get('consoleEncadrementTutos/getData', [ConsoleEncadrementTutoController::class, 'getData'])
            ->name('consoleEncadrementTutos.getData');

        Route::post('consoleEncadrementTutos/bulk-delete', [ConsoleEncadrementTutoController::class, 'bulkDelete'])
            ->name('consoleEncadrementTutos.bulkDelete');
        Route::post('consoleEncadrementTutos/bulk-update', [ConsoleEncadrementTutoController::class, 'bulkUpdate'])
            ->name('consoleEncadrementTutos.bulkUpdate');
        Route::post('consoleEncadrementTutos/data-calcul', [ConsoleEncadrementTutoController::class, 'dataCalcul'])
            ->name('consoleEncadrementTutos.dataCalcul');
        Route::post('consoleEncadrementTutos/update-attributes', [ConsoleEncadrementTutoController::class, 'updateAttributes'])
            ->name('consoleEncadrementTutos.updateAttributes');

        Route::resource('consoleEncadrementTutos', ConsoleEncadrementTutoController::class)
            ->parameters(['consoleEncadrementTutos' => 'consoleEncadrementTuto']);

        Route::prefix('data')->group(function () {
            Route::post('consoleEncadrementTutos/import', [ConsoleEncadrementTutoController::class, 'import'])
                ->name('consoleEncadrementTutos.import');
            Route::get('consoleEncadrementTutos/export/{format}', [ConsoleEncadrementTutoController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('consoleEncadrementTutos.export');
        });
    });
});
