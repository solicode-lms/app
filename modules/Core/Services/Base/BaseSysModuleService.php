<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\SysColor;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;

/**
 * Service de base généré par Gapp pour l'entité SysModule.
 *
 * @gapp-version V3
 */
class BaseSysModuleService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SysModule.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'name',
        'slug',
        'description',
        'is_active',
        'version',
        'sys_color_id',
        'reference',
    ];

    protected array $index_with_relations = ['sysColor'];
    protected array $manyToOneMeta = ['sysColor' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'ordre',
        'name',
        'is_active',
        'sys_color_id',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'name' => 'string',
        'is_active' => 'number',
        'sys_color_id' => 'select',
    ];

    /**
     * Constructeur de BaseSysModuleService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SysModule());
        $this->title = __('Core::sysModule.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $sysColorService = new SysColorService();
        $sysColorIds = $this->getAvailableFilterValues('sys_color_id');
        $sysColors = $sysColorService->getByIds($sysColorIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysColor.plural'),
            'sys_color_id',
            SysColor::class,
            'name',
            $sysColors
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(SysModule $sysModule, int $limit = 10): array
    {
        $featureDomainsCount = $sysModule->featureDomains()->toBase()->count();
        $featureDomainsPreview = $sysModule->featureDomains()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'name', 'slug', 'description', 'sys_module_id', 'reference'])
            ->map(static fn ($featureDomain) => [
                'id' => $featureDomain->id,
                'name' => $featureDomain->name,
                'slug' => $featureDomain->slug,
                'description' => $featureDomain->description,
                'reference' => $featureDomain->reference,
            ])
            ->values()
            ->all();

        $menuItemsCount = $sysModule->menuItems()->toBase()->count();
        $menuItemsPreview = $sysModule->menuItems()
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

        $sysControllersCount = $sysModule->sysControllers()->toBase()->count();
        $sysControllersPreview = $sysModule->sysControllers()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'sys_module_id', 'name', 'slug', 'description', 'is_active', 'reference'])
            ->map(static fn ($sysController) => [
                'id' => $sysController->id,
                'name' => $sysController->name,
                'slug' => $sysController->slug,
                'description' => $sysController->description,
                'reference' => $sysController->reference,
                'is_active' => (bool) $sysController->is_active,
            ])
            ->values()
            ->all();

        $sysModelsCount = $sysModule->sysModels()->toBase()->count();
        $sysModelsPreview = $sysModule->sysModels()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'name', 'model', 'sys_module_id', 'sys_color_id', 'reference', 'icone', 'description'])
            ->map(static fn ($sysModel) => [
                'id' => $sysModel->id,
                'name' => $sysModel->name,
                'model' => $sysModel->model,
                'reference' => $sysModel->reference,
                'icone' => $sysModel->icone,
                'description' => $sysModel->description,
            ])
            ->values()
            ->all();

        return [
            'featureDomains_count' => $featureDomainsCount,
            'featureDomains_preview' => $featureDomainsPreview,
            'menuItems_count' => $menuItemsCount,
            'menuItems_preview' => $menuItemsPreview,
            'sysControllers_count' => $sysControllersCount,
            'sysControllers_preview' => $sysControllersPreview,
            'sysModels_count' => $sysModelsCount,
            'sysModels_preview' => $sysModelsPreview,
        ];
    }
}
