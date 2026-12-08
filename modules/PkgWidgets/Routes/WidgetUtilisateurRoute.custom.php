<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgWidgets\Controllers\WidgetUtilisateurController;

Route::middleware('auth')
    ->prefix('/admin/PkgWidgets')
    ->group(function () {
        Route::post('widgetUtilisateurs/save-preference', [WidgetUtilisateurController::class, 'savePreference'])
            ->name('widgetUtilisateurs.savePreference');
        Route::post('widgetUtilisateurs/reorder', [WidgetUtilisateurController::class, 'reorderPreferences'])
            ->name('widgetUtilisateurs.reorder');
        Route::post('widgetUtilisateurs/reset-preferences', [WidgetUtilisateurController::class, 'resetPreferences'])
            ->name('widgetUtilisateurs.resetPreferences');
        Route::get('widgetUtilisateurs/filter-context-options', [WidgetUtilisateurController::class, 'filterContextOptions'])
            ->name('widgetUtilisateurs.filterContextOptions');
        Route::post('snapshots/capturer', [WidgetUtilisateurController::class, 'captureSnapshot'])
            ->name('widgetUtilisateurs.captureSnapshot');
        Route::get('snapshots/historique', [WidgetUtilisateurController::class, 'snapshotHistorique'])
            ->name('widgetUtilisateurs.snapshotHistorique');
    });
