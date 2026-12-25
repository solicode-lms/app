<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappStudioController;

Route::middleware('auth')->prefix('/admin/PkgGapp')->group(function () {
    Route::get('studio', [GappStudioController::class, 'index'])
        ->name('gappStudio.index');
    Route::get('studio/models/{id}', [GappStudioController::class, 'workspace'])
        ->whereNumber('id')
        ->name('gappStudio.workspace');
    Route::post('studio/toggle-metadata', [GappStudioController::class, 'toggleMetadata'])
        ->name('gappStudio.toggleMetadata');
    Route::post('studio/reorder-field', [GappStudioController::class, 'reorderField'])
        ->name('gappStudio.reorderField');
    Route::post('studio/run-command', [GappStudioController::class, 'runCommand'])
        ->name('gappStudio.runCommand');
});
