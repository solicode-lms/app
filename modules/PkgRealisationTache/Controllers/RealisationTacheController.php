<?php
 

namespace Modules\PkgRealisationTache\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgRealisationTache\Controllers\Base\BaseRealisationTacheController;

class RealisationTacheController extends BaseRealisationTacheController
{
    public function index(Request $request)
    {
        $this->viewState->setContextKeyIfEmpty('realisationTache.index');

        if (Auth::user()->hasRole('evaluateur') && !Auth::user()->hasRole('formateur')) {
            $this->viewState->init('realisationTache_view_type', "table-evaluation");
        }

        return parent::index($request);
    }

    /**
     * Demande volontaire d'aide / passage en BESOIN_AIDE depuis le tableau de bord.
     *
     * @DynamicPermissionIgnore
     */
    public function demanderAideRemediation(int $id): JsonResponse
    {
        // TODO : il faut ajouter des autorisations pour cette méthode
        try {
            $rt = $this->realisationTacheService->demanderAideRemediation($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __("La tâche est passée en Besoin d'aide (demande d’accompagnement enregistrée)."),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Permet à l'apprenant de reprendre en cours (IN_PROGRESS) depuis BESOIN_AIDE tout en gardant le suivi ouvert.
     *
     * @DynamicPermissionIgnore
     */
    public function reprendreDepuisBesoinAide(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->reprendreDepuisBesoinAide($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été reprise en cours.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return $this->jsonValidationError($e);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Bascule rapide Apprenant/Formateur vers IN_PROGRESS, PAUSED ou TODO depuis W-06
     * sans clôturer un suivi d'accompagnement ouvert.
     *
     * @DynamicPermissionIgnore
     */
    public function changerEtatDepuisWidget(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'etat_code' => 'required|string|in:IN_PROGRESS,PAUSED,TODO',
        ]);

        try {
            $rt = $this->realisationTacheService->changerEtatDepuisWidget($id, $validated['etat_code'], Auth::user());
            $workflowCode = optional($rt->etatRealisationTache?->workflowTache)->code;
            $label = match ($workflowCode) {
                'IN_PROGRESS' => __('En cours'),
                'PAUSED' => __('En pause'),
                'TODO' => __('À faire'),
                default => (string) $workflowCode,
            };

            return response()->json([
                'success' => true,
                'message' => __('La tâche est passée à : :etat.', ['etat' => $label]),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => $workflowCode,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return $this->jsonValidationError($e);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    private function jsonValidationError(ValidationException $e): JsonResponse
    {
        $raw = (string) (collect($e->errors())->flatten()->first() ?: $e->getMessage());
        $text = html_entity_decode(str_replace(['</li>', '</p>', '<br>', '<br/>', '</br>'], [' · ', ' ', ' ', ' ', ' '], $raw), ENT_QUOTES, 'UTF-8');
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? $text);
        $clean = rtrim($clean, ' ·');

        return response()->json([
            'success' => false,
            'message' => $clean !== '' ? $clean : __('Action impossible selon les règles métier.'),
            'errors' => $e->errors(),
        ], 422);
    }

    /**
     * Clôture explicite du suivi d'accompagnement par le Formateur (`est_traite = true`).
     *
     * @DynamicPermissionIgnore
     */
    public function marquerAccompagne(int $id): JsonResponse
    {
        try {
            $result = $this->realisationTacheService->marquerAccompagnementTraite($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('Accompagnement marqué comme traité.'),
                'realisation_tache_id' => $result['realisation_tache']->id,
                'workflow_code' => optional($result['realisation_tache']->etatRealisationTache?->workflowTache)->code,
                'est_traite' => $result['est_traite'],
                'traite_le' => $result['traite_le'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Réouvre un suivi d'accompagnement marqué comme traité (`est_traite = false`).
     *
     * @DynamicPermissionIgnore
     */
    public function reouvrirAccompagne(int $id): JsonResponse
    {
        try {
            $result = $this->realisationTacheService->reouvrirAccompagnement($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('Accompagnement réouvert dans la liste à accompagner.'),
                'realisation_tache_id' => $result['realisation_tache']->id,
                'workflow_code' => optional($result['realisation_tache']->etatRealisationTache?->workflowTache)->code,
                'est_traite' => $result['est_traite'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Passe une tâche à En cours (`IN_PROGRESS`) depuis le widget Formateur W-06.
     *
     * @DynamicPermissionIgnore
     */
    public function mettreEnCoursDepuisWidget(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->mettreEnCoursDepuisWidget($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été mise en cours.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Reprise directe d'une tâche marquée ABSENT vers IN_PROGRESS.
     *
     * @DynamicPermissionIgnore
     */
    public function reprendreDepuisAbsent(int $id): JsonResponse
    {

        // TODO : il faut ajouter des autorisations pour cette méthode

        try {
            $rt = $this->realisationTacheService->reprendreDepuisAbsent($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été reprise en cours.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Passage d'une tâche TO_APPROVE en cours d'évaluation (EN_EVALUATION).
     *
     * @DynamicPermissionIgnore
     */
    public function passerEnEvaluation(int $id): JsonResponse
    {

        // TODO : il faut ajouter des autorisations pour cette méthode

        try {
            $rt = $this->realisationTacheService->passerEnEvaluation($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche est maintenant en cours d’évaluation.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Valide le Live Coding collectif et propage VALIDE_INTERMEDIAIRE aux pairs soumis.
     *
     * @DynamicPermissionIgnore
     */
    public function validerLiveCodingTutoriel(int $id): JsonResponse
    {

        // TODO : il faut ajouter des autorisations pour cette méthode

        try {
            $result = $this->realisationTacheService->validerLiveCodingTutoriel($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('Live Coding validé : :count paire(s) passé(s) en validation intermédiaire.', [
                    'count' => $result['valides_intermediaires_count'],
                ]),
                'realisation_tache_id' => $result['realisation_tache']->id,
                'valides_intermediaires_count' => $result['valides_intermediaires_count'],
                'date_fin_live_coding_collectif' => $result['date_fin_live_coding_collectif'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Met une tâche en pause (PAUSED) depuis le widget d'encadrement Formateur.
     *
     * @DynamicPermissionIgnore
     */
    public function mettreEnPauseDepuisWidget(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->mettreEnPauseDepuisWidget($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été mise en pause.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Priorité 1 : Valide les pairs soumis/en évaluation après Live Coding (VALIDE_INTERMEDIAIRE).
     *
     * @DynamicPermissionIgnore
     */
    public function validerPairsPostLiveCoding(int $id): JsonResponse
    {
        try {
            $count = $this->realisationTacheService->validerPairsPostLiveCoding($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __(':count pair(s) validé(s) en validation intermédiaire.', ['count' => $count]),
                'updated_count' => $count,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Priorité 2 : Passe les pairs en attente à VALIDE_INTERMEDIAIRE sur même Tache et même Groupe.
     *
     * @DynamicPermissionIgnore
     */
    public function passerPairsEnValideIntermediaire(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tache_id' => ['required', 'integer', 'min:1'],
            'groupe_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $count = $this->realisationTacheService->passerPairsEnValideIntermediaire(
                (int) $validated['tache_id'],
                (int) $validated['groupe_id'],
                Auth::user()
            );

            return response()->json([
                'success' => true,
                'message' => __(':count pair(s) passé(s) en validation intermédiaire.', ['count' => $count]),
                'updated_count' => $count,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function validerDepuisWidget(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'target_code' => ['nullable', 'string', 'in:APPROVED,VALIDE_INTERMEDIAIRE'],
            'avec_pairs' => ['nullable', 'boolean'],
            'pairs_target_code' => ['nullable', 'string', 'in:APPROVED,VALIDE_INTERMEDIAIRE'],
        ]);

        try {
            $result = $this->realisationTacheService->validerTacheDepuisWidget(
                $id,
                Auth::user(),
                $validated['target_code'] ?? 'APPROVED',
                (bool) ($validated['avec_pairs'] ?? false),
                $validated['pairs_target_code'] ?? 'VALIDE_INTERMEDIAIRE'
            );

            return response()->json([
                'success' => true,
                'message' => __('Validation enregistrée (:code).', ['code' => $result['workflow_code']]),
                'workflow_code' => $result['workflow_code'],
                'pairs_updated' => $result['pairs_updated'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
