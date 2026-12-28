<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\VsDirectives\VsDirectivesController;
use Modules\PkgGapp\Controllers\VsDirectives\VsDirectivesFicheIaController;

// Routes dédiées à VS Directives (Gapp Studio V2 — strictement isolé de Studio V1).
// Accès exclusivement réservé aux rôles `gapp` et `root`.
Route::middleware('auth')->prefix('/admin/PkgGapp/vs-directives')->name('vsDirectives.')->group(function () {
    Route::get('/', [VsDirectivesController::class, 'index'])->name('index');
    Route::get('entities/{id}/snapshot', [VsDirectivesController::class, 'entitySnapshot'])
        ->whereNumber('id')->name('entitySnapshot');
    Route::get('entities/{id}/audit-file', [VsDirectivesController::class, 'auditFile'])
        ->whereNumber('id')->name('auditFile');

    Route::post('directives/save', [VsDirectivesController::class, 'saveDirective'])->name('saveDirective');
    Route::delete('directives/{id}', [VsDirectivesController::class, 'deleteDirective'])
        ->whereNumber('id')->name('deleteDirective');

    Route::post('attributes', [VsDirectivesController::class, 'createAttribute'])->name('createAttribute');
    Route::post('attributes/{id}/toggle', [VsDirectivesController::class, 'toggleAttribute'])
        ->whereNumber('id')->name('toggleAttribute');
    Route::post('attributes/reorder', [VsDirectivesController::class, 'reorderAttributes'])->name('reorderAttributes');

    Route::patch('relations/{id}/display', [VsDirectivesController::class, 'updateRelationDisplay'])
        ->whereNumber('id')->name('updateRelationDisplay');

    Route::post('pending/revert', [VsDirectivesController::class, 'revertPending'])->name('pending.revert');
    Route::post('cli/run', [VsDirectivesController::class, 'runCli'])->name('cli.run');

    Route::get('fiches-ia', [VsDirectivesFicheIaController::class, 'index'])->name('fichesIa.index');
    Route::post('fiches-ia', [VsDirectivesFicheIaController::class, 'store'])->name('fichesIa.store');
    Route::patch('fiches-ia/{id}', [VsDirectivesFicheIaController::class, 'update'])
        ->whereNumber('id')->name('fichesIa.update');
    Route::delete('fiches-ia/{id}', [VsDirectivesFicheIaController::class, 'destroy'])
        ->whereNumber('id')->name('fichesIa.destroy');
    Route::post('fiches-ia/{id}/apply', [VsDirectivesFicheIaController::class, 'apply'])
        ->whereNumber('id')->name('fichesIa.apply');
});
