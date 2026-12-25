<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\PresenceTacheAbsenceController;

// Routes de gestion de l'entité PresenceTacheAbsence (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {
        Route::get('presenceTacheAbsences/{id}/field/{field}/meta', [PresenceTacheAbsenceController::class, 'fieldMeta'])
            ->name('presenceTacheAbsences.field.meta');
        Route::patch('presenceTacheAbsences/{id}/inline', [PresenceTacheAbsenceController::class, 'patchInline'])
            ->name('presenceTacheAbsences.patchInline');

        Route::get('presenceTacheAbsences/getData', [PresenceTacheAbsenceController::class, 'getData'])
            ->name('presenceTacheAbsences.getData');

        Route::post('presenceTacheAbsences/bulk-delete', [PresenceTacheAbsenceController::class, 'bulkDelete'])
            ->name('presenceTacheAbsences.bulkDelete');
        Route::post('presenceTacheAbsences/bulk-update', [PresenceTacheAbsenceController::class, 'bulkUpdate'])
            ->name('presenceTacheAbsences.bulkUpdate');
        Route::post('presenceTacheAbsences/data-calcul', [PresenceTacheAbsenceController::class, 'dataCalcul'])
            ->name('presenceTacheAbsences.dataCalcul');
        Route::post('presenceTacheAbsences/update-attributes', [PresenceTacheAbsenceController::class, 'updateAttributes'])
            ->name('presenceTacheAbsences.updateAttributes');

        Route::resource('presenceTacheAbsences', PresenceTacheAbsenceController::class)
            ->parameters(['presenceTacheAbsences' => 'presenceTacheAbsence']);

        Route::prefix('data')->group(function () {
            Route::post('presenceTacheAbsences/import', [PresenceTacheAbsenceController::class, 'import'])
                ->name('presenceTacheAbsences.import');
            Route::get('presenceTacheAbsences/export/{format}', [PresenceTacheAbsenceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('presenceTacheAbsences.export');
        });
    });
});
