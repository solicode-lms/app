<?php

namespace Modules\PkgRealisationProjets\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\App\Exports\RealisationProjetsPV;
use Modules\PkgRealisationProjets\Controllers\Base\BaseAffectationProjetController;
use Modules\PkgRealisationProjets\Models\AffectationProjet;

class AffectationProjetController extends BaseAffectationProjetController
{
    /**
     * Étend la matrice de permissions avec la permission métier `exportPV-affectationProjet`.
     *
     * @return array<string, bool>
     */
    protected function buildEntityPermissions(string $entitySlug): array
    {
        $permissions = parent::buildEntityPermissions($entitySlug);
        $user = Auth::user();
        $permissions['exportPV'] = (bool) ($user && $user->can("exportPV-{$entitySlug}"));

        return $permissions;
    }

    /**
     * Retourne les données par défaut d'une création (seuils et dates pré-calculés).
     *
     * @return array<string, mixed>
     */
    protected function defaultFormFields(): array
    {
        $instance = $this->affectationProjetService->createInstance();

        return array_merge(parent::defaultFormFields(), [
            'date_debut' => $instance->date_debut ?? '',
            'date_fin' => $instance->date_fin ?? '',
            'seuil_blocage_minutes' => $instance->seuil_blocage_minutes ?? AffectationProjet::getMoyenneSeuilBlocage(),
            'seuil_live_coding' => $instance->seuil_live_coding ?? 50,
            'echelle_note_cible' => $instance->echelle_note_cible ?? 40,
            'description' => $instance->description ?? '',
        ]);
    }

    /**
     * Fournit les collections relationnelles et la moyenne système à la vue index.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return array_merge(parent::indexViewData(), [
            'seuil_blocage_moyen' => AffectationProjet::getMoyenneSeuilBlocage(),
        ]);
    }

    /**
     * Retourne les groupes disponibles pour un projet (filtrés par filière et non déjà affectés).
     *
     * @DynamicPermissionIgnore
     */
    public function groupesByProjet(Request $request)
    {
        $projetId = $request->query('projet_id');
        $affectationId = $request->query('affectation_id');

        $groupes = $this->groupeService->all();
        $defaultGroupeId = null;
        $context = null;

        $existingAffectation = !empty($affectationId)
            ? AffectationProjet::with(['projet.groupe.anneeFormation', 'projet.filiere', 'groupe.anneeFormation', 'anneeFormation'])->find($affectationId)
            : null;

        if (empty($projetId) && $existingAffectation?->projet_id) {
            $projetId = $existingAffectation->projet_id;
        }

        if (!empty($projetId)) {
            $projet = Projet::with(['groupe.anneeFormation', 'filiere', 'sessionFormation'])->find($projetId);
            $defaultGroupeId = $projet?->groupe_id ? (int) $projet->groupe_id : null;

            if ($projet && $projet->filiere_id) {
                $groupes = $groupes->filter(static fn (Groupe $groupe) => (int) $groupe->filiere_id === (int) $projet->filiere_id);
            }

            $assignedQuery = AffectationProjet::where('projet_id', $projetId);
            if (!empty($affectationId)) {
                $assignedQuery->where('id', '!=', $affectationId);
            }
            $assignedGroupIds = $assignedQuery->pluck('groupe_id')->filter()->all();

            $groupes = $groupes->reject(static fn (Groupe $groupe) => in_array($groupe->id, $assignedGroupIds, true));

            if ($projet) {
                $resolvedGroupe = $existingAffectation?->groupe ?? $projet->groupe;
                $resolvedAnnee = $existingAffectation?->anneeFormation
                    ?? $resolvedGroupe?->anneeFormation
                    ?? app(ActiveAnneeFormationService::class)->getActiveAnneeFormation()
                    ?? app(AnneeFormationService::class)->getCurrentAnneeFormation();

                $defaultsInstance = $this->affectationProjetService->createInstance([
                    'projet_id' => $projet->id,
                    'groupe_id' => $resolvedGroupe?->id,
                    'annee_formation_id' => $resolvedAnnee?->id,
                ]);

                $context = [
                    'projet_id' => (int) $projet->id,
                    'projet_label' => (string) ($projet->titre ?: $projet),
                    'filiere_label' => $projet->filiere ? (string) $projet->filiere : null,
                    'groupe_id' => $resolvedGroupe ? (int) $resolvedGroupe->id : null,
                    'groupe_label' => $resolvedGroupe ? (string) $resolvedGroupe : null,
                    'annee_formation_id' => $resolvedAnnee ? (int) $resolvedAnnee->id : null,
                    'annee_formation_label' => $resolvedAnnee ? (string) $resolvedAnnee : null,
                    'defaults' => [
                        'date_debut' => !empty($defaultsInstance->date_debut)
                            ? Carbon::parse($defaultsInstance->date_debut)->format('Y-m-d H:i')
                            : '',
                        'date_fin' => !empty($defaultsInstance->date_fin)
                            ? Carbon::parse($defaultsInstance->date_fin)->format('Y-m-d H:i')
                            : '',
                        'seuil_blocage_minutes' => $defaultsInstance->seuil_blocage_minutes ?? AffectationProjet::getMoyenneSeuilBlocage(),
                        'seuil_live_coding' => $defaultsInstance->seuil_live_coding ?? 50,
                        'echelle_note_cible' => $defaultsInstance->echelle_note_cible ?? 40,
                        'description' => $defaultsInstance->description ?? '',
                    ],
                ];
            }
        }

        return response()->json([
            'default_groupe_id' => $defaultGroupeId,
            'context' => $context,
            'items' => $groupes
                ->map(static fn (Groupe $groupe) => [
                    'id' => (int) $groupe->id,
                    'label' => (string) $groupe,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Retourne les affectations contenant au moins un évaluateur.
     *
     * @DynamicPermissionIgnore
     */
    public function getDataHasEvaluateurs(Request $request)
    {
        $this->authorizeAction('getData');

        $filter = $request->query('filter');
        $value = $request->query('value');

        if (!$filter || !$value) {
            return response()->json(['errors' => 'getData : Les paramètres "filter" et "value" sont requis'], 400);
        }

        $items = $this->service->getDataHasEvaluateurs($filter, $value);

        return response()->json($items->map(static fn ($item) => array_merge(
            $item->toArray(),
            ['toString' => $item->__toString()]
        )));
    }

    /**
     * Exporte le PV des réalisations de projet associées en Excel ou CSV.
     */
    public function exportPV(Request $request, string $id, string $format = 'xlsx')
    {
        $affectationProjet = $this->service->find((int) $id);
        abort_if(!$affectationProjet, 404);

        $realisationProjetsData = $affectationProjet->realisationProjets;
        $titreProjetClean = Str::slug($affectationProjet->projet?->titre ?? 'projet', '_');
        $fileName = 'Realisation_Projet_' . $titreProjetClean . '_PV';

        if ($format === 'csv') {
            return Excel::download(
                new RealisationProjetsPV($realisationProjetsData, 'csv'),
                $fileName . '.csv',
                \Maatwebsite\Excel\Excel::CSV,
                ['Content-Type' => 'text/csv']
            );
        }

        if ($format === 'xlsx') {
            return Excel::download(
                new RealisationProjetsPV($realisationProjetsData, 'xlsx'),
                $fileName . '.xlsx',
                \Maatwebsite\Excel\Excel::XLSX
            );
        }

        return response()->json(['error' => 'Format non supporté'], 400);
    }
}
