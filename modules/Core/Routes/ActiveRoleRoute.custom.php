<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\ActiveRoleController;

Route::middleware('auth')->group(function () {
    Route::post('/admin/active-role', [ActiveRoleController::class, 'switch'])
        ->name('core.active-role.switch');
});
