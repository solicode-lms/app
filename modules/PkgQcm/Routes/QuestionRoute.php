<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgQcm\Controllers\QuestionController;

// Routes de gestion de l'entité Question (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgQcm')->group(function () {
        Route::get('questions/{id}/field/{field}/meta', [QuestionController::class, 'fieldMeta'])
            ->name('questions.field.meta');
        Route::patch('questions/{id}/inline', [QuestionController::class, 'patchInline'])
            ->name('questions.patchInline');

        Route::get('questions/getData', [QuestionController::class, 'getData'])
            ->name('questions.getData');

        Route::post('questions/bulk-delete', [QuestionController::class, 'bulkDelete'])
            ->name('questions.bulkDelete');
        Route::post('questions/bulk-update', [QuestionController::class, 'bulkUpdate'])
            ->name('questions.bulkUpdate');
        Route::post('questions/data-calcul', [QuestionController::class, 'dataCalcul'])
            ->name('questions.dataCalcul');
        Route::post('questions/update-attributes', [QuestionController::class, 'updateAttributes'])
            ->name('questions.updateAttributes');

        Route::resource('questions', QuestionController::class)
            ->parameters(['questions' => 'question']);

        Route::prefix('data')->group(function () {
            Route::post('questions/import', [QuestionController::class, 'import'])
                ->name('questions.import');
            Route::get('questions/export/{format}', [QuestionController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('questions.export');
        });
    });
});
