<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgConsolePilotage\Controllers\ConsolePilotageController;

Route::middleware('auth')
    ->prefix('/admin')
    ->group(function () {
        Route::get('console-pilotage', [ConsolePilotageController::class, 'index'])
            ->name('consolePilotage.index');
        Route::get('console-pilotage/data', [ConsolePilotageController::class, 'data'])
            ->name('consolePilotage.data');
        Route::get('console-pilotage/check-updates', [ConsolePilotageController::class, 'checkUpdates'])
            ->name('consolePilotage.checkUpdates');
        Route::post('console-pilotage/refresh-stats', [ConsolePilotageController::class, 'refreshStats'])
            ->name('consolePilotage.refreshStats');
        Route::post('console-pilotage/preferences', [ConsolePilotageController::class, 'savePreferences'])
            ->name('consolePilotage.savePreferences');
        Route::get('console-pilotage/drawer/task/{id}', [ConsolePilotageController::class, 'drawerTask'])
            ->whereNumber('id')
            ->name('consolePilotage.drawer.task');
        Route::get('console-pilotage/apprenant/{id}/competences', [ConsolePilotageController::class, 'apprenantCompetences'])
            ->whereNumber('id')
            ->name('consolePilotage.apprenant.competences');
    });
