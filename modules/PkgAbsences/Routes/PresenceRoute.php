<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\PresenceController;

// Routes de gestion de l'entité Presence (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {
        Route::get('presences/{id}/field/{field}/meta', [PresenceController::class, 'fieldMeta'])
            ->name('presences.field.meta');
        Route::patch('presences/{id}/inline', [PresenceController::class, 'patchInline'])
            ->name('presences.patchInline');

        Route::get('presences/getData', [PresenceController::class, 'getData'])
            ->name('presences.getData');

        Route::post('presences/bulk-delete', [PresenceController::class, 'bulkDelete'])
            ->name('presences.bulkDelete');
        Route::post('presences/bulk-update', [PresenceController::class, 'bulkUpdate'])
            ->name('presences.bulkUpdate');
        Route::post('presences/data-calcul', [PresenceController::class, 'dataCalcul'])
            ->name('presences.dataCalcul');
        Route::post('presences/update-attributes', [PresenceController::class, 'updateAttributes'])
            ->name('presences.updateAttributes');

        Route::resource('presences', PresenceController::class)
            ->parameters(['presences' => 'presence']);

        Route::prefix('data')->group(function () {
            Route::post('presences/import', [PresenceController::class, 'import'])
                ->name('presences.import');
            Route::get('presences/export/{format}', [PresenceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('presences.export');
        });
    });
});
