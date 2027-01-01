<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\RealisationTacheController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::post('realisationTaches/{id}/demander-aide-remediation', [RealisationTacheController::class, 'demanderAideRemediation'])
            ->whereNumber('id')
            ->name('realisationTaches.demanderAideRemediation');

        Route::post('realisationTaches/{id}/reprendre-besoin-aide', [RealisationTacheController::class, 'reprendreDepuisBesoinAide'])
            ->whereNumber('id')
            ->name('realisationTaches.reprendreDepuisBesoinAide');

        Route::post('realisationTaches/{id}/marquer-accompagne', [RealisationTacheController::class, 'marquerAccompagne'])
            ->whereNumber('id')
            ->name('realisationTaches.marquerAccompagne');

        Route::post('realisationTaches/{id}/reouvrir-accompagne', [RealisationTacheController::class, 'reouvrirAccompagne'])
            ->whereNumber('id')
            ->name('realisationTaches.reouvrirAccompagne');

        Route::post('realisationTaches/{id}/mettre-en-cours-widget', [RealisationTacheController::class, 'mettreEnCoursDepuisWidget'])
            ->whereNumber('id')
            ->name('realisationTaches.mettreEnCoursDepuisWidget');

        Route::post('realisationTaches/{id}/changer-etat-widget', [RealisationTacheController::class, 'changerEtatDepuisWidget'])
            ->whereNumber('id')
            ->name('realisationTaches.changerEtatDepuisWidget');

        Route::post('realisationTaches/{id}/reprendre-depuis-absent', [RealisationTacheController::class, 'reprendreDepuisAbsent'])
            ->whereNumber('id')
            ->name('realisationTaches.reprendreDepuisAbsent');

        Route::post('realisationTaches/{id}/passer-en-evaluation', [RealisationTacheController::class, 'passerEnEvaluation'])
            ->whereNumber('id')
            ->name('realisationTaches.passerEnEvaluation');

        Route::post('realisationTaches/{id}/valider-live-coding-tutoriel', [RealisationTacheController::class, 'validerLiveCodingTutoriel'])
            ->whereNumber('id')
            ->name('realisationTaches.validerLiveCodingTutoriel');

        Route::post('realisationTaches/{id}/mettre-en-pause-widget', [RealisationTacheController::class, 'mettreEnPauseDepuisWidget'])
            ->whereNumber('id')
            ->name('realisationTaches.mettreEnPauseDepuisWidget');

        Route::post('realisationTaches/{id}/mettre-en-non-valide-widget', [RealisationTacheController::class, 'mettreEnNonValideDepuisWidget'])
            ->whereNumber('id')
            ->name('realisationTaches.mettreEnNonValideDepuisWidget');

        Route::post('realisationTaches/{id}/autoriser-parallele', [RealisationTacheController::class, 'autoriserParallele'])
            ->whereNumber('id')
            ->name('realisationTaches.autoriserParallele');

        Route::post('realisationTaches/tache-affectation/{id}/valider-pairs-post-lc', [RealisationTacheController::class, 'validerPairsPostLiveCoding'])
            ->whereNumber('id')
            ->name('realisationTaches.validerPairsPostLiveCoding');

        Route::post('realisationTaches/passer-pairs-valide-intermediaire', [RealisationTacheController::class, 'passerPairsEnValideIntermediaire'])
            ->name('realisationTaches.passerPairsEnValideIntermediaire');

        Route::post('realisationTaches/{id}/valider-widget', [RealisationTacheController::class, 'validerDepuisWidget'])
            ->whereNumber('id')
            ->name('realisationTaches.validerDepuisWidget');

        Route::post('realisationTaches/{realisationTache}/repartir-note-ua', [RealisationTacheController::class, 'repartirNoteUa'])
            ->whereNumber('realisationTache')
            ->name('realisationTaches.repartirNoteUa');

        Route::post('realisationTaches/view-preference', [RealisationTacheController::class, 'saveViewPreference'])
            ->name('realisationTaches.viewPreference');

        Route::post('realisationTaches/chat-revision-preference', [RealisationTacheController::class, 'saveChatRevisionPreference'])
            ->name('realisationTaches.chatRevisionPreference');

        Route::post('realisationTaches/messages/bulk/list', [RealisationTacheController::class, 'messagesBulkIndex'])
            ->name('realisationTaches.messages.bulkIndex');

        Route::post('realisationTaches/messages/bulk', [RealisationTacheController::class, 'messagesBulkStore'])
            ->name('realisationTaches.messages.bulkStore');

        Route::patch('realisationTaches/messages/bulk', [RealisationTacheController::class, 'messagesBulkUpdate'])
            ->name('realisationTaches.messages.bulkUpdate');

        Route::delete('realisationTaches/messages/bulk', [RealisationTacheController::class, 'messagesBulkDestroy'])
            ->name('realisationTaches.messages.bulkDestroy');

        Route::get('realisationTaches/{realisationTache}/messages', [RealisationTacheController::class, 'messagesIndex'])
            ->whereNumber('realisationTache')
            ->name('realisationTaches.messages.index');

        Route::post('realisationTaches/{realisationTache}/messages/passer-en-revision', [RealisationTacheController::class, 'messagesPasserEnRevision'])
            ->whereNumber('realisationTache')
            ->name('realisationTaches.messages.passerEnRevision');

        Route::post('realisationTaches/{realisationTache}/messages/typing', [RealisationTacheController::class, 'messagesTyping'])
            ->whereNumber('realisationTache')
            ->name('realisationTaches.messages.typing');

        Route::post('realisationTaches/{realisationTache}/messages/{message}/pin-feedback', [RealisationTacheController::class, 'messagesPinFeedback'])
            ->whereNumber('realisationTache')
            ->whereNumber('message')
            ->name('realisationTaches.messages.pinFeedback');

        Route::post('realisationTaches/{realisationTache}/messages', [RealisationTacheController::class, 'messagesStore'])
            ->whereNumber('realisationTache')
            ->name('realisationTaches.messages.store');

        Route::patch('realisationTaches/{realisationTache}/messages/{message}', [RealisationTacheController::class, 'messagesUpdate'])
            ->whereNumber('realisationTache')
            ->whereNumber('message')
            ->name('realisationTaches.messages.update');

        Route::delete('realisationTaches/{realisationTache}/messages/{message}', [RealisationTacheController::class, 'messagesDestroy'])
            ->whereNumber('realisationTache')
            ->whereNumber('message')
            ->name('realisationTaches.messages.destroy');
    });
});
