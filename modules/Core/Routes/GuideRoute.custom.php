<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\GuideController;

Route::middleware('auth')->group(function () {
    Route::get('/admin/guides', [GuideController::class, 'index'])
        ->name('core.guides.index');

    Route::get('/admin/guides/show/{slug?}', [GuideController::class, 'show'])
        ->name('core.guides.show');
});
