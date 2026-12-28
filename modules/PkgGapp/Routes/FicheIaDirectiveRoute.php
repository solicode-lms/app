<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\FicheIaDirectiveController;

// Routes de gestion de l'entité FicheIaDirective (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('ficheIaDirectives/{id}/field/{field}/meta', [FicheIaDirectiveController::class, 'fieldMeta'])
            ->name('ficheIaDirectives.field.meta');
        Route::patch('ficheIaDirectives/{id}/inline', [FicheIaDirectiveController::class, 'patchInline'])
            ->name('ficheIaDirectives.patchInline');

        Route::get('ficheIaDirectives/getData', [FicheIaDirectiveController::class, 'getData'])
            ->name('ficheIaDirectives.getData');

        Route::post('ficheIaDirectives/bulk-delete', [FicheIaDirectiveController::class, 'bulkDelete'])
            ->name('ficheIaDirectives.bulkDelete');
        Route::post('ficheIaDirectives/bulk-update', [FicheIaDirectiveController::class, 'bulkUpdate'])
            ->name('ficheIaDirectives.bulkUpdate');
        Route::post('ficheIaDirectives/data-calcul', [FicheIaDirectiveController::class, 'dataCalcul'])
            ->name('ficheIaDirectives.dataCalcul');
        Route::post('ficheIaDirectives/update-attributes', [FicheIaDirectiveController::class, 'updateAttributes'])
            ->name('ficheIaDirectives.updateAttributes');

        Route::resource('ficheIaDirectives', FicheIaDirectiveController::class)
            ->parameters(['ficheIaDirectives' => 'ficheIaDirective']);

        Route::prefix('data')->group(function () {
            Route::post('ficheIaDirectives/import', [FicheIaDirectiveController::class, 'import'])
                ->name('ficheIaDirectives.import');
            Route::get('ficheIaDirectives/export/{format}', [FicheIaDirectiveController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('ficheIaDirectives.export');
        });
    });
});
