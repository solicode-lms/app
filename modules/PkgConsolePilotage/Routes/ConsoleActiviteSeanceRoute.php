<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgConsolePilotage\Controllers\ConsoleActiviteSeanceController;

// Routes de gestion de l'entité ConsoleActiviteSeance (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgConsolePilotage')->group(function () {
        Route::get('consoleActiviteSeances/{id}/field/{field}/meta', [ConsoleActiviteSeanceController::class, 'fieldMeta'])
            ->name('consoleActiviteSeances.field.meta');
        Route::patch('consoleActiviteSeances/{id}/inline', [ConsoleActiviteSeanceController::class, 'patchInline'])
            ->name('consoleActiviteSeances.patchInline');

        Route::get('consoleActiviteSeances/getData', [ConsoleActiviteSeanceController::class, 'getData'])
            ->name('consoleActiviteSeances.getData');

        Route::post('consoleActiviteSeances/bulk-delete', [ConsoleActiviteSeanceController::class, 'bulkDelete'])
            ->name('consoleActiviteSeances.bulkDelete');
        Route::post('consoleActiviteSeances/bulk-update', [ConsoleActiviteSeanceController::class, 'bulkUpdate'])
            ->name('consoleActiviteSeances.bulkUpdate');
        Route::post('consoleActiviteSeances/data-calcul', [ConsoleActiviteSeanceController::class, 'dataCalcul'])
            ->name('consoleActiviteSeances.dataCalcul');
        Route::post('consoleActiviteSeances/update-attributes', [ConsoleActiviteSeanceController::class, 'updateAttributes'])
            ->name('consoleActiviteSeances.updateAttributes');

        Route::resource('consoleActiviteSeances', ConsoleActiviteSeanceController::class)
            ->parameters(['consoleActiviteSeances' => 'consoleActiviteSeance']);

        Route::prefix('data')->group(function () {
            Route::post('consoleActiviteSeances/import', [ConsoleActiviteSeanceController::class, 'import'])
                ->name('consoleActiviteSeances.import');
            Route::get('consoleActiviteSeances/export/{format}', [ConsoleActiviteSeanceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('consoleActiviteSeances.export');
        });
    });
});
