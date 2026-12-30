<?php
// Gapp v3



namespace Modules\PkgSessions\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgSessions\App\Exports\WorkflowValidationSessionExport;
use Modules\PkgSessions\App\Imports\WorkflowValidationSessionImport;
use Modules\PkgSessions\App\Requests\WorkflowValidationSessionRequest;
use Modules\PkgSessions\Services\SessionFormationService;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;

/**
 * Contrôleur de base généré par Gapp pour l'entité WorkflowValidationSession.
 *
 * @gapp-version V3
 */
class BaseWorkflowValidationSessionController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'workflowValidationSession';
    protected string $viewPrefix = 'PkgSessions::workflowValidationSession';
    protected string $routePrefix = 'workflowValidationSessions';
    protected string $bulkIdsKey = 'workflowValidationSession_ids';
    protected string $formRequestClass = WorkflowValidationSessionRequest::class;
    protected string $singularTranslationKey = 'PkgSessions::workflowValidationSession.singular';
    protected string $pluralTranslationKey = 'PkgSessions::workflowValidationSession.plural';

    protected array $filterableFields = ['cible', 'is_obligatoire_affectation', 'statut_proposition', 'is_active', 'propose_par_user_id'];
    protected array $nullableFields = ['propose_par_user_id', 'description'];
    protected array $booleanFields = ['is_obligatoire_affectation', 'is_active'];
    protected array $defaultFormValues = [
        'ordre' => 1,
        'code' => '',
        'titre' => '',
        'cible' => 'chapitre',
        'roles_autorises' => 'admin-formateur',
        'is_obligatoire_affectation' => false,
        'statut_proposition' => 'active',
        'is_active' => true,
        'propose_par_user_id' => '',
        'description' => '',
    ];

    protected ?string $exportClass = WorkflowValidationSessionExport::class;
    protected ?string $importClass = WorkflowValidationSessionImport::class;

    protected WorkflowValidationSessionService $workflowValidationSessionService;
    protected UserService $userService;
    protected ChapitreService $chapitreService;
    protected FormateurService $formateurService;
    protected SessionFormationService $sessionFormationService;

    /**
     * Initialise les services nécessaires à l'entité WorkflowValidationSession et à ses sélecteurs relationnels.
     */
    public function __construct(
        WorkflowValidationSessionService $workflowValidationSessionService,
        UserService $userService,
        ChapitreService $chapitreService,
        FormateurService $formateurService,
        SessionFormationService $sessionFormationService
    ) {
        parent::__construct();
        $this->service = $workflowValidationSessionService;
        $this->workflowValidationSessionService = $workflowValidationSessionService;
        $this->userService = $userService;
        $this->chapitreService = $chapitreService;
        $this->formateurService = $formateurService;
        $this->sessionFormationService = $sessionFormationService;
    }

    /**
     * Crée un(e) workflowValidationSession validé(e) par `WorkflowValidationSessionRequest` via `CrudController::handleStore()`.
     */
    public function store(WorkflowValidationSessionRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) workflowValidationSession validé(e) par `WorkflowValidationSessionRequest` via `CrudController::handleUpdate()`.
     */
    public function update(WorkflowValidationSessionRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'proposeParUsers' => $this->userService->allForSelect(),
            'chapitres' => $this->chapitreService->allForSelect(),
            'users' => $this->userService->allForSelect(),
            'formateurs' => $this->formateurService->allForSelect(),
            'chapitreValidationPermissions' => $this->buildEntityPermissions('chapitreValidation'),
            'sessionFormations' => $this->sessionFormationService->allForSelect(),
            'sessionValidationPermissions' => $this->buildEntityPermissions('sessionValidation'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->workflowValidationSessionService->getRelationsSummary($item);
    }
}
