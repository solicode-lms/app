<?php
// Gapp v3



namespace Modules\PkgSessions\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgSessions\Models\ChapitreValidation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;

/**
 * Service de base généré par Gapp pour l'entité ChapitreValidation.
 *
 * @gapp-version V3
 */
class BaseChapitreValidationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour ChapitreValidation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'chapitre_id',
        'workflow_validation_session_id',
        'user_id',
        'formateur_id',
        'validated_at',
        'remarques',
        'reference',
    ];

    protected array $index_with_relations = ['chapitre', 'workflowValidationSession', 'user', 'formateur'];
    protected array $dateTimeFields = ['validated_at'];
    protected array $manyToOneMeta = ['chapitre' => 'code', 'workflowValidationSession' => 'titre', 'user' => 'name', 'formateur' => 'nom'];
    protected string $labelAttribute = 'reference';

    protected array $inlineEditableFields = [
        'chapitre_id',
        'workflow_validation_session_id',
        'user_id',
        'formateur_id',
        'validated_at',
    ];

    protected array $inlineFieldTypes = [
        'chapitre_id' => 'select',
        'workflow_validation_session_id' => 'select',
        'user_id' => 'select',
        'formateur_id' => 'select',
        'validated_at' => 'date',
    ];

    /**
     * Constructeur de BaseChapitreValidationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new ChapitreValidation());
        $this->title = __('PkgSessions::chapitreValidation.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $chapitreService = new ChapitreService();
        $chapitreIds = $this->getAvailableFilterValues('chapitre_id');
        $chapitres = $chapitreService->getByIds($chapitreIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::chapitre.plural'),
            'chapitre_id',
            Chapitre::class,
            'code',
            $chapitres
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

        $formateurService = new FormateurService();
        $formateurIds = $this->getAvailableFilterValues('formateur_id');
        $formateurs = $formateurService->getByIds($formateurIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::formateur.plural'),
            'formateur_id',
            Formateur::class,
            'nom',
            $formateurs
        );
    }
}
