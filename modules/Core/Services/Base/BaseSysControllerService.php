<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysModuleService;

/**
 * Service de base généré par Gapp pour l'entité SysController.
 *
 * @gapp-version V3
 */
class BaseSysControllerService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SysController.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'sys_module_id',
        'name',
        'slug',
        'description',
        'is_active',
        'reference',
    ];

    protected array $index_with_relations = ['sysModule.sysColor'];
    protected array $booleanFields = ['is_active'];
    protected array $manyToOneMeta = ['sysModule' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'sys_module_id',
        'name',
        'is_active',
    ];

    protected array $inlineFieldTypes = [
        'sys_module_id' => 'select',
        'name' => 'string',
        'is_active' => 'boolean',
    ];

    /**
     * Constructeur de BaseSysControllerService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SysController());
        $this->title = __('Core::sysController.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $sysModuleService = new SysModuleService();
        $sysModuleIds = $this->getAvailableFilterValues('sys_module_id');
        $sysModules = $sysModuleService->getByIds($sysModuleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysModule.plural'),
            'sys_module_id',
            SysModule::class,
            'name',
            $sysModules
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(SysController $sysController, int $limit = 10): array
    {
        $controllerIdPermissionsCount = $sysController->controllerIdPermissions()->toBase()->count();
        $controllerIdPermissionsPreview = $sysController->controllerIdPermissions()
            ->with(['features:id,name', 'roles:id,name'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'name', 'guard_name', 'controller_id', 'reference'])
            ->map(static fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'guard_name' => $permission->guard_name,
                'reference' => $permission->reference,
                'features' => $permission->features->pluck('name')->values()->all(),
                'roles' => $permission->roles->pluck('name')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'controllerIdPermissions_count' => $controllerIdPermissionsCount,
            'controllerIdPermissions_preview' => $controllerIdPermissionsPreview,
        ];
    }
}
