<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgWidgets\Controllers\WidgetUtilisateurController;

Route::get('/admin/tableau-de-bord', [WidgetUtilisateurController::class, 'dashboard'])
    ->middleware('auth')
    ->name('dashboard.index');

Route::redirect('/admin', '/admin/tableau-de-bord')
    ->middleware('auth')
    ->name('dashbaord');

Route::redirect('/admin/home', '/admin/tableau-de-bord')
    ->middleware('auth')
    ->name('admin.home');
