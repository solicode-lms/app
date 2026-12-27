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
     * Transmet les collections scopées du formateur (filières, groupes et sessions pré-filtrées si 1 filière).
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $baseData = parent::indexViewData();
        $collections = $this->projetService->getFormateurSelectCollections();

        return array_merge($baseData, [
            'filieres' => $collections['filieres'],
            'groupes' => $collections['groupes'],
            'sessionFormations' => $collections['sessionFormations'],
        ]);
    }

    /**
     * Pré-remplit la filière, le groupe et les préférences utilisateur lors de la création.
     *
     * @return array<string, mixed>
     */
    protected function defaultFormFields(): array
    {
        $instance = $this->projetService->createInstance();

        return array_merge(parent::defaultFormFields(), [
            'ordre' => $instance->ordre ?? 1,
            'filiere_id' => $instance->filiere_id ?? '',
            'groupe_id' => $instance->groupe_id ?? '',
            'is_auto_insert_chapitres' => (bool) ($instance->is_auto_insert_chapitres ?? false),
            'is_auto_calcule_note_realisation' => (bool) ($instance->is_auto_calcule_note_realisation ?? false),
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
