<?php

namespace Modules\PkgSessions\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgSessions\Controllers\Base\BaseSessionFormationController;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\ChapitreValidationService;
use Modules\PkgSessions\Services\GroupeSessionSuiviService;
use Modules\PkgSessions\Services\SessionValidationService;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;

class SessionFormationController extends BaseSessionFormationController
{
    /**
     * Ajoute les sources d'importation Web paramétrables (N1, N2, N3) aux données de l'index V3.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return array_merge(parent::indexViewData(), [
            'webImportSources' => $this->sessionFormationService->getWebImportSources(),
        ]);
    }

    /**
     * Affiche la page de prévisualisation différentielle (ajouts, modifications, suppressions) avant import Web.
     *
     * @DynamicPermissionIgnore
     */
    public function previewWebImport(string $niveau)
    {
        $this->authorizeAction('import');

        try {
            $preview = $this->sessionFormationService->previewWebImport($niveau);
        } catch (BlException $e) {
            return redirect()
                ->route('sessionFormations.index')
                ->with('error', $e->getMessage());
        }

        return view('PkgSessions::sessionFormation.custom.import-web-preview', [
            'preview' => $preview,
            'webImportSources' => $this->sessionFormationService->getWebImportSources(),
        ]);
    }

    /**
     * Applique l'importation Web (ajouts, mises à jour et suppressions autorisées) après confirmation.
     *
     * @DynamicPermissionIgnore
     */
    public function applyWebImport(string $niveau)
    {
        $this->authorizeAction('import');

        try {
            $result = $this->sessionFormationService->applyWebImport($niveau);
        } catch (BlException $e) {
            return redirect()
                ->route('sessionFormations.importWeb.preview', ['niveau' => $niveau])
                ->with('error', $e->getMessage());
        }

        $message = sprintf(
            'Importation %s terminée : %d ajouté(s), %d modifié(s), %d supprimé(s)%s.',
            $niveau,
            $result['added'],
            $result['updated'],
            $result['deleted'],
            $result['skipped_sessions'] > 0
                ? " ({$result['skipped_sessions']} session(s) conservée(s) car liée(s) à des projets)"
                : ''
        );

        return redirect()
            ->route('sessionFormations.index')
            ->with('success', $message);
    }

    /**
     * Affiche l'interface de validation (V1 globale + V2/V3 tuto par tuto + discussions).
     *
     * @DynamicPermissionIgnore
     */
    public function tutorielsValidation(Request $request, int $sessionFormation)
    {
        $user = $this->assertStaffCanViewValidation($request);
        $session = SessionFormation::findOrFail($sessionFormation);
        $payload = app(GroupeSessionSuiviService::class)->getSessionTutorielsValidationData($session, $user);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $payload,
            ]);
        }

        return view('PkgSessions::sessionFormation.custom.tutoriels-validation', [
            'validationPayload' => $payload,
            'session' => $session,
            'isEmbedded' => $request->boolean('embedded'),
        ]);
    }

    /**
     * Valide ou révoque une étape globale (`cible = session`, ex. V1) sur une SessionFormation.
     *
     * @DynamicPermissionIgnore
     */
    public function toggleSessionValidation(Request $request, int $sessionFormation): JsonResponse
    {
        $user = $this->assertStaffCanValidate($request);
        $validated = $request->validate([
            'step_code' => ['nullable', 'string', 'max:30'],
            'workflow_validation_session_id' => ['nullable', 'integer', 'exists:workflow_validation_sessions,id'],
            'validated' => ['nullable', 'boolean'],
            'remarques' => ['nullable', 'string', 'max:2000'],
        ]);

        $session = SessionFormation::findOrFail($sessionFormation);
        $step = $this->resolveWorkflowStep($validated);

        try {
            $result = app(SessionValidationService::class)->toggleForSession(
                $session,
                $step,
                $user,
                (bool) ($validated['validated'] ?? true),
                $validated['remarques'] ?? null
            );

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => $result['validated']
                    ? __('Validation :code enregistrée pour la session.', ['code' => $step->code])
                    : __('Validation :code retirée.', ['code' => $step->code]),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Valide ou révoque une étape tuto-par-tuto (`cible = chapitre`, ex. V2, V3) sur un Chapitre.
     *
     * @DynamicPermissionIgnore
     */
    public function toggleChapitreValidation(Request $request, int $chapitre): JsonResponse
    {
        $user = $this->assertStaffCanValidate($request);
        $validated = $request->validate([
            'step_code' => ['nullable', 'string', 'max:30'],
            'workflow_validation_session_id' => ['nullable', 'integer', 'exists:workflow_validation_sessions,id'],
            'validated' => ['nullable', 'boolean'],
            'remarques' => ['nullable', 'string', 'max:2000'],
        ]);

        $chapitreModel = Chapitre::findOrFail($chapitre);
        $step = $this->resolveWorkflowStep($validated);

        try {
            $result = app(ChapitreValidationService::class)->toggleForChapitre(
                $chapitreModel,
                $step,
                $user,
                (bool) ($validated['validated'] ?? true),
                $validated['remarques'] ?? null
            );

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => $result['validated']
                    ? __('Validation :code enregistrée pour ce tutoriel.', ['code' => $step->code])
                    : __('Validation :code retirée pour ce tutoriel.', ['code' => $step->code]),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Enregistre le niveau de validation requis par le formateur avant affectation (plancher V1).
     *
     * @DynamicPermissionIgnore
     */
    public function setSeuilValidation(Request $request): JsonResponse
    {
        $user = $this->assertStaffCanValidate($request);
        $validated = $request->validate([
            'etape_validation_requise' => ['required', 'string', 'max:30'],
        ]);

        try {
            $saved = app(GroupeSessionSuiviService::class)->setRequiredValidationStepCode(
                $user,
                $validated['etape_validation_requise']
            );

            return response()->json([
                'success' => true,
                'data' => ['etape_validation_requise' => $saved],
                'message' => __('Seuil de validation requis mis à jour (:code).', ['code' => $saved]),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Permet à un formateur de proposer une nouvelle étape dans le workflow dynamique.
     *
     * @DynamicPermissionIgnore
     */
    public function proposeWorkflowStep(Request $request): JsonResponse
    {
        $user = $this->assertStaffCanProposeWorkflowStep();
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:30'],
            'titre' => ['required', 'string', 'max:255'],
            'cible' => ['required', 'in:session,chapitre'],
            'roles_autorises' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $step = app(WorkflowValidationSessionService::class)->proposeStep($validated, $user);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $step->id,
                    'code' => $step->code,
                    'titre' => $step->titre,
                    'statut_proposition' => $step->statut_proposition,
                    'is_active' => (bool) $step->is_active,
                ],
                'message' => __('Proposition d’étape soumise à l’Admin-Formateur.'),
            ], 201);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Autorise la consultation en lecture seule de la page de validation des tutoriels.
     *
     * @return \Modules\PkgAutorisation\Models\User
     */
    protected function assertStaffCanViewValidation(Request $request)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('root') && !$user->can('index-sessionFormation') && !$user->can('show-sessionFormation'))) {
            abort(403, __('Permission CRUD requise : index-sessionFormation ou show-sessionFormation.'));
        }

        return $user;
    }

    /**
     * Autorise les mutations de validation (session, chapitres, seuil) selon la permission CRUD `edit-sessionValidation`.
     *
     * @return \Modules\PkgAutorisation\Models\User
     */
    protected function assertStaffCanValidate(Request $request)
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('root') && !$user->can('edit-sessionValidation'))) {
            abort(403, __('Permission CRUD requise : edit-sessionValidation.'));
        }

        return $user;
    }

    /**
     * Autorise la proposition d'une étape workflow selon la permission CRUD `create-workflowValidationSession`.
     *
     * @return \Modules\PkgAutorisation\Models\User
     */
    protected function assertStaffCanProposeWorkflowStep()
    {
        $user = Auth::user();
        if (!$user || (!$user->hasRole('root') && !$user->can('create-workflowValidationSession'))) {
            abort(403, __('Permission CRUD requise : create-workflowValidationSession.'));
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function resolveWorkflowStep(array $validated): WorkflowValidationSession
    {
        if (!empty($validated['workflow_validation_session_id'])) {
            return WorkflowValidationSession::findOrFail((int) $validated['workflow_validation_session_id']);
        }

        $code = strtoupper(trim((string) ($validated['step_code'] ?? '')));
        if ($code === '') {
            abort(422, __('Code ou identifiant d’étape requis.'));
        }

        return WorkflowValidationSession::query()->where('code', $code)->firstOrFail();
    }
}
