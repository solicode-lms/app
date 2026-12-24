<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgAutorisation\Controllers\UserController;

Route::middleware('auth')->prefix('/admin/PkgAutorisation')->group(function () {
    Route::post('users/{id}/impersonation-link', [UserController::class, 'createImpersonationLink'])
        ->name('users.impersonationLink');
});

Route::get('/impersonate/{token}', [UserController::class, 'consumeImpersonationLink'])
    ->middleware('throttle:10,1')
    ->name('impersonate.consume');
