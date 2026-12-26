<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\ActiveAnneeFormationController;

Route::middleware(['web', 'auth'])
    ->post('/admin/active-annee-formation', [ActiveAnneeFormationController::class, 'switch'])
    ->name('core.active-annee-formation.switch');
