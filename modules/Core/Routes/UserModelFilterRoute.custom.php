<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\UserModelFilterController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/Core')->group(function () {
        Route::post('userModelFilters/pin', [UserModelFilterController::class, 'pinFilter'])
            ->name('userModelFilters.pin');
        Route::delete('userModelFilters/pin', [UserModelFilterController::class, 'unpinFilter'])
            ->name('userModelFilters.unpin');
    });
});
