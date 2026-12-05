<?php
// Gapp v3

use Illuminate\Support\Facades\Route;
use Modules\PkgWidgets\Controllers\WidgetUtilisateurController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgWidgets')->group(function () {
        Route::get('widgetUtilisateurs/{id}/field/{field}/meta', [WidgetUtilisateurController::class, 'fieldMeta'])
            ->name('widgetUtilisateurs.field.meta');
        Route::patch('widgetUtilisateurs/{id}/inline', [WidgetUtilisateurController::class, 'patchInline'])
            ->name('widgetUtilisateurs.patchInline');

        Route::get('widgetUtilisateurs/getData', [WidgetUtilisateurController::class, 'getData'])
            ->name('widgetUtilisateurs.getData');
        Route::post('widgetUtilisateurs/save-preference', [WidgetUtilisateurController::class, 'savePreference'])
            ->name('widgetUtilisateurs.savePreference');
        Route::post('widgetUtilisateurs/reorder', [WidgetUtilisateurController::class, 'reorderPreferences'])
            ->name('widgetUtilisateurs.reorder');
        Route::post('widgetUtilisateurs/reset-preferences', [WidgetUtilisateurController::class, 'resetPreferences'])
            ->name('widgetUtilisateurs.resetPreferences');

        Route::post('widgetUtilisateurs/bulk-delete', [WidgetUtilisateurController::class, 'bulkDelete'])
            ->name('widgetUtilisateurs.bulkDelete');
        Route::post('widgetUtilisateurs/bulk-update', [WidgetUtilisateurController::class, 'bulkUpdate'])
            ->name('widgetUtilisateurs.bulkUpdate');
        Route::post('widgetUtilisateurs/data-calcul', [WidgetUtilisateurController::class, 'dataCalcul'])
            ->name('widgetUtilisateurs.dataCalcul');
        Route::post('widgetUtilisateurs/update-attributes', [WidgetUtilisateurController::class, 'updateAttributes'])
            ->name('widgetUtilisateurs.updateAttributes');

        Route::prefix('data')->group(function () {
            Route::post('widgetUtilisateurs/import', [WidgetUtilisateurController::class, 'import'])
                ->name('widgetUtilisateurs.import');
            Route::get('widgetUtilisateurs/export/{format}', [WidgetUtilisateurController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('widgetUtilisateurs.export');
        });

        Route::resource('widgetUtilisateurs', WidgetUtilisateurController::class)
            ->parameters(['widgetUtilisateurs' => 'widgetUtilisateur']);
    });
});
