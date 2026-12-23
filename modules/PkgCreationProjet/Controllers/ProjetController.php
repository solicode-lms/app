<?php

namespace Modules\PkgCreationProjet\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgCreationProjet\Controllers\Base\BaseProjetController;

class ProjetController extends BaseProjetController
{
    /**
     * Étend la matrice de permissions avec `clonerProjet` et `voirTaches`.
     *
     * @return array<string, bool>
     */
    protected function buildEntityPermissions(string $entitySlug): array
    {
        $permissions = parent::buildEntityPermissions($entitySlug);
        $user = Auth::user();

        $permissions['clonerProjet'] = (bool) ($user && $user->can("clonerProjet-{$entitySlug}"));
        $permissions['voirTaches'] = (bool) ($user && $user->can('index-tache'));

        return $permissions;
    }

    /**
     * Pré-remplit la filière et le groupe par défaut du formateur lors de la création.
     *
     * @return array<string, mixed>
     */
    protected function defaultFormFields(): array
    {
        $instance = $this->projetService->createInstance();

        return array_merge(parent::defaultFormFields(), [
            'filiere_id' => $instance->filiere_id ?? '',
            'groupe_id' => $instance->groupe_id ?? '',
        ]);
    }

    /**
     * Clone le projet et retourne une réponse JSON en V3 (ou redirection en navigation directe).
     */
    public function clonerProjet(Request $request, string $id)
    {
        $nouveauProjet = $this->projetService->clonerProjet((int) $id);

        if ($request->wantsJson() || $request->ajax()) {
            if (!$nouveauProjet) {
                return response()->json([
                    'success' => false,
                    'message' => __('Projet introuvable.'),
                ], 404);
            }

            return JsonResponseHelper::success(
                __('Le projet a été cloné avec succès.'),
                ['item' => $this->serializeItem($nouveauProjet)]
            );
        }

        return redirect()->route('projets.index')->with(
            'success',
            __('Le projet a été cloné avec succès.')
        );
    }
}
