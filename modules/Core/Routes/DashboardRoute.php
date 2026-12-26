<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/admin', '/admin/PkgWidgets/widgetUtilisateurs')
    ->middleware('auth')
    ->name('dashbaord');

Route::redirect('/admin/home', '/admin/PkgWidgets/widgetUtilisateurs')
    ->middleware('auth')
    ->name('admin.home');
