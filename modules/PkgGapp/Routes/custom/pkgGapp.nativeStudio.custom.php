<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappEntityController;

// Routes complémentaires du Studio Gapp Natif (CLI, Audit Custom, Modifications en attente)
// Chargées avant GappEntityRoute.php (suffixe .custom.php) sans modifier Gapp Studio existant.
Route::middleware('auth')->prefix('/admin/PkgGapp')->group(function () {
    Route::get('gappEntities/pending-changes', [GappEntityController::class, 'pendingChanges'])
        ->name('gappEntities.pendingChanges');
    Route::post('gappEntities/pending-changes/revert', [GappEntityController::class, 'revertPendingChange'])
        ->name('gappEntities.revertPendingChange');
    Route::post('gappEntities/cli-action', [GappEntityController::class, 'runCliAction'])
        ->name('gappEntities.cliAction');
    Route::get('gappEntities/{id}/audit', [GappEntityController::class, 'auditSummary'])
        ->whereNumber('id')
        ->name('gappEntities.auditSummary');
    Route::post('gappEntities/{id}/make-crud', [GappEntityController::class, 'runMakeCrud'])
        ->whereNumber('id')
        ->name('gappEntities.makeCrud');
});
