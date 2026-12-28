<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappAppliedDirectiveController;

// Routes de gestion de l'entité GappAppliedDirective (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('gappAppliedDirectives/{id}/field/{field}/meta', [GappAppliedDirectiveController::class, 'fieldMeta'])
            ->name('gappAppliedDirectives.field.meta');
        Route::patch('gappAppliedDirectives/{id}/inline', [GappAppliedDirectiveController::class, 'patchInline'])
            ->name('gappAppliedDirectives.patchInline');

        Route::get('gappAppliedDirectives/getData', [GappAppliedDirectiveController::class, 'getData'])
            ->name('gappAppliedDirectives.getData');

        Route::post('gappAppliedDirectives/bulk-delete', [GappAppliedDirectiveController::class, 'bulkDelete'])
            ->name('gappAppliedDirectives.bulkDelete');
        Route::post('gappAppliedDirectives/bulk-update', [GappAppliedDirectiveController::class, 'bulkUpdate'])
            ->name('gappAppliedDirectives.bulkUpdate');
        Route::post('gappAppliedDirectives/data-calcul', [GappAppliedDirectiveController::class, 'dataCalcul'])
            ->name('gappAppliedDirectives.dataCalcul');
        Route::post('gappAppliedDirectives/update-attributes', [GappAppliedDirectiveController::class, 'updateAttributes'])
            ->name('gappAppliedDirectives.updateAttributes');

        Route::resource('gappAppliedDirectives', GappAppliedDirectiveController::class)
            ->parameters(['gappAppliedDirectives' => 'gappAppliedDirective']);

        Route::prefix('data')->group(function () {
            Route::post('gappAppliedDirectives/import', [GappAppliedDirectiveController::class, 'import'])
                ->name('gappAppliedDirectives.import');
            Route::get('gappAppliedDirectives/export/{format}', [GappAppliedDirectiveController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('gappAppliedDirectives.export');
        });
    });
});
