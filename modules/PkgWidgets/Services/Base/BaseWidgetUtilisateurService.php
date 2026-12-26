<?php
// Gapp v3



namespace Modules\PkgWidgets\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

/**
 * Service de base généré par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateurService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour WidgetUtilisateur.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'user_id',
        'widget_id',
        'titre',
        'sous_titre',
        'visible',
        'is_expanded',
        'parametres',
    ];

    protected array $index_with_relations = ['user', 'widget.sysColor'];
    protected array $booleanFields = ['visible', 'is_expanded'];
    protected array $manyToOneMeta = ['user' => 'name', 'widget' => 'name'];
    protected string $labelAttribute = 'titre';
    protected array $readOnlyFields = ['widget_id'];

    protected array $inlineEditableFields = [
        'ordre',
        'visible',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'visible' => 'boolean',
    ];

    /**
     * Constructeur de BaseWidgetUtilisateurService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new WidgetUtilisateur());
        $this->title = __('PkgWidgets::widgetUtilisateur.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'widget_id' => ['root'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        if (!$this->shouldScopeByOwnership()) {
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

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgWidgets::widgetUtilisateur.visible')),
            'field' => 'visible',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }

    /**
     * Retourne les types de vues supportés par l'écran index V3.
     *
     * @return array<int, array{type: string, label: string, icon: string}>
     */
    public function getViewTypes(): array
    {
        return [
            [
                'type' => 'table',
                'label' => 'Vue Tableau',
                'icon' => 'fas fa-table',
            ],
            [
                'type' => 'widgets',
                'label' => 'Vue Widgets',
                'icon' => 'fas fa-th-large',
            ],
        ];
    }
}
