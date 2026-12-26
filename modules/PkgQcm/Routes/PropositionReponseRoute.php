<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgQcm\Controllers\PropositionReponseController;

// Routes de gestion de l'entité PropositionReponse (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgQcm')->group(function () {
        Route::get('propositionReponses/{id}/field/{field}/meta', [PropositionReponseController::class, 'fieldMeta'])
            ->name('propositionReponses.field.meta');
        Route::patch('propositionReponses/{id}/inline', [PropositionReponseController::class, 'patchInline'])
            ->name('propositionReponses.patchInline');

        Route::get('propositionReponses/getData', [PropositionReponseController::class, 'getData'])
            ->name('propositionReponses.getData');

        Route::post('propositionReponses/bulk-delete', [PropositionReponseController::class, 'bulkDelete'])
            ->name('propositionReponses.bulkDelete');
        Route::post('propositionReponses/bulk-update', [PropositionReponseController::class, 'bulkUpdate'])
            ->name('propositionReponses.bulkUpdate');
        Route::post('propositionReponses/data-calcul', [PropositionReponseController::class, 'dataCalcul'])
            ->name('propositionReponses.dataCalcul');
        Route::post('propositionReponses/update-attributes', [PropositionReponseController::class, 'updateAttributes'])
            ->name('propositionReponses.updateAttributes');

        Route::resource('propositionReponses', PropositionReponseController::class)
            ->parameters(['propositionReponses' => 'propositionReponse']);

        Route::prefix('data')->group(function () {
            Route::post('propositionReponses/import', [PropositionReponseController::class, 'import'])
                ->name('propositionReponses.import');
            Route::get('propositionReponses/export/{format}', [PropositionReponseController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('propositionReponses.export');
        });
    });
});
