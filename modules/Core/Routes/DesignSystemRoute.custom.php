<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/dev/design-system', function () {
    $isDevEnv = app()->environment(['local', 'developpement', 'development', 'testing']);

    if (!$isDevEnv) {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasAnyRole') || !$user->hasAnyRole(['root', 'admin'])) {
            abort(403, 'Accès réservé aux environnements de développement ou aux administrateurs.');
        }
    }

    return view('dev.design-system');
})->name('core.design-system.showcase');
