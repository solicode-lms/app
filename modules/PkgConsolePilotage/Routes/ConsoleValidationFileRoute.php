<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgConsolePilotage\Controllers\ConsoleValidationFileController;

// Routes de gestion de l'entité ConsoleValidationFile (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgConsolePilotage')->group(function () {
        Route::get('consoleValidationFiles/{id}/field/{field}/meta', [ConsoleValidationFileController::class, 'fieldMeta'])
            ->name('consoleValidationFiles.field.meta');
        Route::patch('consoleValidationFiles/{id}/inline', [ConsoleValidationFileController::class, 'patchInline'])
            ->name('consoleValidationFiles.patchInline');

        Route::get('consoleValidationFiles/getData', [ConsoleValidationFileController::class, 'getData'])
            ->name('consoleValidationFiles.getData');

        Route::post('consoleValidationFiles/bulk-delete', [ConsoleValidationFileController::class, 'bulkDelete'])
            ->name('consoleValidationFiles.bulkDelete');
        Route::post('consoleValidationFiles/bulk-update', [ConsoleValidationFileController::class, 'bulkUpdate'])
            ->name('consoleValidationFiles.bulkUpdate');
        Route::post('consoleValidationFiles/data-calcul', [ConsoleValidationFileController::class, 'dataCalcul'])
            ->name('consoleValidationFiles.dataCalcul');
        Route::post('consoleValidationFiles/update-attributes', [ConsoleValidationFileController::class, 'updateAttributes'])
            ->name('consoleValidationFiles.updateAttributes');

        Route::resource('consoleValidationFiles', ConsoleValidationFileController::class)
            ->parameters(['consoleValidationFiles' => 'consoleValidationFile']);

        Route::prefix('data')->group(function () {
            Route::post('consoleValidationFiles/import', [ConsoleValidationFileController::class, 'import'])
                ->name('consoleValidationFiles.import');
            Route::get('consoleValidationFiles/export/{format}', [ConsoleValidationFileController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('consoleValidationFiles.export');
        });
    });
});
