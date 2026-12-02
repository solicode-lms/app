<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\PresenceController;

// routes for presence management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {

        // Edition inline
        Route::get('presences/{id}/field/{field}/meta', [PresenceController::class, 'fieldMeta'])
            ->name('presences.field.meta');
        Route::patch('presences/{id}/inline', [PresenceController::class, 'patchInline'])
            ->name('presences.patchInline');

        Route::get('presences/getData', [PresenceController::class, 'getData'])->name('presences.getData');
        // ✅ Route JSON
        Route::get('presences/json/{id}', [PresenceController::class, 'getPresence'])
            ->name('presences.getById');
        // bulk - edit and delete
        Route::post('presences/bulk-delete', [PresenceController::class, 'bulkDelete'])
        ->name('presences.bulkDelete');
        Route::get('presences/bulk-edit', [PresenceController::class, 'bulkEditForm'])
        ->name('presences.bulkEdit');
        Route::post('presences/bulk-update', [PresenceController::class, 'bulkUpdate'])
        ->name('presences.bulkUpdate');

        Route::resource('presences', PresenceController::class)
            ->parameters(['presences' => 'presence']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('presences/import', [PresenceController::class, 'import'])->name('presences.import');
            Route::get('presences/export/{format}', [PresenceController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('presences.export');

        });

        Route::post('presences/data-calcul', [PresenceController::class, 'dataCalcul'])->name('presences.dataCalcul');
        Route::post('presences/update-attributes', [PresenceController::class, 'updateAttributes'])->name('presences.updateAttributes');

    

    });
});
