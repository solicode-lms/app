<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgAutorisation\Controllers\RoleController;

Route::middleware('auth')->prefix('/admin/PkgAutorisation')->group(function () {
    Route::get('roles/permissions-matrix', [RoleController::class, 'permissionsMatrix'])
        ->name('roles.permissionsMatrix');
    Route::get('roles/{role}/permissions-matrix', [RoleController::class, 'showPermissionsMatrix'])
        ->name('roles.permissionsMatrix.show');
    Route::put('roles/{role}/permissions-matrix', [RoleController::class, 'updatePermissionsMatrix'])
        ->name('roles.permissionsMatrix.update');
});
