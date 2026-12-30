<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/dev/design-system', function () {
    $isDevEnv = app()->environment(['local', 'developpement', 'development', 'testing']);

    if (!$isDevEnv) {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasRole') || !$user->hasRole('root')) {
            abort(403, 'Accès réservé aux environnements de développement ou au super-administrateur root.');
        }
    }

    return view('dev.design-system');
})->name('core.design-system.showcase');
