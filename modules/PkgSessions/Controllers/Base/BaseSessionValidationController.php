<?php
// Gapp v3



namespace Modules\PkgSessions\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgSessions\App\Exports\SessionValidationExport;
use Modules\PkgSessions\App\Imports\SessionValidationImport;
use Modules\PkgSessions\App\Requests\SessionValidationRequest;
use Modules\PkgSessions\Services\SessionFormationService;
use Modules\PkgSessions\Services\SessionValidationService;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SessionValidation.
 *
 * @gapp-version V3
 */
class BaseSessionValidationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'sessionValidation';
    protected string $viewPrefix = 'PkgSessions::sessionValidation';
    protected string $routePrefix = 'sessionValidations';
    protected string $bulkIdsKey = 'sessionValidation_ids';
    protected string $formRequestClass = SessionValidationRequest::class;
    protected string $singularTranslationKey = 'PkgSessions::sessionValidation.singular';
    protected string $pluralTranslationKey = 'PkgSessions::sessionValidation.plural';

    protected array $filterableFields = ['session_formation_id', 'workflow_validation_session_id', 'user_id'];
    protected array $nullableFields = ['validated_at', 'remarques'];
    protected array $defaultFormValues = [
        'session_formation_id' => '',
        'workflow_validation_session_id' => '',
        'user_id' => '',
        'validated_at' => '',
        'remarques' => '',
    ];

    protected ?string $exportClass = SessionValidationExport::class;
    protected ?string $importClass = SessionValidationImport::class;

    protected SessionValidationService $sessionValidationService;
    protected SessionFormationService $sessionFormationService;
    protected WorkflowValidationSessionService $workflowValidationSessionService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité SessionValidation et à ses sélecteurs relationnels.
     */
    public function __construct(
        SessionValidationService $sessionValidationService,
        SessionFormationService $sessionFormationService,
        WorkflowValidationSessionService $workflowValidationSessionService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $sessionValidationService;
        $this->sessionValidationService = $sessionValidationService;
        $this->sessionFormationService = $sessionFormationService;
        $this->workflowValidationSessionService = $workflowValidationSessionService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) sessionValidation validé(e) par `SessionValidationRequest` via `CrudController::handleStore()`.
     */
    public function store(SessionValidationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) sessionValidation validé(e) par `SessionValidationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SessionValidationRequest $request, string $id)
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
            'sessionFormations' => $this->sessionFormationService->allForSelect(),
            'workflowValidationSessions' => $this->workflowValidationSessionService->allForSelect(),
            'users' => $this->userService->allForSelect(),
        ];
    }
}
