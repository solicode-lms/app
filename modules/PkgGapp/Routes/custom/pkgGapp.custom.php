<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappStudio\StudioCliController;
use Modules\PkgGapp\Controllers\GappStudio\StudioMetadataController;
use Modules\PkgGapp\Controllers\GappStudio\StudioSchemaController;
use Modules\PkgGapp\Controllers\GappStudio\StudioWorkspaceController;

Route::middleware('auth')->prefix('/admin/PkgGapp')->group(function () {
    Route::get('studio', [StudioWorkspaceController::class, 'index'])
        ->name('gappStudio.index');
    Route::get('studio/models/{id}', [StudioWorkspaceController::class, 'workspace'])
        ->whereNumber('id')
        ->name('gappStudio.workspace');
    Route::get('studio/models/{id}/audit-file', [StudioWorkspaceController::class, 'auditFile'])
        ->whereNumber('id')
        ->name('gappStudio.auditFile');

    Route::post('studio/toggle-metadata', [StudioMetadataController::class, 'toggle'])
        ->name('gappStudio.toggleMetadata');
    Route::delete('studio/metadata/{id}', [StudioMetadataController::class, 'destroy'])
        ->whereNumber('id')
        ->name('gappStudio.deleteMetadata');
    Route::get('studio/pending-changes', [StudioMetadataController::class, 'pendingChanges'])
        ->name('gappStudio.pendingChanges');
    Route::post('studio/pending-changes/revert', [StudioMetadataController::class, 'revertPendingChange'])
        ->name('gappStudio.revertPendingChange');
    Route::delete('studio/pending-changes', [StudioMetadataController::class, 'clearPendingChanges'])
        ->name('gappStudio.clearPendingChanges');

    Route::post('studio/models/{id}/entity', [StudioSchemaController::class, 'saveEntity'])
        ->whereNumber('id')
        ->name('gappStudio.saveEntity');
    Route::post('studio/fields/{id}', [StudioSchemaController::class, 'saveField'])
        ->whereNumber('id')
        ->name('gappStudio.saveField');
    Route::post('studio/models/{modelId}/fields', [StudioSchemaController::class, 'createField'])
        ->whereNumber('modelId')
        ->name('gappStudio.createField');
    Route::post('studio/reorder-field', [StudioSchemaController::class, 'reorderField'])
        ->name('gappStudio.reorderField');

    Route::post('studio/run-command', [StudioCliController::class, 'runCommand'])
        ->name('gappStudio.runCommand');
    Route::post('studio/run-batch', [StudioCliController::class, 'runBatch'])
        ->name('gappStudio.runBatch');
});
