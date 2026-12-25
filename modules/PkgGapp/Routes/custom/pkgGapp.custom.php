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
    Route::delete('studio/metadata/{id}', [GappStudioController::class, 'deleteMetadata'])
        ->whereNumber('id')
        ->name('gappStudio.deleteMetadata');
    Route::post('studio/models/{id}/entity', [GappStudioController::class, 'saveEntity'])
        ->whereNumber('id')
        ->name('gappStudio.saveEntity');
    Route::post('studio/fields/{id}', [GappStudioController::class, 'saveField'])
        ->whereNumber('id')
        ->name('gappStudio.saveField');
    Route::post('studio/models/{modelId}/fields', [GappStudioController::class, 'createField'])
        ->whereNumber('modelId')
        ->name('gappStudio.createField');
    Route::post('studio/reorder-field', [GappStudioController::class, 'reorderField'])
        ->name('gappStudio.reorderField');
    Route::post('studio/run-command', [GappStudioController::class, 'runCommand'])
        ->name('gappStudio.runCommand');
    Route::post('studio/run-batch', [GappStudioController::class, 'runBatch'])
        ->name('gappStudio.runBatch');
});
