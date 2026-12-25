<?php
// Gapp v3



namespace Modules\PkgAutorisation\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\Role;

/**
 * Service de base généré par Gapp pour l'entité Role.
 *
 * @gapp-version V3
 */
class BaseRoleService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Role.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'guard_name',
        'reference',
    ];

    protected array $index_with_relations = ['permissions', 'widgets', 'users'];
    protected array $manyToManyFields = ['permissions', 'widgets', 'users'];
    protected array $manyToManyMeta = ['permissions' => 'name', 'widgets' => 'name', 'users' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
    ];

    /**
     * Constructeur de BaseRoleService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Role());
        $this->title = __('PkgAutorisation::role.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Role $role, int $limit = 10): array
    {
        $menuItemsCount = $role->menuItems()->toBase()->count();
        $menuItemsPreview = $role->menuItems()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'parent_id', 'ordre', 'role_id', 'label', 'icon', 'route_name', 'permission_name', 'is_active', 'sys_module_id', 'url_pattern', 'route_params', 'is_custom', 'reference'])
            ->map(static fn ($menuItem) => [
                'id' => $menuItem->id,
                'ordre' => $menuItem->ordre,
                'label' => $menuItem->label,
                'icon' => $menuItem->icon,
                'route_name' => $menuItem->route_name,
                'permission_name' => $menuItem->permission_name,
                'url_pattern' => $menuItem->url_pattern,
                'route_params' => $menuItem->route_params,
                'reference' => $menuItem->reference,
                'is_active' => (bool) $menuItem->is_active,
                'is_custom' => (bool) $menuItem->is_custom,
            ])
            ->values()
            ->all();

        return [
            'menuItems_count' => $menuItemsCount,
            'menuItems_preview' => $menuItemsPreview,
        ];
    }
}
