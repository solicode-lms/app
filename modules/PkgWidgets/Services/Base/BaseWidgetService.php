<?php
// Gapp v3



namespace Modules\PkgWidgets\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgWidgets\Models\Widget;

/**
 * Service de base généré par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidgetService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Widget.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'icon',
        'name',
        'label',
        'definition_metier',
        'type',
        'formule_label',
        'section',
        'is_default_visible',
        'color',
        'is_active',
        'sys_color_id',
        'reference',
    ];

    protected array $index_with_relations = ['sysColor', 'roles'];
    protected array $manyToManyFields = ['roles'];
    protected array $booleanFields = ['is_default_visible', 'is_active'];
    protected array $manyToOneMeta = ['sysColor' => 'name'];
    protected array $manyToManyMeta = ['roles' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'ordre',
        'icon',
        'name',
        'label',
        'is_active',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'icon' => 'string',
        'name' => 'string',
        'label' => 'string',
        'is_active' => 'boolean',
    ];

    /**
     * Constructeur de BaseWidgetService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Widget());
        $this->title = __('PkgWidgets::widget.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $roleService = new RoleService();
        $roleIds = $this->getAvailableFilterValues('roles.id');
        $roles = $roleService->getByIds($roleIds);

        $this->fieldsFilterable[] = $this->generateManyToManyFilter(
            __('PkgAutorisation::role.plural'),
            'role_id',
            Role::class,
            'name',
            $roles
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Widget $widget, int $limit = 10): array
    {
        $groupeDashboardWidgetsCount = $widget->groupeDashboardWidgets()->toBase()->count();
        $groupeDashboardWidgetsPreview = $widget->groupeDashboardWidgets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'groupe_id', 'widget_id', 'is_active', 'is_obligatoire', 'updated_by_user_id'])
            ->map(static fn ($groupeDashboardWidget) => [
                'id' => $groupeDashboardWidget->id,
                'is_active' => (bool) $groupeDashboardWidget->is_active,
                'is_obligatoire' => (bool) $groupeDashboardWidget->is_obligatoire,
            ])
            ->values()
            ->all();

        $widgetUtilisateursCount = $widget->widgetUtilisateurs()->toBase()->count();
        $widgetUtilisateursPreview = $widget->widgetUtilisateurs()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'user_id', 'widget_id', 'titre', 'sous_titre', 'visible', 'is_expanded', 'parametres'])
            ->map(static fn ($widgetUtilisateur) => [
                'id' => $widgetUtilisateur->id,
                'ordre' => $widgetUtilisateur->ordre,
                'titre' => $widgetUtilisateur->titre,
                'sous_titre' => $widgetUtilisateur->sous_titre,
                'parametres' => $widgetUtilisateur->parametres,
                'visible' => (bool) $widgetUtilisateur->visible,
                'is_expanded' => (bool) $widgetUtilisateur->is_expanded,
            ])
            ->values()
            ->all();

        return [
            'groupeDashboardWidgets_count' => $groupeDashboardWidgetsCount,
            'groupeDashboardWidgets_preview' => $groupeDashboardWidgetsPreview,
            'widgetUtilisateurs_count' => $widgetUtilisateursCount,
            'widgetUtilisateurs_preview' => $widgetUtilisateursPreview,
        ];
    }
}
