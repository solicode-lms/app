<?php
// Gapp v3



namespace Modules\PkgSessions\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\SessionValidation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\SessionFormationService;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;

/**
 * Service de base généré par Gapp pour l'entité SessionValidation.
 *
 * @gapp-version V3
 */
class BaseSessionValidationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SessionValidation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'session_formation_id',
        'workflow_validation_session_id',
        'user_id',
        'validated_at',
        'remarques',
        'reference',
    ];

    protected array $index_with_relations = ['sessionFormation', 'workflowValidationSession', 'user'];
    protected array $dateTimeFields = ['validated_at'];
    protected array $manyToOneMeta = ['sessionFormation' => 'code', 'workflowValidationSession' => 'titre', 'user' => 'name'];
    protected string $labelAttribute = 'reference';

    protected array $inlineEditableFields = [
        'session_formation_id',
        'workflow_validation_session_id',
        'user_id',
        'validated_at',
    ];

    protected array $inlineFieldTypes = [
        'session_formation_id' => 'select',
        'workflow_validation_session_id' => 'select',
        'user_id' => 'select',
        'validated_at' => 'date',
    ];

    /**
     * Constructeur de BaseSessionValidationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SessionValidation());
        $this->title = __('PkgSessions::sessionValidation.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $sessionFormationService = new SessionFormationService();
        $sessionFormationIds = $this->getAvailableFilterValues('session_formation_id');
        $sessionFormations = $sessionFormationService->getByIds($sessionFormationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgSessions::sessionFormation.plural'),
            'session_formation_id',
            SessionFormation::class,
            'code',
            $sessionFormations
        );

        $workflowValidationSessionService = new WorkflowValidationSessionService();
        $workflowValidationSessionIds = $this->getAvailableFilterValues('workflow_validation_session_id');
        $workflowValidationSessions = $workflowValidationSessionService->getByIds($workflowValidationSessionIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgSessions::workflowValidationSession.plural'),
            'workflow_validation_session_id',
            WorkflowValidationSession::class,
            'titre',
            $workflowValidationSessions
        );

        $userService = new UserService();
        $userIds = $this->getAvailableFilterValues('user_id');
        $users = $userService->getByIds($userIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAutorisation::user.plural'),
            'user_id',
            User::class,
            'name',
            $users
        );
    }
}
