<?php
// Gapp v3



namespace Modules\PkgSessions\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgSessions\Models\WorkflowValidationSession;

/**
 * Service de base généré par Gapp pour l'entité WorkflowValidationSession.
 *
 * @gapp-version V3
 */
class BaseWorkflowValidationSessionService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour WorkflowValidationSession.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'code',
        'titre',
        'cible',
        'roles_autorises',
        'is_obligatoire_affectation',
        'statut_proposition',
        'is_active',
        'propose_par_user_id',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['proposeParUser'];
    protected array $booleanFields = ['is_obligatoire_affectation', 'is_active'];
    protected array $manyToOneMeta = ['proposeParUser' => 'name'];
    protected string $labelAttribute = 'titre';
    protected array $immutableOnEditFields = ['propose_par_user_id'];

    protected array $inlineEditableFields = [
        'ordre',
        'code',
        'titre',
        'cible',
        'roles_autorises',
        'is_obligatoire_affectation',
        'statut_proposition',
        'is_active',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'code' => 'string',
        'titre' => 'string',
        'cible' => 'string',
        'roles_autorises' => 'string',
        'is_obligatoire_affectation' => 'boolean',
        'statut_proposition' => 'string',
        'is_active' => 'boolean',
    ];

    /**
     * Constructeur de BaseWorkflowValidationSessionService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new WorkflowValidationSession());
        $this->title = __('PkgSessions::workflowValidationSession.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'is_obligatoire_affectation' => [],
            'statut_proposition' => [],
            'is_active' => [],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgSessions::workflowValidationSession.cible')),
            'field' => 'cible',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgSessions::workflowValidationSession.is_obligatoire_affectation')),
            'field' => 'is_obligatoire_affectation',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgSessions::workflowValidationSession.statut_proposition')),
            'field' => 'statut_proposition',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgSessions::workflowValidationSession.is_active')),
            'field' => 'is_active',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];

        $userService = new UserService();
        $userIds = $this->getAvailableFilterValues('propose_par_user_id');
        $users = $userService->getByIds($userIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAutorisation::user.plural'),
            'propose_par_user_id',
            User::class,
            'name',
            $users
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(WorkflowValidationSession $workflowValidationSession, int $limit = 10): array
    {
        $chapitreValidationsCount = $workflowValidationSession->chapitreValidations()->toBase()->count();
        $chapitreValidationsPreview = $workflowValidationSession->chapitreValidations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'chapitre_id', 'workflow_validation_session_id', 'user_id', 'formateur_id', 'validated_at', 'remarques', 'reference'])
            ->map(static fn ($chapitreValidation) => [
                'id' => $chapitreValidation->id,
                'remarques' => $chapitreValidation->remarques,
                'reference' => $chapitreValidation->reference,
                'validated_at' => $chapitreValidation->validated_at
                    ? Carbon::parse($chapitreValidation->validated_at)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $sessionValidationsCount = $workflowValidationSession->sessionValidations()->toBase()->count();
        $sessionValidationsPreview = $workflowValidationSession->sessionValidations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'session_formation_id', 'workflow_validation_session_id', 'user_id', 'validated_at', 'remarques', 'reference'])
            ->map(static fn ($sessionValidation) => [
                'id' => $sessionValidation->id,
                'remarques' => $sessionValidation->remarques,
                'reference' => $sessionValidation->reference,
                'validated_at' => $sessionValidation->validated_at
                    ? Carbon::parse($sessionValidation->validated_at)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'chapitreValidations_count' => $chapitreValidationsCount,
            'chapitreValidations_preview' => $chapitreValidationsPreview,
            'sessionValidations_count' => $sessionValidationsCount,
            'sessionValidations_preview' => $sessionValidationsPreview,
        ];
    }
}
