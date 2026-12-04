<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\EmploiTempController;
use Modules\PkgAbsences\Controllers\PresenceController;
use Modules\PkgAbsences\Controllers\SeanceFormationController;
use Modules\PkgAbsences\Controllers\SeancePlanningController;

Route::middleware('auth')->prefix('/admin/PkgAbsences')->group(function () {
    // Endpoints Apprenant (démarrage & passage entre séances S1, S2, S3)
    Route::get('presences/check-active', [PresenceController::class, 'checkActive'])
        ->name('presences.checkActive');
    Route::post('presences/confirmer-ma-presence', [PresenceController::class, 'confirmerMaPresence'])
        ->name('presences.confirmerMaPresence');

    // Endpoints Formateur (validation, clôture & clonage/activation emploi du temps)
    Route::get('emploiTemps/{id}/cloner', [EmploiTempController::class, 'cloner'])
        ->whereNumber('id')
        ->name('emploiTemps.cloner');
    Route::post('emploiTemps/{id}/activer', [EmploiTempController::class, 'activer'])
        ->whereNumber('id')
        ->name('emploiTemps.activer');

    Route::patch('presences/{id}/statut', [PresenceController::class, 'changerStatut'])
        ->whereNumber('id')
        ->name('presences.changerStatut');

    Route::get('seancePlannings/a-confirmer', [SeancePlanningController::class, 'aConfirmer'])
        ->name('seancePlannings.aConfirmer');
    Route::post('seancePlannings/creer-et-confirmer', [SeancePlanningController::class, 'creerEtConfirmer'])
        ->name('seancePlannings.creerEtConfirmer');
    Route::post('seancePlannings/{id}/confirmer', [SeancePlanningController::class, 'confirmer'])
        ->whereNumber('id')
        ->name('seancePlannings.confirmer');

    Route::post('seanceFormations/{id}/valider-confirmes', [SeanceFormationController::class, 'validerConfirmes'])
        ->whereNumber('id')
        ->name('seanceFormations.validerConfirmes');
    Route::post('seanceFormations/{id}/marquer-tous-presents', [SeanceFormationController::class, 'marquerTousPresents'])
        ->whereNumber('id')
        ->name('seanceFormations.marquerTousPresents');
    Route::post('seanceFormations/{id}/marquer-tous-absents', [SeanceFormationController::class, 'marquerTousAbsents'])
        ->whereNumber('id')
        ->name('seanceFormations.marquerTousAbsents');
    Route::post('seanceFormations/{id}/forcer-confirmation', [SeanceFormationController::class, 'forcerConfirmation'])
        ->whereNumber('id')
        ->name('seanceFormations.forcerConfirmation');
    Route::post('seanceFormations/{id}/cloturer', [SeanceFormationController::class, 'cloturer'])
        ->whereNumber('id')
        ->name('seanceFormations.cloturer');
    Route::post('seanceFormations/{id}/reouvrir', [SeanceFormationController::class, 'reouvrir'])
        ->whereNumber('id')
        ->name('seanceFormations.reouvrir');
});
