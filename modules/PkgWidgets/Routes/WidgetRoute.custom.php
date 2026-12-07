<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgWidgets\Controllers\WidgetController;

Route::middleware('auth')
    ->prefix('/admin/PkgWidgets')
    ->group(function () {
        Route::post('widgets/sync-from-code', [WidgetController::class, 'syncFromCode'])
            ->name('widgets.syncFromCode');
    });
