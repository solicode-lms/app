<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgWidgets\Controllers\GroupeDashboardConfigController;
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
        Route::post('widgetUtilisateurs/save-dashboard-settings', [WidgetUtilisateurController::class, 'saveDashboardSettings'])
            ->name('widgetUtilisateurs.saveDashboardSettings');
        Route::get('widgetUtilisateurs/filter-context-options', [WidgetUtilisateurController::class, 'filterContextOptions'])
            ->name('widgetUtilisateurs.filterContextOptions');
        Route::get('widgetUtilisateurs/check-updates', [WidgetUtilisateurController::class, 'checkUpdates'])
            ->name('widgetUtilisateurs.checkUpdates');
        Route::get('widgetUtilisateurs/render/{widget}', [WidgetUtilisateurController::class, 'renderSingleWidget'])
            ->name('widgetUtilisateurs.renderSingle');
        Route::post('widgetUtilisateurs/refresh-stats', [WidgetUtilisateurController::class, 'refreshStats'])
            ->name('widgetUtilisateurs.refreshStats');
        Route::post('widgetUtilisateurs/toggle-anonymization', [WidgetUtilisateurController::class, 'toggleAnonymization'])
            ->name('widgetUtilisateurs.toggleAnonymization');

        Route::get('groupe-dashboard-config', [GroupeDashboardConfigController::class, 'index'])
            ->name('widgetUtilisateurs.groupeDashboard.index');
        Route::post('groupe-dashboard-config/projet-actif', [GroupeDashboardConfigController::class, 'saveProjetActif'])
            ->name('widgetUtilisateurs.groupeDashboard.projetActif');
        Route::post('groupe-dashboard-config/notification-sound', [GroupeDashboardConfigController::class, 'saveNotificationSound'])
            ->name('widgetUtilisateurs.groupeDashboard.notificationSound');
        Route::post('groupe-dashboard-config/widget-rule', [GroupeDashboardConfigController::class, 'saveWidgetRule'])
            ->name('widgetUtilisateurs.groupeDashboard.widgetRule');
    });
