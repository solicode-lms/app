<?php

namespace Modules\PkgAutorisation\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAutorisation\Controllers\Base\BaseProfileController;

/**
 * Contrôleur applicatif Profile — réservé aux personnalisations métier du développeur.
 *
 * @gapp-version V3
 */
class ProfileController extends BaseProfileController
{
    public function index(Request $request)
    {
        if (!$request->wantsJson() && !$request->ajax() && Auth::check() && Auth::user()->must_change_password) {
            session()->flash('warning', 'Vous devez changer votre mot de passe avant d’accéder à l’application.');
        }

        return parent::index($request);
    }
}
