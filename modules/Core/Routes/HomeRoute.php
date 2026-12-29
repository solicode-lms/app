<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\HomeController;

Route::get('/', [HomeController::class, 'entry'])->name('home');
Route::get('/accueil', [HomeController::class, 'index'])->name('public.home');
