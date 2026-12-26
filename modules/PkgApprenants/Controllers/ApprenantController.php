<?php

namespace Modules\PkgApprenants\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Modules\PkgApprenants\App\Imports\ApprenantKonosyImport;
use Modules\PkgApprenants\Controllers\Base\BaseApprenantController;

class ApprenantController extends BaseApprenantController
{
    /**
     * Importe les apprenants depuis un fichier Excel/CSV exporté de Konosys
     * (crée ou met à jour ApprenantKonosy, Filiere, Groupe, Nationalite, NiveauxScolaire, User et Apprenant).
     *
     * @DynamicPermissionIgnore
     */
    public function importKonosys(Request $request)
    {
        $user = Auth::user();
        if (!$user || (!$user->can('import-apprenant') && !$user->hasRole('root'))) {
            abort(403, __('Action non autorisée.'));
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt'],
        ]);

        try {
            Excel::import(new ApprenantKonosyImport(), $request->file('file'));
        } catch (\Throwable $e) {
            $errorMsg = __('Erreur lors de l’importation Konosys : ') . $e->getMessage();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 422);
            }
            return redirect()->route('apprenants.index')->with('error', $errorMsg);
        }

        $successMsg = __('Importation Konosys terminée avec succès.');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return redirect()->route('apprenants.index')->with('success', $successMsg);
    }
}
