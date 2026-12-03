<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\PresenceTacheAbsenceController;

// routes for presenceTacheAbsence management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {

        // Edition inline
        Route::get('presenceTacheAbsences/{id}/field/{field}/meta', [PresenceTacheAbsenceController::class, 'fieldMeta'])
            ->name('presenceTacheAbsences.field.meta');
        Route::patch('presenceTacheAbsences/{id}/inline', [PresenceTacheAbsenceController::class, 'patchInline'])
            ->name('presenceTacheAbsences.patchInline');

        Route::get('presenceTacheAbsences/getData', [PresenceTacheAbsenceController::class, 'getData'])->name('presenceTacheAbsences.getData');
        // ✅ Route JSON
        Route::get('presenceTacheAbsences/json/{id}', [PresenceTacheAbsenceController::class, 'getPresenceTacheAbsence'])
            ->name('presenceTacheAbsences.getById');
        // bulk - edit and delete
        Route::post('presenceTacheAbsences/bulk-delete', [PresenceTacheAbsenceController::class, 'bulkDelete'])
        ->name('presenceTacheAbsences.bulkDelete');
        Route::get('presenceTacheAbsences/bulk-edit', [PresenceTacheAbsenceController::class, 'bulkEditForm'])
        ->name('presenceTacheAbsences.bulkEdit');
        Route::post('presenceTacheAbsences/bulk-update', [PresenceTacheAbsenceController::class, 'bulkUpdate'])
        ->name('presenceTacheAbsences.bulkUpdate');

        Route::resource('presenceTacheAbsences', PresenceTacheAbsenceController::class)
            ->parameters(['presenceTacheAbsences' => 'presenceTacheAbsence']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('presenceTacheAbsences/import', [PresenceTacheAbsenceController::class, 'import'])->name('presenceTacheAbsences.import');
            Route::get('presenceTacheAbsences/export/{format}', [PresenceTacheAbsenceController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('presenceTacheAbsences.export');

        });

        Route::post('presenceTacheAbsences/data-calcul', [PresenceTacheAbsenceController::class, 'dataCalcul'])->name('presenceTacheAbsences.dataCalcul');
        Route::post('presenceTacheAbsences/update-attributes', [PresenceTacheAbsenceController::class, 'updateAttributes'])->name('presenceTacheAbsences.updateAttributes');

    

    });
});
